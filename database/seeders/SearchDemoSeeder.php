<?php

namespace Database\Seeders;

use App\Enums\ListingStatus;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * Fictitious listings to try the search while there is no screen to publish them (RNF-03).
 * Run with: php artisan db:seed --class=SearchDemoSeeder. Safe to run more than once.
 * The host account is busca.anfitriao@example.com, password "password".
 */
class SearchDemoSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        if (app()->isProduction()) {
            return;
        }

        $host = User::firstOrCreate(
            ['email' => 'busca.anfitriao@example.com'],
            ['name' => 'Anfitrião de Demonstração', 'phone' => '38900000000', 'city' => 'Montes Claros', 'neighborhood' => 'Centro', 'password' => 'password'],
        );

        if ($host->listings()->exists()) {
            return;
        }

        $this->listing($host, 'Quintal Amplo', 'Centro', 'Montes Claros', 3,
            ['dog-small' => 6000, 'dog-medium' => 8000, 'dog-large' => 10000], food: ['dog-small', 'dog-medium']);
        $this->listing($host, 'Apartamento dos Gatos', 'São Luiz', 'Montes Claros', 2,
            ['cat-small' => 4000, 'cat-medium' => 4500]);
        $this->listing($host, 'Cantinho Econômico', 'Major Prates', 'Montes Claros', 1,
            ['dog-small' => 3000, 'cat-small' => 3000]);
        $this->listing($host, 'Chácara de Pirapora', 'Santos Dumont', 'Pirapora', 5,
            ['dog-medium' => 7000, 'dog-large' => 9000], food: ['dog-large']);

        // Blocked for a whole week, to see the period filter working.
        $blocked = $this->listing($host, 'Casa em Reforma', 'Centro', 'Montes Claros', 2, ['dog-small' => 5000]);
        $blocked->unavailablePeriods()->create([
            'starts_at' => now()->addDays(7)->startOfDay(),
            'ends_at' => now()->addDays(14)->startOfDay(),
        ]);

        $this->listing($host, 'Anúncio Pausado', 'Centro', 'Montes Claros', 2, ['dog-small' => 5000], status: ListingStatus::Paused);
    }

    /**
     * @param  array<string, int>  $rates  daily rate in cents by "species-size"
     * @param  list<string>  $food  combinations compatible with the host food
     */
    private function listing(
        User $host,
        string $title,
        string $neighborhood,
        string $city,
        int $capacity,
        array $rates,
        array $food = [],
        ListingStatus $status = ListingStatus::Published,
    ): Listing {
        $listing = new Listing([
            'title' => $title,
            'description' => 'Anúncio fictício para demonstração.',
            'zip_code' => '39400000',
            'street' => 'Rua Fictícia',
            'street_number' => '100',
            'neighborhood' => $neighborhood,
            'city' => $city,
            'state' => 'MG',
            'capacity' => $capacity,
        ]);
        $listing->forceFill(['user_id' => $host->id, 'status' => $status, 'published_at' => now()])->save();

        $combination = fn (string $key): array => array_combine(['species', 'size'], explode('-', $key));

        foreach ($rates as $key => $cents) {
            $listing->rates()->create([...$combination($key), 'daily_rate_cents' => $cents]);
        }

        if ($food !== []) {
            $listing->food()->create(['description' => 'Ração premium', 'daily_price_cents' => 1000])
                ->compatibilities()->createMany(array_map($combination, $food));
        }

        return $listing;
    }
}
