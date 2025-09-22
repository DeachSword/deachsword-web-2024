<?php

use App\Jobs\PushDC;
use App\Libraries\LocaleMeta;
use App\Models\LegyAccount;
use App\Models\WebPageCounterV2;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Facades\Route;
use PhpMqtt\Client\Facades\MQTT;

if (isset($_SERVER['HTTP_CF_CONNECTING_IP'])) {
    $_SERVER['REMOTE_ADDR'] = $_SERVER['HTTP_CF_CONNECTING_IP'];
}
if (!function_exists('base_url')) {

    function base_url()
    {
        return config('app.gw_url');
    }

    function user(): ?LegyAccount
    {
        return auth()->user();
    }

    function br2nl($string)
    {
        return preg_replace('/\<br(\s*)?\/?\>/i', "\n", $string);
    }

    function array_diff_recursive($array1, $array2)
    {
        $result = [];
        foreach ($array1 as $key => $value) {
            if (is_array($value)) {
                if (!isset($array2[$key]) || !is_array($array2[$key])) {
                    $result[$key] = $value;
                } else {
                    $new_diff = array_diff_recursive($value, $array2[$key]);
                    if ($new_diff) {
                        $result[$key] = $new_diff;
                    }
                }
            } else {
                if (!array_key_exists($key, $array2) || $array2[$key] !== $value) {
                    $result[$key] = $value;
                }
            }
        }
        return $result;
    }

    function logout()
    {
        $guard = auth()->guard();
        if ($guard instanceof Illuminate\Contracts\Auth\StatefulGuard) {
            $guard->logout();
        }

        cleanup_cookies();

        session()->invalidate();
    }

    function request_country($request = null)
    {
        return $request === null
        ? Request::header('CF_IPCOUNTRY')
        : $request->header('CF_IPCOUNTRY');
    }

    function cleanup_cookies()
    {
        $host = request()->getHost();

        // don't do anything for ip address access
        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return;
        }

        $hostParts = explode('.', $host);

        // don't do anything for single word domain
        if (count($hostParts) === 1) {
            return;
        }

        $domains = [$host, ''];

        // phpcs:ignore
        while (count($hostParts) > 1) {
            array_shift($hostParts);
            $domains[] = implode('.', $hostParts);
        }
        $domains = [];
        // remove duplicates and current session domain
        $sessionDomain = presence(ltrim(config('session.domain'), '.')) ?? '';
        $domains = array_diff(array_unique($domains), [$sessionDomain]);

        foreach (['locale', 'ds-gw_session', 'XSRF-TOKEN'] as $key) {
            foreach ($domains as $domain) {
                cookie()->queueForget($key, null, $domain);
            }
        }
    }

    function ujs_redirect($url, $status = 200)
    {
        if (Request::ajax() && !Request::isMethod('get')) {
            return ext_view('layout.ujs-redirect', compact('url'), 'js', $status);
        } else {
            if (Request::header('Turbolinks-Referrer')) {
                Request::session()->put('_turbolinks_location', $url);
            }

            // because non-3xx redirects make no sense.
            if ($status < 300 || $status > 399) {
                $status = 302;
            }

            return redirect($url, $status);
        }
    }

    function route_redirect($path, $target, string $method = 'get')
    {
        return Route::$method($path, '\App\Http\Controllers\RedirectController')->name("redirect:{$target}");
    }

    function AddGlobalViewCount($subdomain, $path, $APP_NAME = null)
    {
        return; // 暫時不更新
        $APP_NAME = mb_substr($APP_NAME, 0, 100);
        $path = '/' . $path;
        $db = new WebPageCounterV2;
        $query_data = [
            'subdomain' => $subdomain,
            'path' => $path,
        ];
        $query_data_app = [
            'title' => $APP_NAME,
            'subdomain' => $subdomain,
            'path' => $path,
        ];
        $have_record = $db->where($query_data)->exists();
        if (!$have_record) {
            $db->insert($query_data_app);
        }
        $db = WebPageCounterV2::where($query_data)->first();

        $blogKey = 'globalss:vc2';
        $legyKey = '0d' . $db->Id;

        $ddd = session()->get($blogKey . '');
        $ddd = explode('+', $ddd);
        if (!in_array($legyKey, $ddd)) {
            $db->title = $APP_NAME;
            $db->viewcount += 1;
            $db->viewcountreal += 1;
            $db->lastupdate = \Carbon\Carbon::now("Asia/Taipei");
            $db->save();
            $ddd[] = $legyKey;
            $ddd = join('+', $ddd);
            session()->put($blogKey, $ddd);
        }
        return $db->count;
    }

    function secondsToMinutesAndSeconds($seconds)
    {
        if ($seconds < 60) {
            return "{$seconds}秒";
        }
        $minutes = floor($seconds / 60);
        $remainingSeconds = $seconds % 60;

        return "{$minutes}分{$remainingSeconds}秒";
    }

    function issueAdBlock($extcls = "")
    {
        return '<div class="w-100" style="height:auto;">
        <ins class="adsbygoogle ' . $extcls . ' w-100" style="transition: all ease-in-out 750ms;display: inline-flex;justify-content: space-evenly;" data-ad-client="ca-pub-8903262899674676"
            data-ad-slot="8490823520" data-ad-format="fluid" data-full-width-responsive="true" data-turbolinks="false">
                <script>
                    (adsbygoogle = window.adsbygoogle || []).push({});
                </script>
            </ins>
    </div>';
    }

    function changeLocaleInRoute(Illuminate\Routing\Route$route, $newLocale)
    {
        $parameters = $route->parameters();
        $parameters['region'] = $newLocale;
        $name = $route->getName();

        return route($name, $parameters);
    }

    function pushMQTT(string $subType, string $raw_data)
    {
        $mqtt = MQTT::connection();
        $mqtt->publish($subType, $raw_data);
        $mqtt->disconnect();
    }

    function locale_meta(string $locale): LocaleMeta
    {
        return LocaleMeta::find($locale);
    }

    function project_base_path()
    {
        return base_path();
    }

    function presence($string, $valueIfBlank = null)
    {
        return present($string) ? $string : $valueIfBlank;
    }

    function present($string)
    {
        return $string !== null && $string !== '';
    }

