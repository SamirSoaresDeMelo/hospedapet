<?php

namespace App\View\Composers;

use App\Enums\ListingStatus;
use App\Enums\PetSize;
use App\Enums\PetSpecies;
use App\Models\Listing;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * The showcases of the home page. The account screens open over the same content, so every view
 * that includes home.content gets them.
 */
class HomeShowcase
{
    private const SHOWCASE_SIZE = 4;

    public function compose(View $view): void
    {
        $view->with([
            'popular' => $this->published()
                ->orderByDesc('reviews_avg_rating')
                ->orderByDesc('reviews_count')
                ->latest('published_at')
                ->limit(self::SHOWCASE_SIZE)
                ->get(),
            'largeDogs' => $this->published()
                ->whereHas('rates', fn (Builder $rates) => $rates->priced()->where('species', PetSpecies::Dog)->where('size', PetSize::Large))
                ->latest('published_at')
                ->limit(self::SHOWCASE_SIZE)
                ->get(),
            'places' => [
                'all' => $this->places(null),
                ...collect(PetSpecies::cases())->mapWithKeys(fn (PetSpecies $species): array => [$species->value => $this->places($species)])->all(),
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
            ->when($species, fn (Builder $query) => $query->whereHas('rates', fn (Builder $rates) => $rates->priced()->where('species', $species)))
            ->selectRaw('neighborhood, city, state, count(*) as total')
            ->groupBy('neighborhood', 'city', 'state')
            ->orderByDesc('total')
            ->orderBy('neighborhood')
            ->limit(15)
            ->toBase()
            ->get();
    }
}
