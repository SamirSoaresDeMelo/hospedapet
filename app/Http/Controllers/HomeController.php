<?php

namespace App\Http\Controllers;

use App\Enums\ListingStatus;
use App\Enums\PetSize;
use App\Enums\PetSpecies;
use App\Models\Listing;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * The home page of the prototype: showcases of published listings and shortcuts to the search.
 */
class HomeController extends Controller
{
    private const SHOWCASE_SIZE = 4;

    public function __invoke(): View
    {
        return view('home', [
            'popular' => $this->published()
                ->orderByDesc('reviews_avg_rating')
                ->orderByDesc('reviews_count')
                ->latest('published_at')
                ->limit(self::SHOWCASE_SIZE)
                ->get(),
            'largeDogs' => $this->published()
                ->whereHas('rates', fn (Builder $rates) => $rates->where('species', PetSpecies::Dog)->where('size', PetSize::Large))
                ->latest('published_at')
                ->limit(self::SHOWCASE_SIZE)
                ->get(),
            'places' => [
                'all' => $this->places(null),
                PetSpecies::Dog->value => $this->places(PetSpecies::Dog),
                PetSpecies::Cat->value => $this->places(PetSpecies::Cat),
            ],
        ]);
    }

    /**
     * @return Builder<Listing>
     */
    private function published(): Builder
    {
        return Listing::query()
            ->where('status', ListingStatus::Published)
            ->with(['photos', 'rates'])
            ->withCount('reviews')
            ->withAvg('reviews', 'rating');
    }

    /**
     * Neighborhoods with published listings, the busiest first.
     *
     * @return Collection<int, object{neighborhood: string, city: string, state: string, total: int}>
     */
    private function places(?PetSpecies $species): Collection
    {
        return Listing::query()
            ->where('status', ListingStatus::Published)
            ->when($species, fn (Builder $query) => $query->whereHas('rates', fn (Builder $rates) => $rates->where('species', $species)))
            ->selectRaw('neighborhood, city, state, count(*) as total')
            ->groupBy('neighborhood', 'city', 'state')
            ->orderByDesc('total')
            ->orderBy('neighborhood')
            ->limit(15)
            ->toBase()
            ->get();
    }
}
