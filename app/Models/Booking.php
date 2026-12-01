<?php

namespace App\Models;

use App\Enums\BookingStatus;
use Carbon\CarbonInterface;
use Database\Factories\BookingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * The status is changed only through BookingLifecycleService, which records the history.
 */
#[Fillable(['listing_id', 'pet_owner_id', 'host_id', 'starts_at', 'ends_at', 'base_amount_cents', 'price_cents', 'service_fee_percent', 'nights', 'response_due_at'])]
class Booking extends Model
{
    /** @use HasFactory<BookingFactory> */
    use HasFactory;

    protected $attributes = ['status' => 'requested'];

    /**
     * @return BelongsTo<Listing, $this>
     */
    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function petOwner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pet_owner_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function host(): BelongsTo
    {
        return $this->belongsTo(User::class, 'host_id');
    }

    /**
     * @return BelongsToMany<Pet, $this>
     */
    public function pets(): BelongsToMany
    {
        return $this->belongsToMany(Pet::class, 'booking_pets')
            ->using(BookingPet::class)
            ->withPivot(['id', 'species', 'size', 'daily_rate_cents', 'uses_host_food', 'food_description', 'food_daily_price_cents', 'medication_instructions']);
    }

    /**
     * @return HasMany<Message, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(Message::class)->orderBy('created_at')->orderBy('id');
    }

    /**
     * @return HasOne<Review, $this>
     */
    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    /**
     * @return HasOne<BookingPetShop, $this>
     */
    public function petShop(): HasOne
    {
        return $this->hasOne(BookingPetShop::class);
    }

    /**
     * @return HasMany<BookingEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(BookingEvent::class)->orderBy('occurred_at')->orderBy('id');
    }

    /**
     * @return HasMany<WalletEntry, $this>
     */
    public function walletEntries(): HasMany
    {
        return $this->hasMany(WalletEntry::class)->orderBy('id');
    }

    /**
     * Column that links a booking to the user who plays the role: pet_owner or host.
     */
    public static function column(string $role): string
    {
        return $role === 'host' ? 'host_id' : 'pet_owner_id';
    }

    /**
     * The role of a party in this booking: host or pet_owner.
     */
    public function roleOf(User $user): string
    {
        return $this->isHost($user) ? 'host' : 'pet_owner';
    }

    public function isPetOwner(User $user): bool
    {
        return $this->pet_owner_id === $user->id;
    }

    public function isHost(User $user): bool
    {
        return $this->host_id === $user->id;
    }

    /**
     * RF-15 and RN-11: the host answers while the request is open, before its deadline and the
     * check in. A request past them waits for the scheduled routine to expire it.
     */
    public function canBeAnsweredBy(User $user): bool
    {
        $deadline = $this->response_due_at ?? $this->starts_at;

        return $this->isHost($user)
            && $this->status === BookingStatus::Requested
            && now() < $deadline->min($this->starts_at);
    }

    /**
     * RN-12: the pet owner pays an accepted booking before its deadline and the check in.
     */
    public function canBePaidBy(User $user): bool
    {
        $deadline = $this->payment_due_at ?? $this->starts_at;

        return $this->isPetOwner($user)
            && $this->status === BookingStatus::Accepted
            && now() < $deadline->min($this->starts_at);
    }

    /**
     * RN-21: only the pet owner reviews, after the stay ended or was interrupted.
     */
    public function canBeReviewedBy(User $user): bool
    {
        return $this->isPetOwner($user) && in_array($this->status, [BookingStatus::Completed, BookingStatus::Interrupted], true);
    }

    /**
     * RF-21: the pet owner confirms the return of a stay that ended or was interrupted, once.
     */
    public function canConfirmReturn(User $user): bool
    {
        return $this->isPetOwner($user) && $this->awaitsRelease();
    }

    public function awaitsRelease(): bool
    {
        return in_array($this->status, [BookingStatus::Completed, BookingStatus::Interrupted], true)
            && $this->released_at === null
            && $this->price_cents !== null;
    }

    /**
     * RN-18: when the payment is released without the confirmation.
     */
    public function automaticReleaseAt(): ?CarbonInterface
    {
        $end = $this->status === BookingStatus::Interrupted ? $this->interrupted_at : $this->ends_at;

        return $end?->copy()->addHours(config('hospedapet.release_hours'));
    }

    public function isReleaseOverdue(): bool
    {
        return $this->awaitsRelease() && $this->automaticReleaseAt()?->lte(now());
    }

    /**
     * RF-23: the deadline the user has to act on, highlighted in the panel: answer, pay or confirm
     * the return. Null when nothing waits for this user.
     *
     * @return array{action: string, due: CarbonInterface}|null
     */
    public function deadlineFor(User $user): ?array
    {
        return match (true) {
            $this->canBeAnsweredBy($user) => ['action' => 'answer', 'due' => ($this->response_due_at ?? $this->starts_at)->min($this->starts_at)],
            $this->canBePaidBy($user) => ['action' => 'pay', 'due' => ($this->payment_due_at ?? $this->starts_at)->min($this->starts_at)],
            $this->canConfirmReturn($user) => ['action' => 'return', 'due' => $this->automaticReleaseAt()],
            default => null,
        };
    }

    /**
     * RF-16: the pet owner may give up before paying, the host only after accepting.
     */
    public function canBeWithdrawnBy(User $user): bool
    {
        $allowed = $this->isHost($user) ? [BookingStatus::Accepted] : [BookingStatus::Requested, BookingStatus::Accepted];

        return in_array($this->status, $allowed, true);
    }

    /**
     * RN-13: a confirmed booking is cancelled up to the check in.
     */
    public function canBeCancelled(): bool
    {
        return $this->status === BookingStatus::Confirmed && $this->starts_at->isFuture();
    }

    /**
     * RN-14 and RN-15: only a stay under way, before its end.
     */
    public function canBeInterrupted(): bool
    {
        return $this->status === BookingStatus::InProgress && $this->ends_at->isFuture();
    }

    /**
     * RN-22: the pet owner sees the full address only with the stay confirmed or under way.
     */
    public function revealsAddress(): bool
    {
        return $this->status->occupiesSlots();
    }

    /**
     * RNF-03: the phone and the e-mail of the other party, like the address, only once the stay
     * is paid and while it is ahead or under way.
     */
    public function revealsContact(): bool
    {
        return $this->status->occupiesSlots();
    }

    public function hasPendingInterruption(): bool
    {
        return $this->interruption_requested_at !== null && $this->canBeInterrupted();
    }

    protected function casts(): array
    {
        return [
            'status' => BookingStatus::class,
            'pet_owner_id' => 'integer',
            'host_id' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'response_due_at' => 'datetime',
            'payment_due_at' => 'datetime',
            'released_at' => 'datetime',
            'return_presumed' => 'boolean',
            'nights' => 'integer',
            'interruption_requested_at' => 'datetime',
            'interrupted_at' => 'datetime',
            'base_amount_cents' => 'integer',
            'price_cents' => 'integer',
            'refund_cents' => 'integer',
            'payout_cents' => 'integer',
            'fee_cents' => 'integer',
        ];
    }
}
