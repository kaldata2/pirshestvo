<?php

use App\Http\Controllers\RobotsController;
use App\Http\Middleware\SetLocale;
use App\Support\Lang;
use Illuminate\Support\Facades\Route;

Route::get('/robots.txt', RobotsController::class);
Route::get('/sitemap.xml', [RobotsController::class, 'sitemap']);
Route::get('/llms.txt', [RobotsController::class, 'llms']);
// Свеж CSRF код за страница от кеша (тя е без бисквитки); отваря сесията при първото действие.
Route::get('/csrf-token', fn () => response()->json(['token' => csrf_token()])->header('Cache-Control', 'no-store'))->middleware('throttle:60,1,csrf-token');

// Всеки език получава същите страници: основният без префикс, другите с /en, /de...
foreach (Lang::codes() as $code) {
    Route::prefix($code === Lang::default() ? '' : $code)
        ->middleware(SetLocale::class.':'.$code)
        ->name($code.'.')
        ->group(base_path('routes/site.php'));
}
