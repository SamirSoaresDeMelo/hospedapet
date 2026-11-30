<?php

namespace App\Providers;

use App\View\Composers\HomeShowcase;
use App\View\Composers\SearchBar;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer('home.content', HomeShowcase::class);
        View::composer('layouts.site-navigation', SearchBar::class);
    }
}
