<?php

namespace Database\Seeders;

use App\Enums\BookingStatus;
use App\Enums\ListingStatus;
use App\Enums\PetSize;
use App\Enums\PetSpecies;
use App\Enums\WalletEntryType;
use App\Models\Booking;
use App\Models\Listing;
use App\Models\Pet;
use App\Models\Review;
use App\Models\User;
use App\Services\PricingService;
use App\Services\SettlementCalculator;
use App\Support\Shares;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * HP-55 (EAP 1.6.2): fictitious data for the demonstration (RNF-03). Every account uses the
 * password "password". Dates are relative to the moment of the seed, so each booking shows its
 * deadline alive on the day of the presentation:
 *
 * - carol@example.com (host): answers a request, has a stay under way and one to release;
 * - bruno@example.com (host): has an accepted booking waiting for payment;
 * - lucia@example.com and marcos@example.com (pet owners): pay, confirm a return and review.
 */
class DemoSeeder extends Seeder
{
    public function __construct(
        private readonly PricingService $pricing,
        private readonly SettlementCalculator $calculator,
    ) {}

    public function run(): void
    {
        if (app()->isProduction() || User::where('email', 'carol@example.com')->exists()) {
            return;
        }

        $carol = $this->user('Carol Andrade', 'carol@example.com', 'Jardim São Luiz', monthsAgo: 9);
        $bruno = $this->user('Bruno Lima', 'bruno@example.com', 'Ibituruna', monthsAgo: 4);
        $lucia = $this->user('Lúcia Ferreira', 'lucia@example.com', 'Centro', monthsAgo: 6);
        $marcos = $this->user('Marcos Silva', 'marcos@example.com', 'Major Prates', monthsAgo: 3);

        $thor = $this->pet($lucia, 'Thor', PetSpecies::Dog, PetSize::Medium, 'Golden Retriever', 4);
        $mia = $this->pet($lucia, 'Mia', PetSpecies::Cat, PetSize::Small, 'Siamês', 2);
        $bob = $this->pet($marcos, 'Bob', PetSpecies::Dog, PetSize::Small, 'Shih-tzu', 6);
        $luna = $this->pet($marcos, 'Luna', PetSpecies::Dog, PetSize::Large, 'Labrador', 3);

        $apartment = $this->listing($carol, 'Apto São Luiz', 'Jardim São Luiz', 2,
            'Apartamento térreo e tranquilo, com área gramada e rotina de passeios duas vezes ao dia. Envio fotos e vídeos todos os dias.',
            ['dog.small' => 6000, 'dog.medium' => 8000, 'cat.small' => 5000],
            ['Golden Fórmula Adultos', 1000, ['dog.small', 'dog.medium']], '#C1633A');
        $farm = $this->listing($carol, 'Chácara Morada do Parque', 'Morada do Parque', 5,
            'Chácara com muito espaço para cães de grande porte correrem, piscina para pets e monitoramento 24 horas.',
            ['dog.medium' => 8500, 'dog.large' => 10000],
            ['Premier Raças Grandes', 1200, ['dog.large']], '#3E5C4E');
        $house = $this->listing($bruno, 'Casa com quintal no Ibituruna', 'Ibituruna', 3,
            'Casa com quintal murado e sombra o dia todo. Trabalho em casa, então os pets nunca ficam sozinhos.',
            ['dog.small' => 5500, 'dog.medium' => 7000, 'dog.large' => 9000], null, '#E0A458');
        $house->unavailablePeriods()->create(['starts_at' => $this->day(25), 'ends_at' => $this->day(32)]);

        // Past stays, already released and reviewed (RF-28).
        $this->stay($apartment, $lucia, [[$thor, true]], -40, -37, BookingStatus::Completed, released: true,
            review: [5, 'O Thor voltou para casa feliz e tranquilo! A Carol mandou fotos e novidades todos os dias.']);
        $this->stay($apartment, $marcos, [[$bob, true]], -25, -22, BookingStatus::Completed, released: true,
            review: [4, 'O Bob foi muito bem cuidado. Recebi vídeos dos passeios e ele voltou sem estresse.']);
        $this->stay($farm, $marcos, [[$luna, true]], -15, -12, BookingStatus::Completed, released: true,
            review: [5, 'A Luna adorou a chácara. Ambiente calmo, seguro e com muito espaço.']);
        $this->stay($house, $lucia, [[$thor, false]], -10, -8, BookingStatus::Completed, released: true,
            review: [4, 'Casa ótima e anfitrião atencioso. Recomendo!']);

        // One booking in each state of the flow (ERS section 3).
        $this->stay($apartment, $marcos, [[$bob, true]], 10, 13, BookingStatus::Requested);
        $this->stay($house, $lucia, [[$thor, false]], 5, 8, BookingStatus::Accepted);
        $this->stay($house, $marcos, [[$luna, false]], 15, 18, BookingStatus::Confirmed);
        $this->stay($apartment, $lucia, [[$mia, false]], -1, 2, BookingStatus::InProgress);
        $this->stay($farm, $marcos, [[$luna, true]], -4, -1, BookingStatus::Completed);
        $this->stay($farm, $lucia, [[$thor, false]], 20, 23, BookingStatus::Cancelled);
    }

