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
use App\Http\Controllers\ListingEditorController;
use App\Http\Controllers\ListingPhotoController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PauseListingController;
use App\Http\Controllers\PetController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicProfileController;
use App\Http\Controllers\PublishListingController;
use App\Http\Controllers\ReorderListingPhotosController;
use App\Http\Controllers\ReportProblemController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\UnavailablePeriodController;
use App\Http\Controllers\WalletController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::get('/dashboard', DashboardController::class)->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/wallet', WalletController::class)->name('wallet');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');

    Route::resource('pets', PetController::class)->only(['index', 'create', 'store', 'edit', 'update', 'destroy']);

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
    Route::controller(ListingEditorController::class)->prefix('/listings/{listing}')->name('listings.')->group(function () {
        Route::get('/sections/{section}', 'section')->name('section');
        Route::put('/address', 'address')->name('address.update');
        Route::put('/capacity', 'capacity')->name('capacity.update');
        Route::post('/pet-types', 'addPetType')->name('pet-types.store');
        Route::delete('/pet-types/{rate}', 'removePetType')->scopeBindings()->name('pet-types.destroy');
        Route::put('/pricing', 'pricing')->name('pricing.update');
    });
    Route::resource('listings.unavailable-periods', UnavailablePeriodController::class)->only(['store', 'destroy'])->scoped();
    Route::post('/listings/{listing}/publish', PublishListingController::class)->name('listings.publish');
    Route::post('/listings/{listing}/pause', PauseListingController::class)->name('listings.pause');
    Route::post('/listings/{listing}/archive', ArchiveListingController::class)->name('listings.archive');
});

Route::get('/search', SearchController::class)->name('listings.search');
Route::get('/listings/{listing}', [ListingController::class, 'show'])->whereNumber('listing')->name('listings.show');

Route::view('/terms', 'legal.terms')->name('legal.terms');
Route::view('/privacy', 'legal.privacy')->name('legal.privacy');

// The institutional pages of the footer.
Route::name('pages.')->group(function () {
    Route::view('/help', 'pages.help')->name('help');
    Route::view('/cancellation-policy', 'pages.cancellation')->name('cancellation');
    Route::view('/host-resources', 'pages.host-resources')->name('host-resources');
    Route::view('/founders', 'pages.founders')->name('founders');
    Route::view('/company', 'pages.company')->name('company');
    Route::get('/report-a-problem', [ReportProblemController::class, 'create'])->name('report');
    Route::post('/report-a-problem', [ReportProblemController::class, 'store'])->middleware('throttle:5,1')->name('report.store');
});

Route::get('/users/{user}', PublicProfileController::class)
    ->whereNumber('user')
    ->name('users.show');

require __DIR__.'/auth.php';
