<?php

namespace App\Http\Controllers;

use App\Http\Requests\SavePetRequest;
use App\Models\Pet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PetController extends Controller
{
    public function index(Request $request): View
    {
        return view('pets.index', [
            'pets' => $request->user()->pets()->active()->orderBy('name')->get(),
        ]);
    }

    /**
     * The form is a modal of the pets page; this address opens it there.
     */
    public function create(): RedirectResponse
    {
        return redirect()->route('pets.index', ['new' => 1]);
    }

    public function store(SavePetRequest $request): RedirectResponse
    {
        $this->save($request, $request->user()->pets()->make());

        return redirect()->route('pets.index')->with('success', __('pets.created'));
    }

    public function edit(Pet $pet): View
    {
        Gate::authorize('manage', $pet);

        return view('pets.form', ['pet' => $pet]);
    }

    public function update(SavePetRequest $request, Pet $pet): RedirectResponse
    {
        $this->save($request, $pet);

        return redirect()->route('pets.index')->with('success', __('pets.updated'));
    }

    /**
     * RN-23: pets are archived, never deleted.
     */
    public function archive(Pet $pet): RedirectResponse
    {
        Gate::authorize('manage', $pet);

        $pet->forceFill(['archived_at' => now()])->save();

        return redirect()->route('pets.index')->with('success', __('pets.archived'));
    }

    private function save(SavePetRequest $request, Pet $pet): void
    {
        $pet->fill($request->safe()->except(['photo', 'remove_photo']));
        $previousPhoto = $pet->photo_path;

        if ($request->hasFile('photo')) {
            $pet->photo_path = $request->file('photo')->store('pet-photos', 'public');
        } elseif ($request->boolean('remove_photo')) {
            $pet->photo_path = null;
        }

        $pet->save();

        if ($previousPhoto !== null && $previousPhoto !== $pet->photo_path) {
            Storage::disk('public')->delete($previousPhoto);
        }
    }
}
