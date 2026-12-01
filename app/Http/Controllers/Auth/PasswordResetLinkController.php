<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    /**
     * Display the password reset link request view.
     */
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Handle an incoming password reset link request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        Password::sendResetLink($request->only('email'));

        // The answer is the same whether the e-mail has an account or not, and whether a link
        // was sent a moment ago, so the form does not tell who is registered (RF-02, RNF-03).
        $status = __('passwords.sent_if_registered');

        // The sign in modal sends the form without leaving the page (RF-02).
        if ($request->expectsJson()) {
            return response()->json(['status' => $status]);
        }

        return back()->with('status', $status);
    }
}
