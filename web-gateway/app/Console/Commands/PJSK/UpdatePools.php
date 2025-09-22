<?php
namespace App\Console\Commands\PJSK;

use App\Jobs\d4dj\UpdateD4MstTables;
use App\Jobs\d4dj\UpdateEventRankings;
use App\Jobs\SINoALICE\CheckMstV2;
use App\Models\D4DJ\D4Helpers;
use App\Models\D4DJ\D4Model;
use App\Models\pjsk\ProjectSekai;
use App\Models\Subscription;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class UpdatePools extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'pjsk:update-pools';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = '更新池';

    /**
     * Execute the console command.
     *
     * @return mixed
     */
    public function handle()
    {


        $userids = Subscription::where([
            'otype' => 3,
        ])->get()->pluck('otarget')->unique()->all();
        $index = Cache::get('subs_pjsk_idx', 0);
        if (isset($userids[$index])) {
            ProjectSekai::getPlayerInfo($userids[$index]);
        }
        // 更新索引
        $nextIndex = ($index + 1) % count($userids);
        Cache::put('subs_pjsk_idx', $nextIndex);
    }
}
