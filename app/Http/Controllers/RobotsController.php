<?php

namespace App\Http\Controllers;

class RobotsController extends Controller
{
    public function __invoke()
    {
        $body = setting('site.indexing', false)
            ? "User-agent: *\nDisallow: /admin\nDisallow: /cart\nDisallow: /checkout\n"
            : "User-agent: *\nDisallow: /\n";

        return response($body)->header('Content-Type', 'text/plain');
    }
}
