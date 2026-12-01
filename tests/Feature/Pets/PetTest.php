<?php

use App\Enums\PetSize;
use App\Enums\PetSpecies;
use App\Models\Booking;
use App\Models\Pet;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function petPayload(array $overrides = []): array
{
    return array_replace([
        'name' => 'Thor',
        'species' => 'dog',
        'size' => 'medium',
        'breed' => 'Vira-lata',
        'age_years' => 4,
        'special_needs' => 'Alergia a frango.',
    ], $overrides);
}

beforeEach(function () {
    Storage::fake('public');
    $this->owner = User::factory()->create();
});

it('registers a pet with all its data and a photo', function () {
    $this->actingAs($this->owner)
        ->post(route('pets.store'), petPayload(['photo' => UploadedFile::fake()->image('thor.jpg')]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('pets.index'));

    $pet = Pet::sole();

    expect($pet->user_id)->toEqual($this->owner->id)
        ->and($pet->species)->toBe(PetSpecies::Dog)
        ->and($pet->size)->toBe(PetSize::Medium)
        ->and($pet->age_years)->toEqual(4)
        ->and($pet->special_needs)->toBe('Alergia a frango.');
    Storage::disk('public')->assertExists($pet->photo_path);

    $this->get(route('pets.index'))->assertOk()->assertSee('Thor')->assertSee('Vira-lata')->assertSee('Alergia a frango.');
});

it('needs only name, species and size', function () {
    $this->actingAs($this->owner)
        ->post(route('pets.store'), ['name' => 'Mia', 'species' => 'cat', 'size' => 'small'])
        ->assertSessionHasNoErrors();

    expect(Pet::sole()->photo_path)->toBeNull();
});

it('registers pets of every species the platform hosts', function (PetSpecies $species) {
    $this->actingAs($this->owner)
        ->post(route('pets.store'), ['name' => 'Piu', 'species' => $species->value, 'size' => 'small'])
        ->assertSessionHasNoErrors();

    expect(Pet::sole()->species)->toBe($species);
})->with(PetSpecies::cases());

it('refuses invalid pet data', function (array $overrides, string $field) {
    $this->actingAs($this->owner)
        ->post(route('pets.store'), petPayload($overrides))
        ->assertSessionHasErrors($field);

    $this->assertDatabaseCount('pets', 0);
})->with([
    'no name' => [['name' => ''], 'name'],
    'no species' => [['species' => ''], 'species'],
    'unknown species' => [['species' => 'fish'], 'species'],
    'no size' => [['size' => ''], 'size'],
    'unknown size' => [['size' => 'huge'], 'size'],
    'negative age' => [['age_years' => -1], 'age_years'],
    'special needs too long' => [['special_needs' => str_repeat('a', 501)], 'special_needs'],
]);

it('accepts only images of up to 5 MB as pet photo', function (Closure $file) {
    $this->actingAs($this->owner)
        ->post(route('pets.store'), petPayload(['photo' => $file()]))
        ->assertSessionHasErrors('photo');

    expect(Storage::disk('public')->allFiles())->toBeEmpty();
})->with([
    'not an image' => [fn () => UploadedFile::fake()->create('document.pdf', 10, 'application/pdf')],
    'larger than 5 MB' => [fn () => UploadedFile::fake()->image('big.jpg')->size(5121)],
]);

it('edits a pet, replacing and removing the photo', function () {
    $this->actingAs($this->owner)->post(route('pets.store'), petPayload(['photo' => UploadedFile::fake()->image('a.jpg')]));
    $pet = Pet::sole();
    $first = $pet->photo_path;

    $this->put(route('pets.update', $pet), petPayload(['name' => 'Thor II', 'photo' => UploadedFile::fake()->image('b.png')]))
        ->assertSessionHasNoErrors();
    $second = $pet->refresh()->photo_path;

    expect($pet->name)->toBe('Thor II');
    Storage::disk('public')->assertMissing($first);

    $this->put(route('pets.update', $pet), petPayload(['remove_photo' => '1']));

    expect($pet->refresh()->photo_path)->toBeNull();
    Storage::disk('public')->assertMissing($second);
});

it('deletes a pet that never took part in a booking, with its photo', function () {
    $this->actingAs($this->owner)->post(route('pets.store'), petPayload(['name' => 'Rex', 'photo' => UploadedFile::fake()->image('rex.jpg')]));
    $pet = Pet::sole();

    $this->delete(route('pets.destroy', $pet))
        ->assertRedirect(route('pets.index'))
        ->assertSessionHas('success', __('pets.deleted'));

    $this->assertDatabaseCount('pets', 0);
    Storage::disk('public')->assertMissing($pet->photo_path);
    $this->get(route('pets.index'))->assertDontSee('Rex');
});

it('keeps a deleted pet that took part in a booking, archived for the history (RN-23)', function () {
    $pet = Pet::factory()->create(['user_id' => $this->owner->id, 'name' => 'Rex']);
    Booking::factory()->create(['pet_owner_id' => $this->owner->id])->pets()->attach($pet);

    $this->actingAs($this->owner)->delete(route('pets.destroy', $pet))->assertSessionHas('success', __('pets.deleted'));

    expect($pet->refresh()->archived_at)->not->toBeNull();
    $this->assertDatabaseCount('pets', 1);
    $this->get(route('pets.index'))->assertDontSee('Rex');
    $this->get(route('pets.edit', $pet))->assertForbidden();
});

it('confirms the deletion with the site dialog', function () {
    Pet::factory()->create(['user_id' => $this->owner->id, 'name' => 'Rex']);

    $this->actingAs($this->owner)->get(route('pets.index'))
        ->assertSee(__('pets.confirm_delete_title', ['name' => 'Rex']))
        ->assertSee("\$dispatch('confirm-action'", escape: false);
});

it('edits a pet in a modal of the list, reopened with what was typed after a refused attempt', function () {
    $pet = Pet::factory()->create(['user_id' => $this->owner->id, 'name' => 'Rex']);

    $this->actingAs($this->owner)->get(route('pets.edit', $pet))->assertRedirect(route('pets.index', ['edit' => $pet->id]));
    $this->get(route('pets.index', ['edit' => $pet->id]))
        ->assertSee("\$dispatch('open-dialog', 'edit-pet-{$pet->id}')", escape: false)
        ->assertSee('action="'.route('pets.update', $pet).'"', escape: false);

    $this->from(route('pets.index'))
        ->put(route('pets.update', $pet), petPayload(['_pet_form' => "edit-{$pet->id}", 'name' => 'Rex Novo', 'size' => 'gigante']))
        ->assertSessionHasErrors('size');

    $this->get(route('pets.index'))
        ->assertSee('value="Rex Novo"', escape: false)
        // The modal of the new pet stays empty: the error belongs to the edit.
        ->assertSee('id="new_pet_name" type="text" name="name" value=""', escape: false);
});

it('keeps other users away from a pet (RNF-04)', function () {
    $pet = Pet::factory()->create(['name' => 'Alheio']);

    $this->actingAs($this->owner);
    $this->get(route('pets.index'))->assertDontSee('Alheio');
    $this->get(route('pets.edit', $pet))->assertForbidden();
    $this->put(route('pets.update', $pet), petPayload())->assertForbidden();
    $this->delete(route('pets.destroy', $pet))->assertForbidden();

    expect($pet->refresh()->name)->toBe('Alheio')
        ->and($pet->archived_at)->toBeNull();
});

it('ignores an owner sent by the form', function () {
    $other = User::factory()->create();

    $this->actingAs($this->owner)->post(route('pets.store'), petPayload(['user_id' => $other->id]));

    expect(Pet::sole()->user_id)->toEqual($this->owner->id);
});

it('requires authentication', function () {
    $this->get(route('pets.index'))->assertRedirect(route('login'));
    $this->post(route('pets.store'), petPayload())->assertRedirect(route('login'));
});

it('archives the pets and removes their photos when the account is closed (RF-05)', function () {
    $this->actingAs($this->owner)->post(route('pets.store'), petPayload(['photo' => UploadedFile::fake()->image('thor.jpg')]));
    $path = Pet::sole()->photo_path;

    $this->delete(route('profile.destroy'), ['password' => 'password'])->assertSessionHasNoErrors();

    expect(Pet::sole()->archived_at)->not->toBeNull()
        ->and(Pet::sole()->photo_path)->toBeNull()
        ->and(Pet::sole()->special_needs)->toBeNull();
    Storage::disk('public')->assertMissing($path);
});

it('registers a new pet in a modal over the list', function () {
    $this->actingAs($this->owner)->get(route('pets.index'))
        ->assertOk()
        ->assertSee("\$dispatch('open-dialog', 'new-pet')", escape: false)
        ->assertSee('action="'.route('pets.store').'"', escape: false)
        ->assertSee('placeholder="'.__('pets.placeholders.name').'"', escape: false)
        ->assertSee('<input type="hidden" name="species"', escape: false)
        ->assertSee('photoCropper', escape: false);
});

it('opens the modal from the old address of the form', function () {
    $this->actingAs($this->owner)->get(route('pets.create'))->assertRedirect(route('pets.index', ['new' => 1]));

    $this->get(route('pets.index', ['new' => 1]))->assertSee('open: true', escape: false);
});

it('reopens the modal with what was typed after a refused attempt', function () {
    $this->actingAs($this->owner)
        ->from(route('pets.index'))
        ->post(route('pets.store'), ['_pet_form' => 'create', 'name' => 'Thor', 'species' => 'dog'])
        ->assertRedirect(route('pets.index'))
        ->assertSessionHasErrors('size');

    $this->get(route('pets.index'))
        ->assertSee('open: true', escape: false)
        ->assertSee('value="Thor"', escape: false);
});
