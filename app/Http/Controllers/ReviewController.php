<?php

namespace App\Http\Controllers;

use App\Exceptions\BusinessRuleException;
use App\Models\Booking;
use App\Services\ReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * RF-27: the pet owner reviews the host after the stay.
 */
class ReviewController extends Controller
{
    public function edit(Request $request, Booking $booking): View|RedirectResponse
    {
        Gate::authorize('review', $booking);

        $review = $booking->review;

        if (! $booking->canBeReviewedBy($request->user()) || ($review !== null && ! $review->isEditable())) {
            return redirect()->route('bookings.show', $booking);
        }

        return view('reviews.edit', ['booking' => $booking->load(['listing', 'host']), 'review' => $review]);
    }

    public function update(Request $request, Booking $booking, ReviewService $reviews): RedirectResponse
    {
        Gate::authorize('review', $booking);

        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:'.config('hospedapet.review_comment_max')],
        ]);

        try {
            $reviews->submit($booking, $request->user(), (int) $data['rating'], filled($data['comment'] ?? null) ? trim($data['comment']) : null);
        } catch (BusinessRuleException $refusal) {
            return redirect()->route('bookings.show', $booking)->withErrors(['rule' => __($refusal->translationKey)]);
        }

        return redirect()->route('bookings.show', $booking)->with('success', __('reviews.saved'));
    }
}
