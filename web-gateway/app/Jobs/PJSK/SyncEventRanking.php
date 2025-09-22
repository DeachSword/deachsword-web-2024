<?php

namespace App\Jobs\PJSK;

use App\Jobs\PushDC;
use App\Models\pjsk\EventRanking;
use App\Models\pjsk\ProjectSekai;
use App\Models\pjsk\SekaiHelper;
use App\Models\pjsk\UserWorldBloomChapterRanking;
use App\Models\Subscription;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use PhpMqtt\Client\Facades\MQTT;

class SyncEventRanking implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 1;
    public $maxTries = 1;
    public $timeout = 300;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct()
    {
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $currEventId = ProjectSekai::GetCurrEventId();
        $directory = "pjsk/event";
        $path = $directory . "/event_{$currEventId}_rankings.json";
        $rankings = [];
        $EVENT_DATA = SekaiHelper::GetEventDataById($currEventId);

        $rk_data = ProjectSekai::checkGetApi("geteventranking-v2/{$currEventId}", 60 * 20, true);
        if ($rk_data) {
            $data = json_decode($rk_data, true);
            $SUBS = Subscription::where([
                'otype' => 4,
            ])->get()->groupBy('otarget');
            if (isset($data['rankings'])) {
                $e_data = $data['rankings'];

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
                    if (isset($SUBS[$SUB_UNIT_KEY])) {
                        // old data
                        $_SUB_NAME = "{$rank['name']} | 活動排名更新 #{$currEventId}";
                        $_SUB_URL = base_url() . "/db/pjsk/event/{$currEventId}/ranking";
                        $_SUB_TEXT = "◆ ||" . $rank['userId'] . "||\n";
                        $_SUB_ICON = base_url() . "/db/pjsk/images/ab/character/member_cutout/res017_no005/normal.png";
                        $_SUB_THUMBNAIL = null;
                        $_SUB_IMAGE = null;
                        if (isset($rank['userCard']['cardId'])) {
                            $cardData = SekaiHelper::GetCardByCardId($rank['userCard']['cardId']);
                            if ($cardData) {
                                $card_img_name = $rank['userCard']['specialTrainingStatus'] == 'done' ? "after_training" : "normal";
                                $_SUB_ICON = base_url() . '/db/pjsk/images/ab/character/member_cutout/' . $cardData['assetbundleName'] . "/{$card_img_name}.png";
                            }
                        }
                        if ($EVENT_DATA) {
                            $_SUB_IMAGE = SekaiHelper::GetImageUrlByAssetName("event/{$EVENT_DATA['assetbundleName']}/logo", "logo");
                        }

                        $DONT_PUSH = false;
                        if (isset($old_data_cache[$rank['userId']])) {
                            $old_data = $old_data_cache[$rank['userId']];
                            if ($rank['rank'] != $old_data['rank']) {
                                // 檢查點數通知排名變化
                                $_SUB_TEXT .= "◆ 新排名!";
                                if ($old_data['rank'] == null) {
                                    // $_SUB_TEXT .= "◆ 首次登記排名為 #{$rank['rank']}";
                                    $_SUB_TEXT .= "\n◆ 你的排名當前為 `#{$rank['rank']}`";
                                } else {
                                    $rank_diff = -($rank['rank'] - $old_data['rank']);
                                    $_SUB_TEXT .= "\n◆ 排名從 #{$old_data['rank']} → #{$rank['rank']} (" . ($rank_diff >= 0 ? '+' . $rank_diff : $rank_diff) . ")";
                                }
                            } else {
                                if ($old_data['rank'] == null) {
                                    $_SUB_TEXT .= "◆ 新排名!";
                                    $_SUB_TEXT .= "\n◆ 你的排名當前為 `#{$rank['rank']}`";
                                } else {
                                    $rank_diff = -($rank['rank'] - $old_data['rank']);
                                    // $_SUB_TEXT .= "◆ 排名沒有變化 (#{$old_data['rank']} → #{$rank['rank']})";
                                    $_SUB_TEXT .= "◆ 排名沒有變化...";
                                    $_SUB_TEXT .= "\n◆ 排名依然為 `#{$rank['rank']}`";
                                }
                            }
                            $_SUB_TEXT .= "\n◆ 你目前擁有 `" . number_format($rank['score']) . "` 積分";
                            $pt_diff = $rank['score'] - $old_data['score'];
                            if ($pt_diff > 0) {
                                $_SUB_TEXT .= "\n◆ 距離上次更新時, 你努力掙取了 `" . number_format($pt_diff) . "` 積分, 繼續加油!";
                            } else {
                                if ($rank['rank'] == $old_data['rank']) {
                                    $DONT_PUSH = true;
                                }
                            }
                        } else {
                            // $_SUB_TEXT .= "◆ 首次登記排名為 #{$rank['rank']}";
                            $_SUB_TEXT .= "◆ 新排名!";
                            $_SUB_TEXT .= "\n◆ 你的排名當前為 `#{$rank['rank']}`";
                            $_SUB_TEXT .= "\n◆ 你目前擁有 `" . number_format($rank['score']) . "` 積分, 繼續加油!";
                        }
                        if (isset($rank['userCheerfulCarnival']['cheerfulCarnivalTeamId'])) {
                            $CC_EID = SekaiHelper::GetEventDataById($rank['userCheerfulCarnival']['eventId']);
                            $CC_TEAM = SekaiHelper::GetCheerfulCarnivalTeamById($rank['userCheerfulCarnival']['cheerfulCarnivalTeamId']);
                            if ($CC_EID && $CC_TEAM) {
                                $team_src = SekaiHelper::GetImageUrlByAssetName("event/{$CC_EID['assetbundleName']}/team_image", $CC_TEAM['assetbundleName']);
                                $_SUB_THUMBNAIL = $team_src;
                            }
                        }
                        // MQTT PUSH
                        if (!$DONT_PUSH) {
                            $mqtt = MQTT::connection();
                            foreach ($SUBS[$SUB_UNIT_KEY] as $_SUB_DATA) {
                                $mqtt->publish("gw-web/DearSakura", json_encode([
                                    'name' => $_SUB_NAME,
                                    'to' => $_SUB_DATA->ofrom,
                                    'text' => $_SUB_TEXT,
                                    'icon_url' => $_SUB_ICON,
                                    "footer" => [
                                        "text" => "Ranking Track #{$currEventId} | 世界計畫繽紛舞台！feat. 初音未來",
                                        "icon_url" => base_url() . "/db/pjsk/images/ab/character/member_cutout/res017_no005/normal.png",
                                        "url" => $_SUB_URL,
                                    ],
                                    "color" => hexdec("719561"),
                                    "author_url" => base_url() . "/db/pjsk/player/{$rank['userId']}",
                                    "thumbnail" => ["url" => $_SUB_THUMBNAIL],
                                    "image" => ["url" => $_SUB_IMAGE],
                                    "sub_id" => $_SUB_DATA->id,
                                ]));
                            }
                            $mqtt->disconnect();
                        }
                    }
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
            if (isset($data['userWorldBloomChapterRankings'])) {
                foreach ($data['userWorldBloomChapterRankings'] as $wb_rank) {
                    $_eventId = $wb_rank['eventId'];
                    $_gameCharacterId = $wb_rank['gameCharacterId'];

                    $db_datas = UserWorldBloomChapterRanking::where([
                        'eventId' => $_eventId,
                        'gameCharacterId' => $_gameCharacterId,
                    ])->get();
                    $old_data_cache = $db_datas->map(function ($item, $key) {
                        return $item;
                    })->keyBy("userId")->toArray();
                    $db_datas = $db_datas->keyBy("rank");

                    if (isset($wb_rank['rankings'])) {
                        foreach ($wb_rank['rankings'] as $rank) {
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
            // PushDC::dispatchSync("Sync Done!");
        } else {
            PushDC::dispatchSync("[PJSK SyncEventRanking] Event Data Not Found: {$currEventId}");
        }


        // 更新border
        $this->updateBorder($currEventId);
    }
    
    public function updateBorder($currEventId)
    {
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

    public function updateData($ranks)
    {
    }
}
