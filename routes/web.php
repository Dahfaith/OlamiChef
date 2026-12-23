<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\CatalogController;
use App\Http\Controllers\Admin\ContentEditorController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\PublicController;
use Illuminate\Support\Facades\Route;

// Public Website Routes
Route::get('/', [PublicController::class, 'home'])->name('home');
Route::get('/about', [PublicController::class, 'about'])->name('about');
Route::get('/experiences', [PublicController::class, 'experiences'])->name('experiences');
Route::get('/experiences/{slug}', [PublicController::class, 'experienceShow'])->name('experiences.show');
Route::get('/sample-menus', [PublicController::class, 'menus'])->name('menus.index');
Route::get('/privacy', [PublicController::class, 'privacy'])->name('privacy');
Route::get('/chefs', [PublicController::class, 'chefs'])->name('chefs.index');
Route::get('/chefs/{slug}', [PublicController::class, 'chefShow'])->name('chefs.show');
Route::get('/gallery', [PublicController::class, 'gallery'])->name('gallery');
Route::get('/contact', [PublicController::class, 'contact'])->name('contact');
Route::post('/contact', [PublicController::class, 'submitContact'])
    ->middleware('throttle:10,15')
    ->name('contact.submit');
Route::get('/track', [PublicController::class, 'trackBooking'])->name('track');
Route::post('/track', [PublicController::class, 'trackBooking'])
    ->middleware('throttle:20,15')
    ->name('track.lookup');

// Booking enquiry, step by step (Option A: owner approval). Send and step
// limits live in BookingController: only successful sends count towards the
// 10 per 15 minutes, and a guest who hits a limit keeps their answers.
Route::get('/book', [BookingController::class, 'create'])->name('book');
Route::post('/book/step', [BookingController::class, 'saveStep'])
    ->name('book.step');
Route::post('/book/reset', [BookingController::class, 'reset'])->name('book.reset');
Route::get('/book/received', [BookingController::class, 'received'])->name('book.received');
Route::post('/book', [BookingController::class, 'store'])
    ->name('book.store');

// SEO
Route::get('/sitemap.xml', [PublicController::class, 'sitemap'])->name('sitemap');

// Design system reference. Local development only: checked on every request,
// so it stays a 404 in production even when routes are cached at build time.
Route::get('/styleguide', function () {
    abort_unless(app()->environment('local'), 404);

    return view('styleguide');
})->name('styleguide');

// Admin Auth Routes
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:10,15')
        ->name('login.submit');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Everything else: a signed-in, active admin only. auth.session signs a
    // session out when its password changes elsewhere.
    Route::middleware(['auth', 'auth.session', 'admin'])->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        Route::get('/bookings', [DashboardController::class, 'bookings'])->name('bookings.index');
        // Search and export are POST so the search text never appears in a URL.
        Route::post('/bookings/search', [DashboardController::class, 'searchBookings'])->name('bookings.search');
        Route::post('/bookings/export', [DashboardController::class, 'exportBookings'])->name('bookings.export');
        Route::get('/bookings/{booking}', [DashboardController::class, 'showBooking'])->name('bookings.show');
        Route::patch('/bookings/{booking}', [DashboardController::class, 'updateBooking'])->name('bookings.update');
        Route::post('/bookings/{booking}/anonymise', [DashboardController::class, 'anonymiseBooking'])->name('bookings.anonymise');
        Route::delete('/bookings/{booking}', [DashboardController::class, 'destroyBooking'])->name('bookings.destroy');

        Route::get('/enquiries', [CatalogController::class, 'enquiries'])->name('enquiries.index');
        Route::patch('/enquiries/{enquiry}/toggle', [CatalogController::class, 'toggleEnquiry'])->name('enquiries.toggle');
        Route::delete('/enquiries/{enquiry}', [CatalogController::class, 'destroyEnquiry'])->name('enquiries.destroy');

        // Dishes, sample menus and FAQs share one Draft / Approved editor.
        foreach (['dishes', 'menus', 'faqs'] as $type) {
            Route::prefix($type)->name("{$type}.")->group(function () use ($type) {
                Route::get('/', [ContentEditorController::class, 'index'])->defaults('type', $type)->name('index');
                Route::get('/new', [ContentEditorController::class, 'create'])->defaults('type', $type)->name('create');
                Route::post('/', [ContentEditorController::class, 'store'])->defaults('type', $type)->name('store');
                Route::get('/{id}/edit', [ContentEditorController::class, 'edit'])->defaults('type', $type)->whereNumber('id')->name('edit');
                Route::patch('/{id}', [ContentEditorController::class, 'update'])->defaults('type', $type)->whereNumber('id')->name('update');
                Route::delete('/{id}', [ContentEditorController::class, 'destroy'])->defaults('type', $type)->whereNumber('id')->name('destroy');
            });
        }

        Route::get('/chefs', [CatalogController::class, 'chefs'])->name('chefs.index');
        Route::get('/chefs/new', [CatalogController::class, 'createChef'])->name('chefs.create');
        Route::post('/chefs', [CatalogController::class, 'storeChef'])->name('chefs.store');
        Route::get('/chefs/{chef}/edit', [CatalogController::class, 'editChef'])->name('chefs.edit');
        Route::patch('/chefs/{chef}', [CatalogController::class, 'updateChef'])->name('chefs.update');
        Route::delete('/chefs/{chef}', [CatalogController::class, 'destroyChef'])->name('chefs.destroy');

        Route::get('/experiences', [CatalogController::class, 'services'])->name('services.index');
        Route::patch('/experiences/{service}', [CatalogController::class, 'updateService'])->name('services.update');

        Route::get('/gallery', [CatalogController::class, 'gallery'])->name('gallery.index');
        Route::post('/gallery', [CatalogController::class, 'storeGallery'])->name('gallery.store');
        Route::patch('/gallery/{item}', [CatalogController::class, 'updateGallery'])->name('gallery.update');
        Route::delete('/gallery/{item}', [CatalogController::class, 'destroyGallery'])->name('gallery.destroy');

        Route::get('/content', [CatalogController::class, 'content'])->name('content.index');
        Route::post('/content/homepage-copy', [CatalogController::class, 'saveHomepageCopy'])->name('content.homepage-copy');
        Route::post('/content/contact', [CatalogController::class, 'saveContact'])->name('content.contact');
        Route::post('/content/testimonials', [CatalogController::class, 'storeTestimonial'])->name('content.testimonials.store');
        Route::patch('/content/testimonials/{testimonial}/toggle', [CatalogController::class, 'toggleTestimonial'])->name('content.testimonials.toggle');
        Route::delete('/content/testimonials/{testimonial}', [CatalogController::class, 'destroyTestimonial'])->name('content.testimonials.destroy');

        Route::get('/settings', [CatalogController::class, 'settings'])->name('settings.index');
        Route::post('/settings/notifications', [CatalogController::class, 'saveNotifications'])->name('settings.notifications');
        Route::post('/settings/booking', [CatalogController::class, 'saveBookingSettings'])->name('settings.booking');
        Route::post('/settings/admins', [CatalogController::class, 'storeAdmin'])->name('settings.admins.store');
        Route::post('/settings/password', [CatalogController::class, 'updatePassword'])->name('settings.password');
        Route::patch('/settings/admins/{admin}/toggle', [CatalogController::class, 'toggleAdmin'])->name('settings.admins.toggle');
    });
});
