<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Booking;
use App\Models\Review;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * RF-27 and RN-21: the pet owner reviews a stay that ended or was interrupted, once, and may
 * change the review for 24 hours.
 */
class ReviewService
{
    /**
     * @throws BusinessRuleException when the booking cannot be reviewed or the review is closed
     */
    public function submit(Booking $booking, User $petOwner, int $rating, ?string $comment): Review
    {
        return DB::transaction(function () use ($booking, $petOwner, $rating, $comment): Review {
            $locked = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if (! $locked->canBeReviewedBy($petOwner)) {
                throw new BusinessRuleException('reviews.not_allowed');
            }

            $review = $locked->review;

            if ($review !== null && ! $review->isEditable()) {
                throw new BusinessRuleException('reviews.closed');
            }

            $review ??= new Review;
            $review->fill(['rating' => $rating, 'comment' => $comment]);
            $review->booking_id = $locked->id;
            $review->listing_id = $locked->listing_id;
            $review->host_id = $locked->host_id;
            $review->pet_owner_id = $locked->pet_owner_id;
            $review->save();

            return $review;
        });
    }
}
