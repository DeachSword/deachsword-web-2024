<?php

namespace App\Http\Middleware;

use App;
use App\Libraries\AcceptHttpLanguage\Parser;
use Auth;
use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;

class SetLocale
{
    /**
     * Handle an incoming request.
     *
     * @param \Illuminate\Http\Request $request
     * @param \Closure                 $next
     *
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        $FIXED_LOCATION_NAME = [
            'tw' => 'zh-tw',
            'en' => 'en',
            'jp' => 'ja-jp'
        ];
        if ($request->routeIs('db.d4dj.web.*')) {
            $locale = $request->region;
            if (array_key_exists($locale, $FIXED_LOCATION_NAME)){
                App::setLocale($FIXED_LOCATION_NAME[$locale]);
            }
        }

        return $next($request);
    }
}