    private function user(string $name, string $email, string $neighborhood, int $monthsAgo): User
    {
        $user = User::factory()->create([
            'name' => $name,
            'email' => $email,
            'phone' => '38999990000',
            'city' => 'Montes Claros',
            'neighborhood' => $neighborhood,
        ]);
        $user->forceFill(['created_at' => now()->subMonths($monthsAgo)])->save();

        return $user;
    }

    private function pet(User $owner, string $name, PetSpecies $species, PetSize $size, string $breed, int $age): Pet
    {
        return Pet::factory()->create([
            'user_id' => $owner->id,
            'name' => $name,
            'species' => $species,
            'size' => $size,
            'breed' => $breed,
            'age_years' => $age,
        ]);
    }

    /**
     * @param  array<string, int>  $rates  cents by "species.size"
     * @param  array{0: string, 1: int, 2: list<string>}|null  $food
     */
    private function listing(User $host, string $title, string $neighborhood, int $capacity, string $description, array $rates, ?array $food, string $color): Listing
    {
        $listing = new Listing([
            'title' => $title,
            'description' => $description,
            'zip_code' => '39400000',
            'street' => 'Rua Fictícia',
            'street_number' => (string) random_int(10, 999),
            'neighborhood' => $neighborhood,
            'city' => 'Montes Claros',
            'state' => 'MG',
            'capacity' => $capacity,
        ]);
        $listing->forceFill(['user_id' => $host->id, 'status' => ListingStatus::Published, 'published_at' => now()->subMonths(2)])->save();

        foreach ($rates as $combination => $cents) {
            [$species, $size] = explode('.', $combination);
            $listing->rates()->create(['species' => $species, 'size' => $size, 'daily_rate_cents' => $cents]);
        }

        if ($food !== null) {
            [$foodDescription, $price, $compatible] = $food;
            $saved = $listing->food()->create(['description' => $foodDescription, 'daily_price_cents' => $price]);

            foreach ($compatible as $combination) {
                [$species, $size] = explode('.', $combination);
                $saved->compatibilities()->create(['species' => $species, 'size' => $size]);
            }
        }

        foreach (range(1, 3) as $position) {
            $listing->photos()->create(['path' => $this->photo($color, $position), 'position' => $position]);
        }

        return $listing;
    }

    /**
     * A plain image in a brand color, so the demonstration has no third-party pictures.
     */
    private function photo(string $hex, int $shade): string
    {
        [$red, $green, $blue] = sscanf($hex, '#%02x%02x%02x');
        $image = imagecreatetruecolor(1200, 900);
        $factor = 1 - ($shade - 1) * 0.15;
        imagefill($image, 0, 0, imagecolorallocate($image, (int) ($red * $factor), (int) ($green * $factor), (int) ($blue * $factor)));

        ob_start();
        imagejpeg($image, null, 80);
        $path = 'listing-photos/demo-'.substr(md5($hex.$shade), 0, 10).'.jpg';
        Storage::disk('public')->put($path, ob_get_clean());

        return $path;
    }

    private function day(int $offset): CarbonImmutable
    {
        return CarbonImmutable::now()->startOfDay()->addDays($offset)->setTime(10, 0);
    }

    /**
     * Creates a booking that went through the flow up to $status, with its history and wallet
     * entries as the services would have written them.
     *
     * @param  list<array{0: Pet, 1: bool}>  $pets  each pet and whether it uses the host food
     * @param  array{0: int, 1: string}|null  $review
     */
    private function stay(Listing $listing, User $owner, array $pets, int $startDay, int $endDay, BookingStatus $status, bool $released = false, ?array $review = null): Booking
    {
        $startsAt = $this->day($startDay);
        $endsAt = $this->day($endDay);
        $listing->load(['rates', 'food.compatibilities']);
        $quote = $this->pricing->quote($listing, $startsAt, $endsAt, array_map(fn (array $pet): array => ['pet' => $pet[0], 'uses_host_food' => $pet[1]], $pets));
        $requestedAt = min($startsAt->subDays(4), CarbonImmutable::now()->subHours(6));

        $booking = new Booking([
            'listing_id' => $listing->id,
            'pet_owner_id' => $owner->id,
            'host_id' => $listing->user_id,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'nights' => $quote->nights,
            'base_amount_cents' => $quote->baseCents(),
            'price_cents' => $quote->priceCents(),
            'service_fee_percent' => $quote->feePercent,
            'response_due_at' => $requestedAt->addHours(48)->min($startsAt),
        ]);
        $booking->forceFill(['status' => $status, 'created_at' => $requestedAt])->save();

        foreach ($quote->lines as $line) {
            $booking->pets()->attach($line->pet->id, [
                'species' => $line->pet->species,
                'size' => $line->pet->size,
                'daily_rate_cents' => $line->dailyRateCents,
                'uses_host_food' => $line->usesHostFood,
                'food_daily_price_cents' => $line->usesHostFood ? $line->foodDailyCents : null,
            ]);
        }

        $this->history($booking, $status, $requestedAt, $released);

        if ($review !== null) {
            $saved = new Review(['rating' => $review[0], 'comment' => $review[1]]);
            $saved->forceFill([
                'booking_id' => $booking->id,
                'listing_id' => $listing->id,
                'host_id' => $listing->user_id,
                'pet_owner_id' => $owner->id,
                'created_at' => $endsAt->addDay(),
                'updated_at' => $endsAt->addDay(),
            ])->save();
        }

        return $booking;
    }

