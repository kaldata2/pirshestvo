<?php

namespace App\Providers;

use App\Support\Cart;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
    }

    public function boot(): void
    {
        \Illuminate\Validation\Rules\Password::defaults(fn () => $this->app->runningUnitTests()
            ? \Illuminate\Validation\Rules\Password::min(8)
            : \Illuminate\Validation\Rules\Password::min(8)->max(200)->uncompromised());
        // Дизайнът на сайта: view('theme::home') търси първо в активния дизайн, после в default.
        // Нов дизайн = копие на resources/views/themes/default и public/themes/default.
        $theme = preg_replace('/[^a-z0-9_-]/', '', (string) setting('site.theme', 'default')) ?: 'default';
        $paths = array_values(array_unique([resource_path("views/themes/$theme"), resource_path('views/themes/default')]));
        View::addNamespace('theme', array_filter($paths, 'is_dir'));
        View::share('theme', is_dir(resource_path("views/themes/$theme")) ? $theme : 'default');

        View::composer('theme::layout', fn ($view) => $view->with('cartCount', Cart::count())
            ->with('footerPages', rescue(fn () => \App\Models\Page::where('is_active', true)->where('in_footer', true)->orderBy('sort_order')->get(), collect(), false)));
    }
}
