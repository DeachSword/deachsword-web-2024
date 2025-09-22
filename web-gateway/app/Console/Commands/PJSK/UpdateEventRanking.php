<?php
namespace App\Console\Commands\PJSK;

use App\Jobs\PJSK\SyncEventRanking;
use Illuminate\Console\Command;
use App\Models\Subscription;
use App\Models\pjsk\ProjectSekai;

class UpdateEventRanking extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'pjsk:update-event-ranking';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = '更新活動排名';

    /**
     * Execute the console command.
     *
     * @return mixed
     */
    public function handle()
    {
        SyncEventRanking::dispatch();
    }
}