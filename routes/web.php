<?php

use App\Http\Controllers\RobotsController;
use App\Http\Middleware\SetLocale;
use App\Support\Lang;
use Illuminate\Support\Facades\Route;

Route::get('/robots.txt', RobotsController::class);
Route::get('/sitemap.xml', [RobotsController::class, 'sitemap']);
Route::get('/llms.txt', [RobotsController::class, 'llms']);

// Всеки език получава същите страници: основният без префикс, другите с /en, /de...
foreach (Lang::codes() as $code) {
    Route::prefix($code === Lang::default() ? '' : $code)
        ->middleware(SetLocale::class.':'.$code)
        ->name($code.'.')
        ->group(base_path('routes/site.php'));
}
