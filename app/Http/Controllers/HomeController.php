<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

/**
 * The home page of the prototype. Its showcases come from App\View\Composers\HomeShowcase.
 */
class HomeController extends Controller
{
    public function __invoke(): View
    {
        return view('home');
    }
}
