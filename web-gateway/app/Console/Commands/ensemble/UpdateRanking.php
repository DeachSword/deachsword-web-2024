<?php
namespace App\Console\Commands\ensemble;

use App\Jobs\ensemble\UpdateRankingJob;
use Illuminate\Console\Command;
use Symfony\Component\Process\Process;

class UpdateRanking extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'ensemble:update-ranking';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = '更新排名';

    /**
     * Execute the console command.
     *
     * @return mixed
     */
    public function handle()
    {
        // UpdateRankingJob::dispatch();
    }
}
