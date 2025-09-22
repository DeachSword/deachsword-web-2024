<?php

namespace App\Jobs\PJSK;

use App\Libraries\Sekai\MstStoreV2;
use App\Models\pjsk\PjskMstCacheV2;
use App\Models\pjsk\ProjectSekai;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;

class RequestSpineGateway implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 10;
    public $maxTries = 10;
    public $timeout = 60 * 30;
    public $failOnTimeout = false;

    public $uniqueFor = 60 * 5;
    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct(private $asset_name)
    {

    }

    public function uniqueId()
    {
        return $this->asset_name;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        // 手動檢查 rate limit
        if (RateLimiter::tooManyAttempts('spine-gateway', 1)) {
            // 計算需要等待的時間
            $seconds = RateLimiter::availableIn('spine-gateway');
            Log::info("Rate limit exceeded, releasing job for {$seconds} seconds");
            
            // 延遲重新排隊
            $this->release($seconds);
            return;
        }
        
        // 記錄這次請求

        ProjectSekai::checkGetApi("/alice_spine_gateway/pjsk/{$this->asset_name}", 60, true, false, true);

        RateLimiter::hit('spine-gateway', 60);
    }
}
