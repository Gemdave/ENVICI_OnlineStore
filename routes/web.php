<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\VerificationController;
use App\Http\Controllers\Customer;
use App\Http\Controllers\Employee;
use App\Http\Controllers\FileController;
use App\Http\Controllers\Staff;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\ExpireQuotes;
use Illuminate\Support\Facades\Route;

// Send visitors to the right place.
Route::get('/', fn () => auth()->check() ? redirect()->route('home') : redirect()->route('login'));

// Pages for logged-out visitors: login, registration, password reset.
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
    Route::get('/forgot-password', [PasswordResetController::class, 'showRequest'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendLink'])->middleware('throttle:6,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->name('password.update');
});

// Logout and email verification.
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
Route::get('/email/verify', [VerificationController::class, 'notice'])->middleware('auth')->name('verification.notice');
Route::get('/email/verify/{id}/{hash}', [VerificationController::class, 'verify'])->middleware(['auth', 'signed'])->name('verification.verify');
Route::post('/email/verification-notification', [VerificationController::class, 'resend'])->middleware(['auth', 'throttle:6,1'])->name('verification.send');

// Everything below needs a verified login; quotes past their date are expired on each request.
Route::middleware(['auth', 'verified', ExpireQuotes::class])->group(function () {

    // Redirect each role to its landing page.
    Route::get('/home', fn () => redirect()->route(match (auth()->user()->role) {
        'admin' => 'admin.dashboard',
        'employee' => 'employee.requests',
        default => 'customer.catalogue',
    }))->name('home');

    // Account settings and protected file downloads (all roles).
    Route::middleware(EnsureRole::class.':customer,employee,admin')->group(function () {
        Route::get('/account', [AccountController::class, 'edit'])->name('account.edit');
        Route::put('/account', [AccountController::class, 'update'])->name('account.update');
        Route::get('/files/design/{designFile}', [FileController::class, 'design'])->name('files.design');
        Route::get('/files/proof/{proof}', [FileController::class, 'proof'])->name('files.proof');
    });

    // Customer area.
    Route::middleware(EnsureRole::class.':customer')->prefix('customer')->name('customer.')->group(function () {
        Route::get('/catalogue', [Customer\CatalogueController::class, 'index'])->name('catalogue');
        Route::get('/catalogue/{item}', [Customer\CatalogueController::class, 'show'])->name('items.show');

        Route::get('/cart', [Customer\CartController::class, 'index'])->name('cart');
        Route::post('/cart', [Customer\CartController::class, 'add'])->name('cart.add');
        Route::post('/cart/submit', [Customer\CartController::class, 'submit'])->name('cart.submit');
        Route::post('/cart/cancel-revision', [Customer\CartController::class, 'cancelRevision'])->name('cart.cancelRevision');
        Route::put('/cart/{cartItem}', [Customer\CartController::class, 'update'])->name('cart.update');
        Route::delete('/cart/{cartItem}', [Customer\CartController::class, 'remove'])->name('cart.remove');
        Route::post('/cart/{cartItem}/swap', [Customer\CartController::class, 'swap'])->name('cart.swap');

        Route::get('/quotes', [Customer\QuoteController::class, 'index'])->name('quotes');
        Route::get('/quotes/{quoteRequest}', [Customer\QuoteController::class, 'show'])->name('quotes.show');
        Route::post('/quotes/{quoteRequest}/resolve', [Customer\QuoteController::class, 'resolve'])->name('quotes.resolve');
        Route::post('/quotes/{quoteRequest}/cancel', [Customer\QuoteController::class, 'cancel'])->name('quotes.cancel');
        Route::post('/quote/{quote}/accept', [Customer\QuoteController::class, 'accept'])->name('quotes.accept');
        Route::post('/quote/{quote}/decline', [Customer\QuoteController::class, 'decline'])->name('quotes.decline');
        Route::post('/quote/{quote}/revise', [Customer\QuoteController::class, 'revise'])->name('quotes.revise');

        Route::get('/orders', [Customer\OrderController::class, 'index'])->name('orders');
        Route::get('/orders/{order}', [Customer\OrderController::class, 'show'])->name('orders.show');
        Route::post('/orders/{order}/proof', [Customer\OrderController::class, 'proof'])->name('orders.proof');
    });

    // Employee quoting area.
    Route::middleware(EnsureRole::class.':employee')->prefix('employee')->name('employee.')->group(function () {
        Route::get('/requests', [Employee\RequestController::class, 'index'])->name('requests');
        Route::get('/requests/{quoteRequest}', [Employee\RequestController::class, 'show'])->name('requests.show');
        Route::post('/requests/{quoteRequest}/start', [Employee\RequestController::class, 'start'])->name('requests.start');
        Route::post('/requests/{quoteRequest}/release', [Employee\RequestController::class, 'release'])->name('requests.release');
        Route::post('/requests/{quoteRequest}/quote', [Employee\RequestController::class, 'quote'])->name('requests.quote');
        Route::post('/requests/{quoteRequest}/unavailable', [Employee\RequestController::class, 'unavailable'])->name('requests.unavailable');
        Route::get('/quotes', [Employee\QuoteController::class, 'index'])->name('quotes');
        Route::get('/quotes/{quote}', [Employee\QuoteController::class, 'show'])->name('quotes.show');
        Route::get('/pricelist', [Employee\PriceListController::class, 'index'])->name('pricelist');
    });

    // Payment checking and supplier ordering (employees and admins).
    Route::middleware(EnsureRole::class.':employee,admin')->prefix('staff')->name('staff.')->group(function () {
        Route::get('/payments', [Staff\PaymentController::class, 'index'])->name('payments');
        Route::post('/proofs/{proof}/confirm', [Staff\PaymentController::class, 'confirm'])->name('proofs.confirm');
        Route::post('/proofs/{proof}/reject', [Staff\PaymentController::class, 'reject'])->name('proofs.reject');
        Route::get('/ready', [Staff\OrderController::class, 'ready'])->name('ready');
        Route::post('/orders/{order}/placed', [Staff\OrderController::class, 'placed'])->name('orders.placed');
    });

    // Admin area.
    Route::middleware(EnsureRole::class.':admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');

        Route::get('/flags', [Admin\FlagController::class, 'index'])->name('flags');
        Route::post('/flags/commission/{flag}/review', [Admin\FlagController::class, 'review'])->name('flags.review');
        Route::post('/flags/mismatch/{flag}/resolve', [Admin\FlagController::class, 'resolve'])->name('flags.resolve');

        Route::get('/items', [Admin\ItemController::class, 'index'])->name('items');
        Route::get('/items/create', [Admin\ItemController::class, 'create'])->name('items.create');
        Route::post('/items', [Admin\ItemController::class, 'store'])->name('items.store');
        Route::get('/items/{item}/edit', [Admin\ItemController::class, 'edit'])->name('items.edit');
        Route::put('/items/{item}', [Admin\ItemController::class, 'update'])->name('items.update');

        Route::get('/staff', [Admin\StaffController::class, 'index'])->name('staff');
        Route::get('/staff/create', [Admin\StaffController::class, 'create'])->name('staff.create');
        Route::post('/staff', [Admin\StaffController::class, 'store'])->name('staff.store');
        Route::get('/staff/{staff}/edit', [Admin\StaffController::class, 'edit'])->name('staff.edit');
        Route::put('/staff/{staff}', [Admin\StaffController::class, 'update'])->name('staff.update');

        Route::get('/customers', [Admin\CustomerController::class, 'index'])->name('customers');
        Route::get('/customers/{customer}/edit', [Admin\CustomerController::class, 'edit'])->name('customers.edit');
        Route::put('/customers/{customer}', [Admin\CustomerController::class, 'update'])->name('customers.update');

        Route::get('/requests', [Admin\RequestController::class, 'index'])->name('requests');
        Route::get('/requests/{quoteRequest}', [Admin\RequestController::class, 'show'])->name('requests.show');
        Route::post('/requests/{quoteRequest}/release', [Admin\RequestController::class, 'release'])->name('requests.release');

        Route::get('/settings', [Admin\SettingsController::class, 'edit'])->name('settings');
        Route::put('/settings', [Admin\SettingsController::class, 'update'])->name('settings.update');

        Route::get('/audit', [Admin\AuditController::class, 'index'])->name('audit');
    });
});
