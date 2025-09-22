<?php

namespace App\Providers;

use App\Console\Commands\MigrateFreshAllCommand;
use Illuminate\Support\ServiceProvider;

class MigrationServiceProvider extends ServiceProvider
{
    /**
     * Register the service provider.
     *
     * @return void
     */
    public function register()
    {
        $this->app->extend('command.migrate.fresh', function () {
            return new MigrateFreshAllCommand();
        });
    }
}
