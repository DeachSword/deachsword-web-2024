<?php

namespace App\Jobs\PJSK;

use App\Jobs\PushDC;
use App\Models\pjsk\EventRanking;
use App\Models\pjsk\ProjectSekai;
use App\Models\pjsk\UserWorldBloomChapterRanking;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;

class SyncEventRankingRealTime implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 1;
    public $maxTries = 1;
    public $timeout = 60;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct()
    {
    }

    public function handle()
    {
        foreach (range(1, 122) as $currEventId) {

            PushDC::dispatchSync("SyncEventRankingRealTime Start for Border!\nTraget: {$currEventId}");
            $rk_data = ProjectSekai::checkGetApi("geteventranking-border/{$currEventId}/near_user", 60 * 20, true);
            if ($rk_data) {
                $data = json_decode($rk_data, true);

                if (isset($data["borderRankings"])) {
                    // 整體Rank
                    $e_data = $data['borderRankings'];
                    $db_datas = EventRanking::where([
                        'eventId' => $currEventId,
                    ])->get();
                    $old_data_cache = $db_datas->map(function ($item, $key) {
                        return $item;
                    })->keyBy("userId")->toArray();
                    $db_datas = $db_datas->keyBy("rank");
                    $ADD_COUNT = 0;
                    $UPD_COUNT = 0;
                    $ALL_RANKS = [];
                    $CHECK_KEYS = ['userId', 'score', 'rank', 'isOwn', 'name', 'userCard', 'userProfileHonors', 'userProfile', 'userCheerfulCarnival', 'userHonorMissions'];
                    foreach ($e_data as $rank) {
                        if (count(array_keys($rank)) != count($CHECK_KEYS)) {
                            PushDC::dispatchSync("[PJSK SyncEventRanking] Event Data Diff Keys: " . json_encode(array_diff(array_keys($rank), $CHECK_KEYS)));
                            PushDC::dispatchSync("[PJSK SyncEventRanking] Event Data Diff Keys: " . json_encode(array_keys($rank)));
                            break;
                        }
                        $ALL_RANKS[] = $rank['rank'];
                        if (isset($db_datas[$rank['rank']])) {
                            $rmsr = $db_datas[$rank['rank']];
                            if ($rmsr->userId == $rank['userId'] && $rmsr->rank == $rank['rank'] && $rmsr->score == $rank['score']) {
                                continue;
                            }
                            $UPD_COUNT++;
                        } else {
                            $rmsr = new EventRanking;
                            $ADD_COUNT++;
                        }
                        $SUB_UNIT_KEY = $rank['userId'];

                        $rmsr->eventId = $currEventId;
                        $rmsr->userId = $rank['userId'];
                        $rmsr->score = $rank['score'];
                        $rmsr->rank = $rank['rank'];
                        $rmsr->name = $rank['name'];
                        $rmsr->userCard = $rank['userCard'];
                        $rmsr->userProfile = $rank['userProfile'];
                        $rmsr->userProfileHonors = $rank['userProfileHonors'];
                        $rmsr->userCheerfulCarnival = $rank['userCheerfulCarnival'];
                        $rmsr->userHonorMissions = $rank['userHonorMissions'];
                        $rmsr->save();
                        $db_datas[$rank['rank']] = $rmsr;
                    }

                }
                if (isset($data['userWorldBloomChapterRankingBorders'])) {
                    // WorldBloom Rank
                    foreach ($data['userWorldBloomChapterRankingBorders'] as $wb_rank) {
                        $_eventId = $wb_rank['eventId'];
                        $_gameCharacterId = $wb_rank['gameCharacterId'];

                        if (isset($wb_rank["borderRankings"])) {
                            $db_datas = UserWorldBloomChapterRanking::where([
                                'eventId' => $_eventId,
                                'gameCharacterId' => $_gameCharacterId,
                            ])->get();
                            $old_data_cache = $db_datas->map(function ($item, $key) {
                                return $item;
                            })->keyBy("userId")->toArray();
                            $db_datas = $db_datas->keyBy("rank");

                            foreach ($wb_rank['borderRankings'] as $rank) {
                                $CHECK_KEYS = ['userId', 'score', 'rank', 'isOwn', 'name', 'userCard', 'userProfileHonors', 'userProfile', 'userCheerfulCarnival', 'userHonorMissions'];
                                if (count(array_keys($rank)) != count($CHECK_KEYS)) {
                                    PushDC::dispatchSync("[PJSK SyncEventRanking] Event Data Diff Keys: " . json_encode(array_diff(array_keys($rank), $CHECK_KEYS)));
                                    PushDC::dispatchSync("[PJSK SyncEventRanking] Event Data Diff Keys: " . json_encode(array_keys($rank)));
                                    break;
                                }
                                $ALL_RANKS[] = $rank['rank'];
                                if (isset($db_datas[$rank['rank']])) {
                                    $rmsr = $db_datas[$rank['rank']];
                                    if ($rmsr->userId == $rank['userId'] && $rmsr->rank == $rank['rank'] && $rmsr->score == $rank['score']) {
                                        continue;
                                    }
                                } else {
                                    $rmsr = new UserWorldBloomChapterRanking;
                                }
                                $SUB_UNIT_KEY = $rank['userId'];

                                $rmsr->eventId = $_eventId;
                                $rmsr->gameCharacterId = $_gameCharacterId;
                                $rmsr->userId = $rank['userId'];
                                $rmsr->score = $rank['score'];
                                $rmsr->rank = $rank['rank'];
                                $rmsr->name = $rank['name'];
                                $rmsr->userCard = $rank['userCard'];
                                $rmsr->userProfile = $rank['userProfile'];
                                $rmsr->userProfileHonors = $rank['userProfileHonors'];
                                $rmsr->userCheerfulCarnival = $rank['userCheerfulCarnival'];
                                $rmsr->userHonorMissions = $rank['userHonorMissions'];
                                $rmsr->save();
                            }
                        }
                    }
                }
            } else {
                PushDC::dispatchSync("[PJSK SyncEventRanking] Event Border Data Not Found: {$currEventId}");
            }
        }
    }

    public function handle_old()
    {
        foreach (range(20, 20) as $currEventId) {
            PushDC::dispatchSync("SyncEventRankingRealTime Start2!\nTraget: {$currEventId}");
            $directory = "pjsk/event";
            $path = $directory . "/event_{$currEventId}_rankings.json";
            if (!Storage::exists($path)) {
                $rankings = [];
                $db_datas = EventRanking::where([
                    'eventId' => $currEventId,
                ])->get();
                $old_data_cache = $db_datas->keyBy("userId");
                $db_datas = $db_datas->keyBy("rank");
                $success = 0;
                $ALL_RANKS = [];
                $CHECK_KEYS = ['userId', 'score', 'rank', 'isOwn', 'name', 'userCard', 'userProfileHonors', 'userProfile', 'userCheerfulCarnival'];
                $idx = 1;
                while (true) {
                    $real_data = ProjectSekai::checkGetApi("geteventranking-v2/{$currEventId}/{$idx}", 60, true);
                    if ($real_data == false) {
                        break;
                    } else {
                        $rankings = json_decode($real_data, true);
                        foreach ($rankings as $rank) {
                            $ALL_RANKS[] = $rank;
                            if (isset($db_datas[$rank['rank']])) {
                                $rmsr = $db_datas[$rank['rank']];
                            } else {
                                $rmsr = new EventRanking;
                            }
                            $rmsr->eventId = $currEventId;
                            $rmsr->userId = $rank['userId'];
                            $rmsr->score = $rank['score'];
                            $rmsr->rank = $rank['rank'];
                            $rmsr->name = $rank['name'];
                            $rmsr->userCard = $rank['userCard'];
                            $rmsr->userProfile = $rank['userProfile'];
                            $rmsr->userCheerfulCarnival = $rank['userCheerfulCarnival'];
                            $rmsr->save();
                            $success++;
                        }
                        $idx += count($rankings);
                        if (count($rankings) != 100) {
                            break;
                        }
                    }
                }
                Storage::put($path, json_encode($ALL_RANKS));
                PushDC::dispatchSync("SyncEventRankingRealTime End!\nTraget: {$currEventId}\nCount: {$success}");
            } else {
                PushDC::dispatchSync("[PJSK SyncEventRankingRealTime] Event Data Found: {$currEventId}");
            }
        }

    }
}
