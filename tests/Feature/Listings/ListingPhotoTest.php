<?php

use App\Models\Listing;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    $this->host = User::factory()->create();
    $this->listing = Listing::factory()->draft()->create(['user_id' => $this->host->id]);
});

it('uploads a photo and shows it on the data step (RF-07)', function () {
    $this->actingAs($this->host)
        ->post(route('listings.photos.store', $this->listing), ['photo' => UploadedFile::fake()->image('quintal.jpg')])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('listings.edit', $this->listing));

    $photo = $this->listing->photos()->sole();
    Storage::disk('public')->assertExists($photo->path);

    $this->get(route('listings.section', [$this->listing, 'data']))->assertOk()->assertSee($photo->url())->assertSee('Capa');
});

it('accepts only JPG, PNG or WebP images of up to 5 MB (RNF-04)', function (Closure $file) {
    $this->actingAs($this->host)
        ->post(route('listings.photos.store', $this->listing), ['photo' => $file()])
        ->assertSessionHasErrors('photo');

    expect($this->listing->photos()->exists())->toBeFalse();
})->with([
    'not an image' => [fn () => UploadedFile::fake()->create('documento.pdf', 10, 'application/pdf')],
    'GIF image' => [fn () => UploadedFile::fake()->image('animado.gif')],
    'larger than 5 MB' => [fn () => UploadedFile::fake()->image('grande.jpg')->size(5121)],
]);

it('shows the photo limit next to the upload (RF-07)', function () {
    $listing = Listing::factory()->withPhotos(10)->create(['user_id' => $this->host->id]);

    $this->actingAs($this->host)
        ->post(route('listings.photos.store', $listing), ['photo' => UploadedFile::fake()->image('extra.jpg')])
        ->assertSessionHasErrors(['photo' => __('listings.photos_limit', ['max' => 10])]);
});

it('removes a photo of the listing', function () {
    $this->actingAs($this->host)->post(route('listings.photos.store', $this->listing), ['photo' => UploadedFile::fake()->image('a.jpg')]);
    $photo = $this->listing->photos()->sole();

    $this->delete(route('listings.photos.destroy', [$this->listing, $photo]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('listings.edit', $this->listing));

    expect($this->listing->photos()->exists())->toBeFalse();
    Storage::disk('public')->assertMissing($photo->path);
});

it('reorders the photos, the first one becoming the cover', function () {
    $listing = Listing::factory()->withPhotos(2)->create(['user_id' => $this->host->id]);
    [$first, $second] = $listing->photos()->pluck('id')->all();

    $this->actingAs($this->host)
        ->put(route('listings.photos.reorder', $listing), ['photos' => [$second, $first]])
        ->assertSessionHasNoErrors();

    expect($listing->photos()->pluck('id')->all())->toBe([$second, $first]);
});

it('does not let other users change the photos', function () {
    $listing = Listing::factory()->withPhotos(2)->create();
    $photo = $listing->photos()->first();

    $this->actingAs($this->host)
        ->post(route('listings.photos.store', $listing), ['photo' => UploadedFile::fake()->image('a.jpg')])
        ->assertForbidden();
    $this->delete(route('listings.photos.destroy', [$listing, $photo]))->assertForbidden();
    $this->put(route('listings.photos.reorder', $listing), ['photos' => [2, 1]])->assertForbidden();

    expect($listing->photos()->count())->toBe(2);
});

it('does not remove a photo through another listing', function () {
    $foreignPhoto = Listing::factory()->withPhotos()->create()->photos()->first();

    $this->actingAs($this->host)
        ->delete(route('listings.photos.destroy', [$this->listing, $foreignPhoto]))
        ->assertNotFound();

    expect($foreignPhoto->fresh())->not->toBeNull();
});
