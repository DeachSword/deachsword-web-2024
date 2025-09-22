<?php
namespace App\Console\Commands\Gamer;

use App\Jobs\d4dj\UpdateEventRankings;
use App\Jobs\Gamer\FetchMajSoul;
use App\Jobs\Gamer\FetchStarRail;
use App\Jobs\Gamer\FetchSteam;
use Illuminate\Console\Command;

class FetchMajSoulPosts extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'gamer:fetch-maj-soul-posts';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = '獲取雀魂文章 by 巴哈板上';

    /**
     * Execute the console command.
     *
     * @return mixed
     */
    public function handle()
    {
        FetchMajSoul::dispatch();
        FetchSteam::dispatch();
        FetchStarRail::dispatch();

        // D4DJ Rankings
        foreach (['jp', 'en'] as $region) {
            UpdateEventRankings::dispatch($region);
        }
    }
}
