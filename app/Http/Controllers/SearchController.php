<?php

namespace App\Http\Controllers;

use App\Http\Requests\SearchListingsRequest;
use App\Services\ListingSearchService;
use Illuminate\View\View;

class SearchController extends Controller
{
    /**
     * Open to visitors (ERS section 2.2).
     */
    public function __invoke(SearchListingsRequest $request, ListingSearchService $search): View
    {
        return view('search.index', [
            'results' => $search->search($request->validated(), $request->user()),
        ]);
    }
}