// clamps $number to be between $min and $max
    function clamp($number, $min, $max)
    {
        return min($max, max($min, $number));
    }

    function test_run_time($name, callable $callback)
    {
        $t1 = microtime(true);
        $_ = $callback();
        $t2 = microtime(true);
        Log::channel("stderr")->debug("/--" . $name . " - [TIME:  " . ($t2 - $t1));
        return $_;
    }

    /**
     * Like cache_remember_with_fallback but with a mutex that only allows a single process to run the callback.
     */
    function cache_remember_mutexed(string $key, $seconds, $default, callable $callback, ?callable $exceptionHandler = null)
    {
        static $oneMonthInSeconds = 30 * 24 * 60 * 60;
        $fullKey = "{$key}:with_fallback_v2";
        $data = Cache::get($fullKey);

        $now = time();
        if ($data === null || $data['expires_at'] < $now) {
            $lockKey = "{$key}:lock";
            // this is arbitrary, but you've got other problems if it takes more than 5 minutes.
            // the max is because cache()->add() doesn't work so well with funny values.
            $lockTime = min(max($seconds, 60), 300);

            // only the first caller that manages to setnx runs this.
            if (Cache::add($lockKey, 1, $lockTime)) {
                try {
                    $data = [
                        'expires_at' => $now + $seconds,
                        'value' => $callback(),
                    ];

                    Cache::put($fullKey, $data, max($oneMonthInSeconds, $seconds * 10));
                } catch (Exception $e) {
                    $handled = $exceptionHandler !== null && $exceptionHandler($e);

                    if (!$handled) {
                        // Log and continue with data from the first ::get.
                        log_error($e);
                    }
                } finally {
                    Cache::forget($lockKey);
                }
            }
        }

        return $data['value'] ?? $default;
    }

    // Just normal Cache::forget but with the suffix.
    function cache_forget_with_fallback($key)
    {
        return Cache::forget("{$key}:with_fallback_v2");
    }

    function log_error($exception, $req_data = null, ?array $sentryTags = null): void
    {
        Log::error($exception);
        PushDC::dispatchSync("```php\n" . mb_strcut("{$exception}", 1500) . "\n```");
    }

    function ext_view($view, $data = null, $type = null, $status = null)
    {
        static $types = [
            'atom' => 'application/atom+xml',
            'html' => 'text/html',
            'js' => 'application/javascript',
            'json' => 'application/json',
            'rss' => 'application/rss+xml',
        ];

        return response()->view(
            $view,
            $data ?? [],
            $status ?? 200,
            ['Content-Type' => $types[$type ?? 'html']]
        );
    }

    function background_image($url, $proxy = true)
    {
        if (!present($url)) {
            return '';
        }

        $url = $proxy ? proxy_media($url) : $url;

        return sprintf(' style="background-image:url(\'%s\');" ', e($url));
    }

    function page_title()
    {
        $currentRoute = app('route-section')->getCurrent();
        $checkLocale = config('app.fallback_locale');
        $keys = [
            "page_title.{$currentRoute['namespace']}.{$currentRoute['controller']}.{$currentRoute['action']}",
            "page_title.{$currentRoute['namespace']}.{$currentRoute['controller']}._",
            "page_title.{$currentRoute['namespace']}._",
        ];

        foreach ($keys as $key) {
            if (trans_exists($key, $checkLocale)) {
                return trans($key);
            }
        }

        return 'unknown';
    }

    function max_offset($page, $limit)
    {
        $offset = ($page - 1) * $limit;

        return max(0, min($offset, 100 - $limit));
    }

    function json_collection($model, $transformer, $includes = null)
    {
        return $model;
        $manager = new League\Fractal\Manager(new App\Libraries\Transformers\ScopeFactory());
        if ($includes !== null) {
            $manager->parseIncludes($includes);
        }
        $manager->setSerializer(new App\Serializers\ApiSerializer());

        // da bess
        if (is_string($transformer)) {
            $transformer = 'App\Transformers\\' . str_replace('/', '\\', $transformer) . 'Transformer';
            $transformer = new $transformer();
        }

        // we're using collection instead of item here, so we can peek at the items beforehand
        $collection = new League\Fractal\Resource\Collection($model, $transformer);

        return $manager->createData($collection)->toArray();
    }

    // Handles case where crowdin fills in untranslated key with empty string.
    function trans_exists($key, $locale)
    {
        $translated = app('translator')->get($key, [], $locale, false);

        return present($translated) && $translated !== $key;
    }

    function ds_gw_trans($key = null, $replace = [], $locale = null)
    {
        $translator = app('translator');

        if (is_null($key)) {
            return $translator;
        }

        if (!trans_exists($key, $locale)) {
            $locale = $GLOBALS['cfg']['app']['fallback_locale'];
        }

        return $translator->get($key, $replace, $locale, false);
    }

    function json_time(?DateTime $time): ?string
    {
        return $time === null ? null : $time->format(DateTime::ATOM);
    }

    function priv_check($ability, $object = null)
    {
        if (Auth::user()->getUserId() > 0) {
            return true;
        }

        return false;
        return priv_check_user(Auth::user(), $ability, $object);
    }

    function is_api_request()
    {
        return false;
        return request()->is('api/*');
    }

    function get_class_basename($className)
    {
        return substr($className, strrpos($className, '\\') + 1);
    }

    function get_class_namespace($className)
    {
        return substr($className, 0, strrpos($className, '\\'));
    }

    function is_json_request()
    {
        return is_api_request() || request()->expectsJson();
    }

    function error_popup($message, $statusCode = 422)
    {
        return response(['error' => $message], $statusCode);
    }

    function unmix(string $resource)
    {
        return app('assets-manifest')->src($resource);
    }

    function unmix4GwAssetsSea(string $resource)
    {
        $res_path = unmix($resource);
        if (Request::getHost() == 'localhost') {
            return $res_path;
        }
        return str_replace("/assets", "//gw-assets-sea.deachsword.com", $res_path);
    }

    function get_params($input, $namespace, $keys)
    {
        if ($namespace !== null) {
            $input = array_get($input, $namespace);
        }

        $params = [];

        if (is_array($input) || ($input instanceof ArrayAccess)) {
            foreach ($keys as $keyAndType) {
                $keyAndType = explode(':', $keyAndType);

                $key = $keyAndType[0];
                $type = $keyAndType[1] ?? null;

                if (array_has($input, $key)) {
                    $value = get_param_value(array_get($input, $key), $type);

                    array_set($params, $key, $value);
                }
            }
        }

        return $params;
    }
    function get_param_value($input, $type)
    {
        switch ($type) {
            case 'any':
                return $input;
            case 'bool':
                return get_bool($input);
            case 'int':
                return get_int($input);
            case 'file':
                return get_file($input);
            case 'float':
                return get_float($input);
            case 'string':
                return get_string($input);
            case 'string_split':
                return get_string_split($input);
            case 'string[]':
                return get_arr($input, 'get_string');
            case 'int[]':
                return get_arr($input, 'get_int');
            case 'time':
                return parse_time_to_carbon($input);
            default:
                return presence(get_string($input));
        }
    }

    function get_arr($input, $callback)
    {
        if (is_array($input)) {
            $result = [];
            foreach ($input as $value) {
                $casted = call_user_func($callback, $value);

                if ($casted !== null) {
                    $result[] = $casted;
                }
            }

            return $result;
        }
    }

    function get_bool($string)
    {
        if (is_bool($string)) {
            return $string;
        } elseif ($string === 1 || $string === '1' || $string === 'on' || $string === 'true') {
            return true;
        } elseif ($string === 0 || $string === '0' || $string === 'false') {
            return false;
        }
    }

