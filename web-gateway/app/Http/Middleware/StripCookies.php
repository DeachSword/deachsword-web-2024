<?php

namespace App\Http\Middleware;

use Closure;

class StripCookies
{
    public function handle($request, Closure $next)
    {
        $result = $next($request);

        if ($request->attributes->get('strip_cookies')) {
            // strip all cookies from response
            $result->headers->remove('set-cookie');
        }

        return $result;
    }
}
