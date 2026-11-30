<?php

use App\Http\Controllers\ArchiveListingController;
use App\Http\Controllers\BookingCancellationController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\BookingPaymentController;
use App\Http\Controllers\BookingRequestController;
use App\Http\Controllers\BookingResponseController;
use App\Http\Controllers\ConfirmReturnController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ListingController;
use App\Http\Controllers\ListingPhotoController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PauseListingController;
use App\Http\Controllers\PetController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicProfileController;
use App\Http\Controllers\PublishListingController;
use App\Http\Controllers\ReorderListingPhotosController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\UnavailablePeriodController;
use App\Http\Controllers\UpdateListingFoodController;
use App\Http\Controllers\UpdateListingRatesController;
use App\Http\Controllers\WalletController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::view('/listings/preview', 'listings.show', [
    'listing' => [
        'title' => 'Apto São Luiz',
        'neighborhood' => 'Jardim São Luiz',
        'city' => 'Montes Claros',
        'state' => 'MG',
        'rating' => 4.91,
        'reviews_count' => 22,
        'is_rare_find' => true,
        'daily_rates' => [
            ['species' => 'dog', 'size' => 'small', 'price_cents' => 19950],
            ['species' => 'dog', 'size' => 'medium', 'price_cents' => 23100],
            ['species' => 'dog', 'size' => 'large', 'price_cents' => 27300],
            ['species' => 'cat', 'size' => 'small', 'price_cents' => 15750],
        ],
        'food' => [
            'description' => 'Golden Fórmula Adultos',
            'price_cents' => 840,
            'compatible' => [
                ['species' => 'dog', 'size' => 'small'],
                ['species' => 'dog', 'size' => 'medium'],
                ['species' => 'cat', 'size' => 'small'],
            ],
        ],
        'photos' => [],
        'accepted_pets' => ['1 Cão', '1 Gato'],
        'description' => "Lorem ipsum dolor sit amet consectetur. Sed sit accumsan auctor et pretium nunc facilisi. Mauris amet fusce ornare odio est hendrerit lacinia. Semper turpis senectus pretium sed lorem molestie elementum massa. Rhoncus eget nisl proin suspendisse hendrerit pretium.\n\nLorem ipsum dolor sit amet consectetur. Sed sit accumsan auctor et pretium nunc facilisi. Mauris amet fusce ornare odio est hendrerit lacinia. Semper turpis senectus pretium sed lorem molestie elementum massa.",
        'amenities' => [
            ['icon' => 'food', 'label' => 'Alimentação'],
            ['icon' => 'camera', 'label' => 'Monitoramento 24h'],
        ],
        'calendar' => [
            'month' => '2026-01',
            'check_in' => '2026-02-19',
            'check_out' => '2026-02-26',
            'min_date' => '2026-01-01',
        ],
        'rating_breakdown' => [
            'cleanliness' => 4.8,
            'care' => 4.8,
            'communication' => 4.8,
            'location' => 4.8,
            'check_in' => 4.8,
            'value' => 4.8,
        ],
        'reviews' => [
            [
                'author' => 'Lúcia',
                'date' => '2026-10-28',
                'body' => 'A Lessie voltou para casa feliz e tranquila! A Carol mandou fotos e novidades todos os dias, e dava para ver o carinho com que cuidou dela. Recomendo de olhos fechados!',
            ],
            [
                'author' => 'Marcos',
                'date' => '2026-09-14',
                'body' => 'O Thor foi muito bem cuidado. Recebi vídeos dos passeios e ele voltou sem estresse nenhum.',
            ],
            [
                'author' => 'Ana',
                'date' => '2026-07-02',
                'body' => 'Primeira vez que deixei a Mia, minha gata, com alguém e foi ótimo. Ambiente calmo e seguro.',
            ],
            [
                'author' => 'Rafael',
                'date' => '2026-05-19',
                'body' => 'Atenciosa, pontual nas atualizações e muito cuidadosa com a ração e os remédios do Bob.',
            ],
        ],
        'host' => [
            'name' => 'Carol',
            'rating' => 4.91,
            'reviews_count' => 22,
            'is_superhost' => true,
            'months_hosting' => 9,
            'response_rate' => '100%',
            'response_time' => '1 hora',
        ],
    ],
])->name('listings.preview');