/*
 * Parses a string. If it's not an empty string or null,
 * return parsed float value of it, otherwise return null.
 */
    function get_float($string)
    {
        if (present($string) && is_scalar($string)) {
            return (float) $string;
        }
    }

/*
 * Parses a string. If it's not an empty string or null,
 * return parsed integer value of it, otherwise return null.
 */
    function get_int($string)
    {
        if (present($string) && is_scalar($string)) {
            return (int) $string;
        }

    }

    function get_file($input)
    {
        if ($input instanceof Symfony\Component\HttpFoundation\File\UploadedFile) {
            return $input->getRealPath();
        }
    }

    function get_string($input)
    {
        if (is_scalar($input)) {
            return (string) $input;
        }
    }

    function get_string_split($input)
    {
        return get_arr(explode("\r\n", get_string($input)), function ($item) {
            return presence(trim_unicode($item));
        });
    }

    function unzalgo(?string $text, int $level = 2)
    {
        return preg_replace("/(\pM{{$level}})\pM+/u", '\1', $text);
    }

    function get_rouned_ms_time()
    {
        $now = now();
        $minute = floor($now->minute / 5) * 5;
        $rounded = $now->copy()->setTime($now->hour, $minute, 0)->setSecond(0);
        return $rounded->timestamp * 1000;
    }

}
