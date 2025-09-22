<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Route;

class RedirectController extends Controller
{
    public function __invoke()
    {
        // encode args like wiki_url helper.
        $args = array_map(function ($arg) {
            // FIXME: remove `rawurlencode` workaround when fixed upstream.
            // Reference: https://github.com/laravel/framework/issues/26715
            return str_replace('%2F', '/', rawurlencode($arg));
        }, func_get_args());

        $status = request()->isMethodCacheable() ? 302 : 307;

        return ujs_redirect(route(explode('redirect:', rtrim(Route::currentRouteName(), ':'), 2)[1], $args), $status);
    }
}
