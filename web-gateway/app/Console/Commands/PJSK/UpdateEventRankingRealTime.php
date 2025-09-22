<?php
namespace App\Console\Commands\PJSK;

use App\Jobs\PJSK\SyncEventRankingRealTime;
use Illuminate\Console\Command;

class UpdateEventRankingRealTime extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'pjsk:update-event-ranking-real-time';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = '更新活動排名(實時)';

    /**
     * Execute the console command.
     *
     * @return mixed
     */
    public function handle()
    {
        SyncEventRankingRealTime::dispatchSync();
    }
}