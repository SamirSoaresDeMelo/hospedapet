<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        // The sign in modal opens over the home page (layouts/auth-modal).
        return view('home');
    }

    /**
     * One account serves both pet owners and hosts (RN-01). The consent is stored with it (RF-04).
     */
    public function store(RegisterRequest $request): RedirectResponse
    {
        $user = DB::transaction(function () use ($request): User {
            $user = User::create($request->safe()->except('terms'));

            foreach (config('hospedapet.consent_versions') as $document => $version) {
                $user->consents()->create([
                    'document' => $document,
                    'version' => $version,
                    'accepted_at' => now(),
                ]);
            }

            return $user;
        });

        event(new Registered($user));

        Auth::login($user);

        // The new account goes on to complete the profile, starting with a photo.
        return redirect()->route('profile.edit')->with('welcome', true);
    }
}
