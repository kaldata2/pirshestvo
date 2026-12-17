<?php

namespace App\Http\Controllers;

use App\Models\Package;

/** Готови менюта за N души със замяна на позиции. */
class PackageController extends Controller
{
    public function index()
    {
        return view('theme::packages', ['packages' => Package::withAll()->active()->orderBy('sort_order')->get()]);
    }

    public function show(Package $package)
    {
        abort_unless($package->is_active, 404);
        $package->load(['slots.options.product.images']);

        return view('theme::package', [
            'package' => $package,
            'choices' => $package->normalizeChoices([]),
            'others' => Package::active()->whereKeyNot($package->id)->orderBy('sort_order')->take(3)->get(),
        ]);
    }
}
