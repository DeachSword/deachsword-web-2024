<?php
namespace App\Console\Commands\PJSK;

use App\Jobs\PJSK\UpdateRankMatchSeason;
use App\Jobs\PushDC;
use App\Models\pjsk\ProjectSekai;
use Illuminate\Console\Command;

class UpdateRankMatchSeasonRanking extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'pjsk:update-rank-match-season-ranking';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = '更新賽季排名';

    /**
     * Execute the console command.
     *
     * @return mixed
     */
    public function handle()
    {
        UpdateRankMatchSeason::dispatch();
    }
}