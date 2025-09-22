<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class RequireScopes
{
    const NO_TOKEN_REQUIRED = [];

    public function oauth_token()
    {
        return request()->bearerToken();
    }

    // TODO: this should be definable per-controller or action.
    public static function noTokenRequired($request)
    {
        $path = "{$request->decodedPath()}/";

        return $request->isMethod('GET') && Str::startsWith($path, static::NO_TOKEN_REQUIRED);
    }

    public function handle($request, Closure $next, ...$scopes)
    {
        if (!request()->is('api/*') || static::noTokenRequired($request)) {
            return $next($request);
        }

        $this->validateScopes(request()->bearerToken(), $scopes);

        return $next($request);
    }

    protected function validateScopes($token, $scopes)
    {
        if ($token === null) {
            throw new AuthenticationException();
        }
        $checkTokenIsValid = -1;
        if (auth()->check()) {
            $account = auth()->user();
            $checkTokenIsValid = $account->checkTokenIsValid($token);
        }
        if ($checkTokenIsValid !== 1) {
            throw new AuthenticationException("Authentication Failed.");
        }
    }

    /**
     * Returns if the request contains this middleware with scope parameter checks.
     *
     * @param Request $request
     *
     * @return bool
     */
    private function requestHasScopedMiddleware(Request $request): bool
    {
        $value = $request->attributes->get('requestHasScopedMiddleware');
        if ($value === null) {
            $value = $this->containsScoped($request);
            $request->attributes->set('requestHasScopedMiddleware', $value);
        }

        return $value;
    }

    private function containsScoped(Request $request)
    {
        foreach ($request->route()->gatherMiddleware() as $middleware) {
            if (is_string($middleware) && Str::startsWith($middleware, 'require-scopes:')) {
                return true;
            }
        }

        return false;
    }
}
