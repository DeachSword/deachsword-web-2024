<?php

namespace App\Jobs\PJSK;

use App\Jobs\PushDC;
use App\Models\pjsk\ProjectSekai;
use App\Models\pjsk\RankMatchSeasonRanking;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class UpdateRankMatchSeason implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 1;
    public $maxTries = 1;
    public $timeout = 300;
    public $loggingQueries = true;

    private $data;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct()
    {
        // $this->data = $data;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $SeasonId = ProjectSekai::GetCurrRankMatchSeasonId();
        if ($SeasonId !== null) {
            $idx = 1;
            $noData = false;
            $success = 0;
            $normal_datas = RankMatchSeasonRanking::where([
                'userRankMatchSeason->rankMatchSeasonId' => $SeasonId,
            ])
                ->get()
                ->keyBy("rank");
            $CHECK_KEYS = ["userId", "score", "rank", "name", "userCard", "userProfile", "userProfileHonors", "userCheerfulCarnival", "userRankMatchSeason", 'isOwn', 'userHonorMissions'];
            while (true) {
                $new_profile = ProjectSekai::checkGetApi("rank-match-season/{$SeasonId}/{$idx}", 60 * 60, true);
                if ($new_profile == false) {
                    break;
                } else {
                    $rankings = json_decode($new_profile, true);
                    if ($rankings == null) {
                        break;
                    }

                    $rankings = $rankings['rankings'];
                    foreach ($rankings as $rank) {
                        if (count(array_keys($rank)) > count($CHECK_KEYS)) {
                            PushDC::dispatchSync("[PJSK UpdateRankMatchSeason] Event Data Diff Keys: " . json_encode(array_diff(array_keys($rank), $CHECK_KEYS)));
                            PushDC::dispatchSync("[PJSK UpdateRankMatchSeason] Event Data Diff Keys: " . json_encode(array_keys($rank)));
                            break;
                        }
                        if (isset($normal_datas[$rank['rank']])) {
                            $rmsr = $normal_datas[$rank['rank']];
                        } else {
                            $rmsr = new RankMatchSeasonRanking;
                        }
                        $rmsr->userId = $rank['userId'];
                        $rmsr->score = $rank['score'];
                        $rmsr->rank = $rank['rank'];
                        $rmsr->name = $rank['name'];
                        $rmsr->userCard = $rank['userCard'];
                        $rmsr->userProfile = $rank['userProfile'];
                        $rmsr->userProfileHonors = $rank['userProfileHonors'];
                        $rmsr->userCheerfulCarnival = $rank['userCheerfulCarnival'];
                        if(isset($rank['userRankMatchSeason'])){
                            $rmsr->userRankMatchSeason = $rank['userRankMatchSeason'];
                        }else{
                            $rmsr->userRankMatchSeason = [
                                'rankMatchSeasonId' => $SeasonId
                            ];
                        }
                        $rmsr->userHonorMissions = $rank['userHonorMissions'];
                        $rmsr->rankMatchSeasonId = $SeasonId;
                        $rmsr->save();
                        $success++;
                    }
                    break;
                }
            }
        } else {
            PushDC::dispatchSync("UpdateRankMatchSeason SeasonId is null");
        }
    }

    public function failed(\Throwable$exception)
    {
        PushDC::dispatchSync("[ JOB ] UpdateRankMatchSeason Error!\n" . $exception);
    }
}
