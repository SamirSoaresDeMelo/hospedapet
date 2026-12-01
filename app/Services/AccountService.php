<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\ListingStatus;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AccountService
{
    /**
     * RF-05: as pet owner or as host, a booking still open or a payment not yet released.
     */
    public function hasPendingBookings(User $user): bool
    {
        return Booking::query()
            ->where(fn ($party) => $party->where('pet_owner_id', $user->id)->orWhere('host_id', $user->id))
            ->where(fn ($pending) => $pending
                ->whereIn('status', BookingStatus::open())
                ->orWhere(fn ($awaiting) => $awaiting
                    ->whereIn('status', [BookingStatus::Completed, BookingStatus::Interrupted])
                    ->whereNotNull('price_cents')
                    ->whereNull('released_at')))
            ->exists();
    }

    /**
     * RF-05: closes an account by removing the personal data. The row and the consents stay,
     * so that records pointing to the account keep their history.
     *
     * @throws ValidationException while a booking of the account is open or awaits its release
     */
    public function anonymize(User $user): void
    {
        if ($this->hasPendingBookings($user)) {
            throw ValidationException::withMessages(['password' => __('account.deletion_blocked')])->errorBag('userDeletion');
        }

        $photos = $user->pets()->pluck('photo_path')->push($user->photo_path)->filter()->all();

        DB::transaction(function () use ($user): void {
            // Listings leave the search and are kept for the history (RN-23). The street, number and
            // CEP point to the person's home (RNF-03); the neighborhood and the city stay, as public.
            $user->listings()
                ->where('status', '!=', ListingStatus::Archived->value)
                ->update(['status' => ListingStatus::Archived->value, 'archived_at' => now()]);
            $user->listings()->update(['street' => null, 'street_number' => null, 'zip_code' => null]);

            // Pets are kept for the history (RN-23), without photo and free text.
            $user->pets()->update(['photo_path' => null, 'special_needs' => null]);
            $user->pets()->active()->update(['archived_at' => now()]);

            DB::table('password_reset_tokens')->where('email', $user->email)->delete();
            DB::table('sessions')->where('user_id', $user->id)->delete();

            $user->forceFill([
                'name' => __('account.anonymized_name'),
                // Frees the real address for a new sign up; ".invalid" never receives e-mail.
                'email' => "anonymized-{$user->id}@example.invalid",
                'phone' => null,
                'city' => null,
                'neighborhood' => null,
                'photo_path' => null,
                'email_verified_at' => null,
                'password' => Str::random(40),
                'remember_token' => null,
                'anonymized_at' => now(),
            ])->save();
        });

        Storage::disk('public')->delete($photos);
    }
}
