<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * The account screens (Figma "Login/Register"): a card over the dimmed site, with an optional
 * back arrow and a close button that returns to the home page.
 */
class GuestLayout extends Component
{
    public function __construct(
        public ?string $title = null,
        public ?string $back = null,
    ) {}

    public function render(): View
    {
        return view('layouts.guest');
    }
}
