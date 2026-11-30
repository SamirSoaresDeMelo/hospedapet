<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        // The sign in modal opens over the home page (layouts/auth-modal).
        return view('home');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        return redirect()->intended($this->pageBeforeSignIn($request));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }

    /**
     * The page where the modal was opened, or the dashboard when it was opened over the home page
     * or by the sign in address.
     */
    private function pageBeforeSignIn(Request $request): string
    {
        $previous = url()->previous();
        $path = '/'.ltrim((string) parse_url($previous, PHP_URL_PATH), '/');

        return in_array($path, ['/', '/login', '/register'], true) || ! str_starts_with($previous, url('/'))
            ? route('dashboard', absolute: false)
            : $previous;
    }
}
