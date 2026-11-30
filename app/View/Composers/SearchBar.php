<?php

namespace App\View\Composers;

use App\Enums\ListingStatus;
use App\Enums\PetSpecies;
use App\Models\Listing;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The search bar of the header: the cities with published listings, what is being searched and,
 * on the search page, the other filters, which a new search keeps.
 */
class SearchBar
{
    /**
     * Fields edited by the bar itself.
     */
    public const FIELDS = ['city', 'neighborhood', 'starts_at', 'ends_at', 'species', 'page'];

    public function __construct(private readonly Request $request) {}

    public function compose(View $view): void
    {
        $view->with([
            'searchCities' => Listing::query()
                ->where('status', ListingStatus::Published)
                ->selectRaw('city, state, count(*) as total')
                ->groupBy('city', 'state')
                ->orderByDesc('total')
                ->orderBy('city')
                ->toBase()
                ->get()
                ->map(fn (object $row): array => ['city' => $row->city, 'state' => $row->state])
                ->all(),
            'searchSpecies' => collect(PetSpecies::cases())->mapWithKeys(fn (PetSpecies $case) => [$case->value => __("search.species_plural.{$case->value}")])->all(),
            'searchCity' => $this->text('city'),
            'searchSpeciesValue' => PetSpecies::tryFrom($this->text('species'))?->value ?? '',
            'searchCheckIn' => $this->day('starts_at'),
            'searchCheckOut' => $this->day('ends_at'),
            'searchKept' => $this->request->routeIs('listings.search') ? $this->request->except(self::FIELDS) : [],
        ]);
    }

    private function text(string $key): string
    {
        $value = $this->request->query($key);

        return is_string($value) ? trim($value) : '';
    }

    /**
     * The day of a moment sent as "2026-12-05T12:00" or typed as "05/12/2026 12:00".
     */
    private function day(string $key): ?string
    {
        $value = $this->text($key);

        if (preg_match('/^(\d{4}-\d{2}-\d{2})T/', $value, $iso) === 1) {
            return $iso[1];
        }

        return preg_match('/^(\d{2})\/(\d{2})\/(\d{4})/', $value, $typed) === 1 ? "{$typed[3]}-{$typed[2]}-{$typed[1]}" : null;
    }
}