    private function history(Booking $booking, BookingStatus $status, CarbonImmutable $requestedAt, bool $released): void
    {
        $owner = $booking->pet_owner_id;
        $host = $booking->host_id;
        $startsAt = $booking->starts_at->toImmutable();
        $endsAt = $booking->ends_at->toImmutable();
        $acceptedAt = $requestedAt->addHours(3);
        $paidAt = $acceptedAt->addHours(2);

        $this->event($booking, null, BookingStatus::Requested, $owner, $requestedAt);

        if ($status === BookingStatus::Requested) {
            return;
        }

        $this->event($booking, BookingStatus::Requested, BookingStatus::Accepted, $host, $acceptedAt);

        if ($status === BookingStatus::Accepted) {
            $booking->forceFill(['payment_due_at' => CarbonImmutable::now()->addHours(20)->min($startsAt)])->save();

            return;
        }

        $this->event($booking, BookingStatus::Accepted, BookingStatus::Confirmed, $owner, $paidAt);
        $this->entry($booking, null, WalletEntryType::Hold, $booking->price_cents, $paidAt);

        if ($status === BookingStatus::Cancelled) {
            // RN-13: cancelled by the host, the pet owner gets everything back.
            $cancelledAt = $paidAt->addDay();
            $this->event($booking, BookingStatus::Confirmed, BookingStatus::Cancelled, $host, $cancelledAt, 'Imprevisto familiar');
            $this->settle($booking, $this->calculator->cancellationByHost($booking->price_cents), $cancelledAt);

            return;
        }

        if ($status === BookingStatus::Confirmed) {
            return;
        }

        $this->event($booking, BookingStatus::Confirmed, BookingStatus::InProgress, null, $startsAt);

        if ($status === BookingStatus::InProgress) {
            return;
        }

        $shares = $this->calculator->completion($booking->base_amount_cents, $booking->price_cents);
        $booking->forceFill(['refund_cents' => $shares->refund, 'payout_cents' => $shares->payout, 'fee_cents' => $shares->fee])->save();
        $this->event($booking, BookingStatus::InProgress, BookingStatus::Completed, null, $endsAt);

        if ($released) {
            $releasedAt = $endsAt->addHours(5);
            $this->settle($booking, $shares, $releasedAt);
            $booking->forceFill(['released_at' => $releasedAt])->save();
            $this->event($booking, BookingStatus::Completed, BookingStatus::Completed, $owner, $releasedAt, __('bookings.history_notes.released'));
        }
    }

    private function event(Booking $booking, ?BookingStatus $from, BookingStatus $to, ?int $actorId, CarbonImmutable $at, ?string $reason = null): void
    {
        $booking->events()->create(['from_status' => $from, 'to_status' => $to, 'actor_id' => $actorId, 'reason' => $reason, 'occurred_at' => $at]);
    }

    private function settle(Booking $booking, Shares $shares, CarbonImmutable $at): void
    {
        $this->entry($booking, null, WalletEntryType::Hold, -$booking->price_cents, $at);
        $this->entry($booking, $booking->pet_owner_id, WalletEntryType::Refund, $shares->refund, $at);
        $this->entry($booking, $booking->host_id, WalletEntryType::Payout, $shares->payout, $at);
        $this->entry($booking, null, WalletEntryType::Fee, $shares->fee, $at);
    }

    private function entry(Booking $booking, ?int $userId, WalletEntryType $type, int $cents, CarbonImmutable $at): void
    {
        if ($cents !== 0) {
            $booking->walletEntries()->make(['user_id' => $userId, 'type' => $type, 'amount_cents' => $cents])->forceFill(['created_at' => $at])->save();
        }
    }
}
