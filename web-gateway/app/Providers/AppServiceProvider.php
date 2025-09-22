<?php

namespace App\Providers;

use App\Hashing\DsGwHashManager;
use App\Libraries\DsGwCookieJar;
use App\Libraries\DsGwMessageSelector;
use App\Libraries\MorphMap;
use App\Singletons;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\ServiceProvider;
use Laravel\Octane\Contracts\DispatchesTasks;
use Laravel\Octane\SequentialTaskDispatcher;
use Laravel\Octane\Swoole\SwooleTaskDispatcher;
use Swoole\Http\Server;

class AppServiceProvider extends ServiceProvider
{
    const LOCAL_CACHE_SINGLETONS = [
        'd4-mst' => Singletons\D4Mst::class,
        'sekai-mst' => Singletons\SekaiMst::class,
    ];

    const SINGLETONS = [
        'assets-manifest' => Singletons\AssetsManifest::class,
        'local-cache-manager' => Singletons\LocalCacheManager::class,
        'route-section' => Singletons\RouteSection::class,
    ];
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {

        foreach (array_merge(static::SINGLETONS, static::LOCAL_CACHE_SINGLETONS) as $name => $class) {
            $this->app->singleton($name, fn() => new $class());
        }

        $localCacheManager = app('local-cache-manager');
        foreach (static::LOCAL_CACHE_SINGLETONS as $name => $_class) {
            $localCacheManager->registerSingleton(app($name));
        }

        $this->app->singleton('cookie', function ($app) {
            $config = $app->make('config')->get('session');

            return (new DsGwCookieJar())->setDefaultPathAndDomain(
                $config['path'],
                $config['domain'],
                $config['secure'],
                $config['same_site'] ?? null
            );
        });

        // pre-bind to avoid SwooleHttpTaskDispatcher and fallback when not running in a swoole context.
        $this->app->bind(
            DispatchesTasks::class,
            fn($app) => $app->bound(Server::class) ? new SwooleTaskDispatcher() : new SequentialTaskDispatcher()
        );
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    function boot()
    {
        Relation::morphMap(MorphMap::flippedMap());

        $GLOBALS['cfg'] = Config::all();

        Queue::after(function (JobProcessed $event) {
            app('local-cache-manager')->incrementResetTicker();

        });

        $this->app->singleton('hash', function ($app) {
            return new DsGwHashManager($app);
        });

        $this->app->singleton('hash.driver', function ($app) {
            return $app['hash']->driver();
        });

        $this->app->singleton('cookie', function ($app) {
            $config = $app->make('config')->get('session');

            return (new DsGwCookieJar())->setDefaultPathAndDomain(
                $config['path'],
                $config['domain'],
                $config['secure'],
                $config['same_site'] ?? null
            );
        });

        $this->app->make('translator')->setSelector(new DsGwMessageSelector());

        if (!$this->app->environment('local')) {
            app('url')->forceScheme(substr($GLOBALS['cfg']['app']['url'], 0, 5) === 'https' ? 'https' : 'http');
        } else {
            app('url')->forceScheme('http');
        }

        Request::setTrustedProxies(config('trustedproxy.proxies'), config('trustedproxy.headers'));
    }
}
