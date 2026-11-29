<?php

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Review;
use App\Models\User;

function finishedStay(BookingStatus $status = BookingStatus::Completed): Booking
{
    return Booking::factory()->status($status)->withPets()->create();
}

it('lets the pet owner review a stay that ended or was interrupted (RF-27, RN-21)', function (BookingStatus $status) {
    $booking = finishedStay($status);

    $this->actingAs($booking->petOwner)->get(route('bookings.review.edit', $booking))->assertOk();
    $this->put(route('bookings.review.update', $booking), ['rating' => 5, 'comment' => '  O Thor voltou feliz!  '])
        ->assertRedirect(route('bookings.show', $booking))
        ->assertSessionHas('success', __('reviews.saved'));

    $review = Review::sole();
    expect([$review->booking_id, $review->listing_id, $review->host_id, $review->pet_owner_id, $review->rating, $review->comment])
        ->toBe([$booking->id, $booking->listing_id, $booking->host_id, $booking->pet_owner_id, 5, 'O Thor voltou feliz!']);
})->with([BookingStatus::Completed, BookingStatus::Interrupted]);

it('keeps a single review per booking, changeable for 24 hours (RF-27)', function () {
    $booking = finishedStay();
    $this->actingAs($booking->petOwner)->put(route('bookings.review.update', $booking), ['rating' => 3]);

    $this->travel(23)->hours();
    $this->put(route('bookings.review.update', $booking), ['rating' => 4, 'comment' => 'Melhor do que pensei'])->assertSessionHasNoErrors();
    expect(Review::sole()->rating)->toBe(4);

    $this->travel(2)->hours();
    $this->put(route('bookings.review.update', $booking), ['rating' => 1])
        ->assertSessionHasErrors(['rule' => __('reviews.closed')]);
    expect(Review::sole()->rating)->toBe(4);
});

it('refuses a review before the stay ends (RN-21)', function (BookingStatus $status) {
    $booking = finishedStay($status);

    $this->actingAs($booking->petOwner)
        ->put(route('bookings.review.update', $booking), ['rating' => 5])
        ->assertSessionHasErrors(['rule' => __('reviews.not_allowed')]);

    expect(Review::count())->toBe(0);
})->with([BookingStatus::Confirmed, BookingStatus::InProgress, BookingStatus::Cancelled]);

it('refuses an invalid review next to the field', function (array $payload, string $field) {
    $booking = finishedStay();

    $this->actingAs($booking->petOwner)
        ->put(route('bookings.review.update', $booking), $payload)
        ->assertSessionHasErrors($field);

    expect(Review::count())->toBe(0);
})->with([
    'no rating' => [['comment' => 'Ótimo'], 'rating'],
    'rating above 5' => [['rating' => 6], 'rating'],
    'rating below 1' => [['rating' => 0], 'rating'],
    'comment longer than 500 characters' => [['rating' => 5, 'comment' => str_repeat('a', 501)], 'comment'],
]);

it('lets only the pet owner review', function (Closure $user) {
    $booking = finishedStay();

    $this->actingAs($user($booking))->put(route('bookings.review.update', $booking), ['rating' => 5])->assertForbidden();

    expect(Review::count())->toBe(0);
})->with([
    'host' => [fn (Booking $booking) => $booking->host],
    'stranger' => [fn () => User::factory()->create()],
]);

it('offers the review on the booking page and shows it to both parties', function () {
    $booking = finishedStay();

    $this->actingAs($booking->petOwner)->get(route('bookings.show', $booking))->assertSee(route('bookings.review.edit', $booking));
    $this->put(route('bookings.review.update', $booking), ['rating' => 4, 'comment' => 'Muito atenciosa']);

    $this->actingAs($booking->host)->get(route('bookings.show', $booking))
        ->assertSee(__('reviews.host_review'))
        ->assertSee('★★★★☆')
        ->assertSee('Muito atenciosa')
        ->assertDontSee(route('bookings.review.edit', $booking));
});