Route::get('/dashboard', DashboardController::class)->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/wallet', WalletController::class)->name('wallet');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');

    Route::resource('pets', PetController::class)->only(['index', 'create', 'store', 'edit', 'update']);
    Route::post('/pets/{pet}/archive', [PetController::class, 'archive'])->name('pets.archive');

    // Booking pages change with every action: the back button must ask the server again
    // instead of showing a stored copy that still offers an action already taken.
    $noStore = 'cache.headers:no_store;private';

    Route::get('/bookings', [BookingController::class, 'index'])->middleware($noStore)->name('bookings.index');
    Route::get('/bookings/received', [BookingController::class, 'received'])->middleware($noStore)->name('bookings.received');
    Route::get('/bookings/{booking}', [BookingController::class, 'show'])->whereNumber('booking')->middleware($noStore)->name('bookings.show');

    Route::controller(BookingPaymentController::class)->prefix('/bookings/{booking}')->name('bookings.')->middleware($noStore)->group(function () {
        Route::get('/pay', 'confirm')->name('pay.confirm');
        Route::post('/pay', 'pay')->name('pay');
        Route::get('/confirmed', 'confirmed')->name('confirmed');
    });

    Route::post('/bookings/{booking}/messages', [MessageController::class, 'store'])->middleware('throttle:30,1')->name('bookings.messages.store');

    Route::get('/bookings/{booking}/review', [ReviewController::class, 'edit'])->name('bookings.review.edit');
    Route::put('/bookings/{booking}/review', [ReviewController::class, 'update'])->name('bookings.review.update');

    Route::post('/bookings/{booking}/return', ConfirmReturnController::class)->middleware($noStore)->name('bookings.return');

    Route::controller(BookingResponseController::class)->prefix('/bookings/{booking}')->name('bookings.')->middleware($noStore)->group(function () {
        Route::post('/accept', 'accept')->name('accept');
        Route::post('/decline', 'decline')->name('decline');
    });

    Route::controller(BookingCancellationController::class)->prefix('/bookings/{booking}')->name('bookings.')->middleware($noStore)->group(function () {
        Route::post('/withdraw', 'withdraw')->name('withdraw');
        Route::get('/cancel', 'confirmCancel')->name('cancel.confirm');
        Route::post('/cancel', 'cancel')->name('cancel');
        Route::get('/interrupt', 'confirmInterrupt')->name('interrupt.confirm');
        Route::post('/interrupt', 'interrupt')->name('interrupt');
        Route::post('/interruption', 'requestInterruption')->name('interruption.request');
        Route::get('/interruption/accept', 'confirmAccept')->name('interruption.confirm');
        Route::post('/interruption/accept', 'accept')->name('interruption.accept');
        Route::post('/interruption/refuse', 'refuse')->name('interruption.refuse');
    });

    Route::controller(BookingRequestController::class)->prefix('/listings/{listing}/book')->name('bookings.request.')->whereNumber('listing')->group(function () {
        Route::get('/', 'create')->name('create');
        Route::post('/review', 'review')->name('review');
        Route::post('/', 'store')->name('store');
    });

    Route::resource('listings', ListingController::class)->only(['index', 'create', 'store', 'edit', 'update']);
    Route::resource('listings.photos', ListingPhotoController::class)->only(['store', 'destroy'])->scoped();
    Route::put('/listings/{listing}/photos/order', ReorderListingPhotosController::class)->name('listings.photos.reorder');
    Route::put('/listings/{listing}/rates', UpdateListingRatesController::class)->name('listings.rates.update');
    Route::put('/listings/{listing}/food', UpdateListingFoodController::class)->name('listings.food.update');
    Route::resource('listings.unavailable-periods', UnavailablePeriodController::class)->only(['store', 'destroy'])->scoped();
    Route::post('/listings/{listing}/publish', PublishListingController::class)->name('listings.publish');
    Route::post('/listings/{listing}/pause', PauseListingController::class)->name('listings.pause');
    Route::post('/listings/{listing}/archive', ArchiveListingController::class)->name('listings.archive');
});

Route::get('/search', SearchController::class)->name('listings.search');
Route::get('/listings/{listing}', [ListingController::class, 'show'])->whereNumber('listing')->name('listings.show');

Route::view('/terms', 'legal.terms')->name('legal.terms');
Route::view('/privacy', 'legal.privacy')->name('legal.privacy');

Route::get('/users/{user}', PublicProfileController::class)
    ->whereNumber('user')
    ->name('users.show');

require __DIR__.'/auth.php';
