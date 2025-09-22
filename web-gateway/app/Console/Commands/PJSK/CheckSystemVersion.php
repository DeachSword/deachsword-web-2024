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

class CheckSystemVersion extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'pjsk:check-system-version';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = '檢察遊戲系統版本';

    /**
     * Execute the console command.
     *
     * @return mixed
     */
    public function handle()
    {
        ProjectSekai::checkSystemVersion();

        // SINoALICE Mst
        // CheckMstV2::dispatch('jp');

        // D4DJ Mst
        // UpdateD4MstTables::dispatch('tw');
        UpdateD4MstTables::dispatch('jp');
        UpdateD4MstTables::dispatch('en');
        $userids = Subscription::where([
            'otype' => 6,
        ])->get()->pluck('otarget')->unique()->all();
        foreach ($userids as $userid) {
            $result = explode("-", $userid);
            D4Model::GetProfileDetailByUserId($result[1], D4Helpers::GetRegionByType($result[0]));
        }

    }
}
