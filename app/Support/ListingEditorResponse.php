<?php

namespace App\Support;

use App\Models\Listing;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The answer of a change made in the listing editor. The editor sends its forms in the background
 * and gets JSON: the message, the title and status for the top of the page and the sections to load
 * again, because the change affects them. A form sent without the editor goes back to the page.
 */
class ListingEditorResponse
{
    /**
     * Sections of the editor, in the order of its menu.
     */
    public const SECTIONS = ['data', 'address', 'pets', 'pricing', 'availability', 'publish'];

    /**
     * @param  list<string>  $reload  sections affected by the change; the publish summary always is
     */
    public static function make(Request $request, Listing $listing, string $message, array $reload = [], ?string $redirect = null): JsonResponse|RedirectResponse
    {
        if (! $request->expectsJson()) {
            return redirect($redirect ?? route('listings.edit', $listing))->with('success', $message);
        }

        $listing->refresh();

        return response()->json([
            'message' => $message,
            'listing' => self::summary($listing),
            'reload' => array_values(array_unique([...$reload, 'publish'])),
            'redirect' => $redirect,
        ]);
    }

    /**
     * @return array{id: int, title: string, status: string, status_label: string, checklist: array<string, bool>}
     */
    public static function summary(Listing $listing): array
    {
        return [
            'id' => $listing->id,
            'title' => $listing->title,
            'status' => $listing->status->value,
            'status_label' => __("listings.statuses.{$listing->status->value}"),
            'checklist' => ListingChecklist::of($listing)->items,
        ];
    }
}
