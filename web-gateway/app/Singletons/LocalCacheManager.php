<?php

declare(strict_types=1);

namespace App\Singletons;

use Illuminate\Support\Facades\Log;

class LocalCacheManager
{
    private int $resetTicker = 0;
    private int $resetTime;
    private array $singletons = [];

    public function __construct()
    {
        $this->resetTime = time();
    }

    public function incrementResetTicker(): void
    {
        $currentTime = time();
        // Always reset cache after 1 minute.
        $local_cache_expire_second = 60;
        $local_cache_reset_requests = 100;
        if ($currentTime - $this->resetTime < $local_cache_expire_second) {
            $this->resetTicker++;

            if ($this->resetTicker < $local_cache_reset_requests) {
                return;
            }
        }

        $this->resetTime = $currentTime;
        $this->resetTicker = 0;
        $this->resetCache();
    }

    public function registerSingleton($singleton): void
    {
        $this->singletons[] = $singleton;
    }

    private function resetCache(): void
    {
        foreach ($this->singletons as $singleton) {
            $singleton->resetMemoized();
        }
    }
}