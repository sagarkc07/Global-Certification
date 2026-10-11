<?php

use App\Http\Controllers\AdminAppController;
use App\Http\Controllers\Auth\SecurityQuestionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Site\ContactMessageController;
use App\Http\Controllers\Site\EnquiryController;
use App\Http\Controllers\Site\IsoRequestController;
use App\Http\Controllers\Site\OrderController;
use App\Http\Controllers\Site\PageController;
use App\Http\Controllers\Site\ProductController;
use App\Http\Controllers\Site\SeoController;
use App\Http\Controllers\Site\ThankYouController;
use Illuminate\Support\Facades\Route;

// Public website (page views are counted for the admin "Website visits" report)
Route::middleware('track-visits')->group(function () {
    Route::controller(PageController::class)->group(function () {
        Route::get('/', 'home')->name('home');
        Route::get('iso-certification', 'iso')->name('iso.index');
        Route::get('iso-certification/{standard}', 'isoStandard')->name('iso.show');
        Route::get('clients', 'clients')->name('clients.index');
        Route::get('team', 'team')->name('team.index');
        Route::get('contact', 'contact')->name('contact');
    });

    Route::get('products', [ProductController::class, 'index'])->name('products.index');
    Route::get('products/{product}', [ProductController::class, 'show'])->name('products.show');
    Route::get('request-certification', [IsoRequestController::class, 'create'])->name('iso-requests.create');
    Route::get('products/{product}/order', [OrderController::class, 'create'])->name('orders.create');
});

Route::get('thank-you', ThankYouController::class)->name('thank-you');
Route::get('sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('robots.txt', [SeoController::class, 'robots'])->name('robots');
Route::get('admin-app.webmanifest', [AdminAppController::class, 'manifest'])->name('admin-app.manifest');

Route::middleware('throttle:public-forms')->group(function () {
    Route::post('request-certification', [IsoRequestController::class, 'store'])->name('iso-requests.store');
    Route::post('products/{product}/order', [OrderController::class, 'store'])->name('orders.store');
    Route::post('enquiries', [EnquiryController::class, 'store'])->name('enquiries.store');
    Route::post('contact', [ContactMessageController::class, 'store'])->name('contact.store');
});

// Forgot password, answered with the account's security question instead of an emailed link
Route::middleware('guest')->controller(SecurityQuestionController::class)->group(function () {
    Route::get('forgot-password/security-question', 'show')->name('password.question');
    Route::middleware('throttle:10,1')->group(function () {
        Route::post('forgot-password/security-question', 'find')->name('password.question.find');
        Route::post('forgot-password/security-question/reset', 'reset')->name('password.question.reset');
    });
});

// Signed-in area
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
});

// Customer-only pages go inside this group.
Route::middleware(['auth', 'verified', 'role:customer'])->group(function () {
    //
});

require __DIR__.'/settings.php';
