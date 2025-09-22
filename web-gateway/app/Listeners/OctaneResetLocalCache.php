<?php

namespace App\Listeners;

class OctaneResetLocalCache
{
    public function handle($event): void
    {
        app('local-cache-manager')->incrementResetTicker();
    }
}