<?php

use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\NewsletterController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ShopController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/menu', [ShopController::class, 'index'])->name('menu');
Route::get('/menu/{category:slug}', [ShopController::class, 'category'])->name('category');
Route::get('/p/{product:slug}', [ShopController::class, 'product'])->name('product');
Route::get('/review/{number}', [\App\Http\Controllers\ExtraController::class, 'reviewOrder'])->middleware('signed')->name('review.order');
Route::post('/review/{number}', [\App\Http\Controllers\ExtraController::class, 'reviewOrderStore'])->middleware(['signed', 'throttle:10,1,review-order-store'])->name('review.order.store');
Route::get('/menus', [\App\Http\Controllers\PackageController::class, 'index'])->name('packages');
Route::get('/menus/{package:slug}', [\App\Http\Controllers\PackageController::class, 'show'])->name('package');
Route::get('/delivery', [\App\Http\Controllers\DeliveryController::class, 'show'])->name('delivery');
Route::post('/delivery/check', [\App\Http\Controllers\DeliveryController::class, 'check'])->middleware('throttle:20,1,delivery-check')->name('delivery.check');

Route::get('/cart', [CartController::class, 'show'])->name('cart');
Route::post('/cart/add', [CartController::class, 'add'])->middleware('throttle:60,1,cart-add')->name('cart.add');
Route::post('/cart/set', [CartController::class, 'addSet'])->middleware('throttle:60,1,cart-set')->name('cart.set');
Route::post('/cart/update', [CartController::class, 'update'])->middleware('throttle:60,1,cart-update')->name('cart.update');
Route::post('/cart/coupon', [CartController::class, 'coupon'])->middleware('throttle:20,1,cart-coupon')->name('cart.coupon');

Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout');
Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('throttle:10,1,checkout-store')->name('checkout.store');
Route::get('/order/{number}', [CheckoutController::class, 'done'])->name('order.done');
Route::post('/order/{number}/pay', [CheckoutController::class, 'pay'])->middleware('throttle:6,1,order-pay')->name('order.pay');

Route::get('/events', [EventController::class, 'show'])->name('events');
Route::post('/events', [EventController::class, 'store'])->middleware('throttle:10,1,events-store')->name('events.store');
Route::get('/office', [PageController::class, 'office'])->name('office');
Route::get('/contacts', [PageController::class, 'contacts'])->name('contacts');
Route::post('/contacts', [PageController::class, 'contactStore'])->middleware('throttle:5,1,contacts-store')->name('contacts.store');
Route::get('/page/{page:slug}', [PageController::class, 'page'])->name('page');
Route::get('/reviews', [\App\Http\Controllers\ExtraController::class, 'reviews'])->name('reviews');
Route::post('/reviews', [\App\Http\Controllers\ExtraController::class, 'reviewStore'])->middleware('throttle:5,1,reviews-store')->name('reviews.store');
Route::get('/gallery', [\App\Http\Controllers\ExtraController::class, 'gallery'])->name('gallery');
Route::get('/gallery/{album:slug}', [\App\Http\Controllers\ExtraController::class, 'album'])->name('album');
Route::get('/gift-voucher', [\App\Http\Controllers\ExtraController::class, 'voucher'])->name('voucher');
Route::post('/gift-voucher', [\App\Http\Controllers\ExtraController::class, 'voucherStore'])->middleware('throttle:10,1,voucher-store')->name('voucher.store');
Route::get('/gift-voucher/{token}', [\App\Http\Controllers\ExtraController::class, 'voucherDone'])->name('voucher.done');

Route::post('/newsletter', [NewsletterController::class, 'store'])->middleware('throttle:10,1,newsletter')->name('newsletter');
Route::get('/newsletter/confirm/{token}', [NewsletterController::class, 'confirm'])->name('newsletter.confirm');
Route::get('/newsletter/unsubscribe/{token}', [NewsletterController::class, 'unsubscribe'])->name('newsletter.unsubscribe');
// Отписване с едно натискане от пощата (List-Unsubscribe-Post): идва без сесия и без CSRF.
Route::post('/newsletter/unsubscribe/{token}', [NewsletterController::class, 'unsubscribe'])->middleware('throttle:30,1,newsletter-unsubscribe');

// Профил на клиента
Route::middleware('guest')->group(function () {
    Route::get('/login', [\App\Http\Controllers\AuthController::class, 'loginForm'])->name('login');
    Route::post('/login', [\App\Http\Controllers\AuthController::class, 'login'])->middleware('throttle:10,1,login-store')->name('login.store');
    Route::get('/register', [\App\Http\Controllers\AuthController::class, 'registerForm'])->name('register');
    Route::post('/register', [\App\Http\Controllers\AuthController::class, 'register'])->middleware('throttle:10,1,register-store')->name('register.store');
    Route::get('/forgot-password', [\App\Http\Controllers\AuthController::class, 'forgotForm'])->name('password.forgot');
    Route::post('/forgot-password', [\App\Http\Controllers\AuthController::class, 'forgot'])->middleware('throttle:5,1,password-email')->name('password.email');
    Route::get('/reset-password/{token}', [\App\Http\Controllers\AuthController::class, 'resetForm'])->name('password.reset');
    Route::post('/reset-password', [\App\Http\Controllers\AuthController::class, 'reset'])->middleware('throttle:5,1,password-update')->name('password.update');
});
Route::middleware('auth')->group(function () {
    Route::post('/logout', [\App\Http\Controllers\AuthController::class, 'logout'])->name('logout');
    Route::get('/account', [\App\Http\Controllers\AccountController::class, 'show'])->name('account');
    Route::post('/account', [\App\Http\Controllers\AccountController::class, 'update'])->name('account.update');
    Route::post('/account/addresses', [\App\Http\Controllers\AccountController::class, 'addressStore'])->name('address.store');
    Route::get('/account/orders/{number}', [\App\Http\Controllers\AccountController::class, 'order'])->name('account.order');
    Route::post('/account/addresses/{address}', [\App\Http\Controllers\AccountController::class, 'addressUpdate'])->whereNumber('address')->name('address.update');
    Route::post('/account/addresses/{address}/default', [\App\Http\Controllers\AccountController::class, 'addressDefault'])->name('address.default');
    Route::post('/account/addresses/{address}/delete', [\App\Http\Controllers\AccountController::class, 'addressDelete'])->name('address.delete');
    Route::post('/account/reorder/{number}', [\App\Http\Controllers\AccountController::class, 'reorder'])->name('reorder');
    Route::post('/account/delete', [\App\Http\Controllers\AccountController::class, 'destroy'])->name('account.delete');
});
