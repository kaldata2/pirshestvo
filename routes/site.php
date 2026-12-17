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

Route::get('/cart', [CartController::class, 'show'])->name('cart');
Route::post('/cart/add', [CartController::class, 'add'])->middleware('throttle:60,1')->name('cart.add');
Route::post('/cart/update', [CartController::class, 'update'])->middleware('throttle:60,1')->name('cart.update');
Route::post('/cart/coupon', [CartController::class, 'coupon'])->middleware('throttle:20,1')->name('cart.coupon');

Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout');
Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('throttle:10,1')->name('checkout.store');
Route::get('/order/{number}', [CheckoutController::class, 'done'])->name('order.done');

Route::get('/events', [EventController::class, 'show'])->name('events');
Route::post('/events', [EventController::class, 'store'])->middleware('throttle:10,1')->name('events.store');
Route::get('/office', [PageController::class, 'office'])->name('office');
Route::get('/contacts', [PageController::class, 'contacts'])->name('contacts');

Route::post('/newsletter', [NewsletterController::class, 'store'])->middleware('throttle:10,1')->name('newsletter');
Route::get('/newsletter/unsubscribe/{token}', [NewsletterController::class, 'unsubscribe'])->name('newsletter.unsubscribe');
