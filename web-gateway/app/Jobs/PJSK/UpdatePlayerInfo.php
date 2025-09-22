<?php

namespace App\Jobs\PJSK;

use App\Jobs\PushDC;
use App\Models\pjsk\PlayerData;
use App\Models\pjsk\PlayerMusicResults;
use App\Models\pjsk\PlayerPps;
use App\Models\pjsk\SekaiHelper;
use App\Models\pjsk\UserMusicDifficultyClearCount;
use App\Models\Subscription;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use PhpMqtt\Client\Facades\MQTT;

class UpdatePlayerInfo implements ShouldQueue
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
    public function __construct($data)
    {
        $this->data = $data;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $userName = "(NONAME)";
        $userId = null;
        if (isset($this->data['user']['userGamedata']['name'])) {
            $userName = $this->data['user']['userGamedata']['name'];
            $userId = $this->data['user']['userGamedata']['userId'];
        }
        if (isset($this->data['user']['userId'])) {
            $userId = $this->data['user']['userId'];
        }
        if (isset($this->data['user']['name'])) {
            $userName = $this->data['user']['name'];
        }
        $userMusics = [];
        $userMusicResults = 0;
        if (isset($this->data['userMusics'])) {
            foreach ($this->data['userMusics'] as $music) {
                foreach ($music['userMusicDifficultyStatuses'] as $musicStatus) {
                    $userMusics[] = $musicStatus;
                }
            }
        }
        if (isset($this->data['userMusicDifficultyClearCount'])) {
            // ver 2.6.0
            $notiMasterV2 = [];
            if ($userId == 7013766761866681089 || true) {
                $__user_all_records = UserMusicDifficultyClearCount::where([
                    'userId' => $userId,
                ])->get();
                $user_all_records = $__user_all_records->keyBy("musicDifficultyType");

                $clearProgress_old = SekaiHelper::GetUserMusicDifficultyClearCount($userId);
                foreach ($this->data['userMusicDifficultyClearCount'] as $userMusicDifficultyClearCount) {
                    $uniKey = $userMusicDifficultyClearCount["musicDifficultyType"];
                    if (isset($user_all_records[$uniKey])) {
                        $rmsr = $user_all_records[$uniKey];
                    } else {
                        $rmsr = new UserMusicDifficultyClearCount;
                        $rmsr->userId = $userId;
                        $rmsr->musicDifficultyType = $uniKey;
                    }
                    if ($rmsr->liveClear != $userMusicDifficultyClearCount["liveClear"] || $rmsr->fullCombo != $userMusicDifficultyClearCount["fullCombo"] || $rmsr->allPerfect != $userMusicDifficultyClearCount["allPerfect"]) {
                        $notiMasterV2[] = [
                            'd' => $uniKey,
                            'cl1' => $rmsr->liveClear,
                            'cl2' => $userMusicDifficultyClearCount["liveClear"],
                            'fc1' => $rmsr->fullCombo,
                            'fc2' => $userMusicDifficultyClearCount["fullCombo"],
                            'ap1' => $rmsr->allPerfect,
                            'ap2' => $userMusicDifficultyClearCount["allPerfect"],
                        ];
                        $rmsr->liveClear = $userMusicDifficultyClearCount["liveClear"];
                        $rmsr->fullCombo = $userMusicDifficultyClearCount["fullCombo"];
                        $rmsr->allPerfect = $userMusicDifficultyClearCount["allPerfect"];
                        $rmsr->save();
                    }
                }
            }

            if ($notiMasterV2) {
                // CLEAR COUNT PUSH
                $text = "[{$userName}] 譜面成績更新";
                $icon_url = base_url() . "/db/pjsk/images/ab/character/member_cutout/res017_no005/normal.png";
                $COVER_URL = null;
                $fields = [];
                if (isset($this->data['userDeck']['leader'])) {
                    $leader_id = $this->data['userDeck']['leader'];
                    foreach ($this->data['userCards'] as $_user_card) {
                        if ($_user_card['cardId'] == $leader_id) {
                            $cardData = SekaiHelper::GetCardByCardId($_user_card['cardId']);
                            if ($cardData) {
                                $card_img_name = $_user_card['specialTrainingStatus'] == 'done' ? "after_training" : "normal";
                                $icon_url = base_url() . '/db/pjsk/images/ab/character/member_cutout/' . $cardData['assetbundleName'] . "/{$card_img_name}.png";
                            }
                        }
                    }
                }
                foreach ($notiMasterV2 as $ni => $nm) {
                    $em = [
                        'clear' => 'Clear',
                        'full_combo' => '<:pjsr_fc_0_0:1137131733750399062><:pjsr_fc_1_0:1137131735541354526><:pjsr_fc_2_0:1137131738733228092><:pjsr_fc_3_0:1137131742063505539><:pjsr_fc_4_0:1137131745376997449>',
                        'full_perfect' => '<:pjsr_ap_0_0:1137132338694848543><:pjsr_ap_1_0:1137132340787814440><:pjsr_ap_2_0:1137132343904174231><:pjsr_ap_3_0:1137132345841942598><:pjsr_ap_4_0:1137132348606005338><:pjsr_ap_5_0:1137132335763042324>',

                        'easy' => "<:pjsr_difficulty_easy:1137133572352917514>",
                        'normal' => "<:pjsr_difficulty_normal:1137133582431834172>",
                        'hard' => "<:pjsr_difficulty_hard:1137133577750990890>",
                        'expert' => "<:pjsr_difficulty_expert:1137133575926448289>",
                        'master' => "<:pjsr_difficulty_master:1137133580653436940>",
                        'append' => "APPEND",

                        'new_record' => "<:pjsr_nr_0_0:1137139091985670295><:pjsr_nr_1_0:1137139094753906838><:pjsr_nr_2_0:1137139096263856168>",
                    ];
                    $ap_diff = $nm['ap2'] - $nm['ap1'];
                    $fc_diff = $nm['fc2'] - $nm['fc1'];
                    $cl_diff = $nm['cl2'] - $nm['cl1'];
                    foreach ([&$ap_diff, &$fc_diff, &$cl_diff] as &$itme) {
                        if ($itme == 0) {
                            $itme = '';
                        } elseif ($itme > 0) {
                            $itme = "`(+{$itme})`";
                        } elseif ($itme < 0) {
                            $itme = "`({$itme})`";
                        }
                    }
                    $fields[] = [
                        'name' => "▸ {$em[$nm['d']]}",
                        "value" => "AP **{$nm['ap2']} {$ap_diff}** ● FC **{$nm['fc2']} {$fc_diff}** ● NC **{$nm['cl2']} {$cl_diff}**",
                        "inline" => false,
                    ];
                }
                if ($userId) {
                    $clearProgress = SekaiHelper::GetUserMusicDifficultyClearCount($userId);
                    $ap_diff = $clearProgress['ap'] - $clearProgress_old['ap'];
                    $fc_diff = $clearProgress['fc'] - $clearProgress_old['fc'];
                    $cl_diff = $clearProgress['cl'] - $clearProgress_old['cl'];
                    if ($ap_diff != 0) {
                        $COVER_URL = SekaiHelper::GetUserProflieImage($this->data, $clearProgress);
                        if ($COVER_URL != null) {
                            $COVER_URL = ["url" => $COVER_URL];
                        }
                    }
                    foreach ([&$ap_diff, &$fc_diff, &$cl_diff] as &$itme) {
                        if ($itme == 0) {
                            $itme = '';
                        } elseif ($itme > 0) {
                            $itme = "`(+{$itme})`";
                        } elseif ($itme < 0) {
                            $itme = "`({$itme})`";
                        }
                    }

                    $fields[] = [
                        'name' => "譜面進度",
                        "value" => "AP **{$clearProgress['ap']} {$ap_diff}** ● FC **{$clearProgress['fc']} {$fc_diff}** ● NC **{$clearProgress['cl']} {$cl_diff}**",
                        "inline" => false,
                    ];
                }

                $SUBS = Subscription::where([
                    'otype' => 3,
                    'otarget' => $userId,
                ])->get();
                $mqtt = MQTT::connection();
                foreach ($SUBS as $_SUB_DATA) {
                    $mqtt->publish("gw-web/DearSakura", json_encode([
                        'name' => $text,
                        'to' => $_SUB_DATA->ofrom,
                        'fields' => $fields,
                        'icon_url' => $icon_url,
                        "image" => $COVER_URL,
                        "footer" => [
                            "text" => "Player Track | 世界計畫繽紛舞台！feat. 初音未來",
                            "icon_url" => base_url() . "/db/pjsk/images/ab/character/member_cutout/res017_no005/normal.png",
                        ],
                        "color" => hexdec("bed77d"),
                        "author_url" => base_url() . "/db/pjsk/player/{$userId}",
                        "sub_id" => $_SUB_DATA->id,
                    ]));
                }
                $mqtt->disconnect();
            }
        }
        if (isset($this->data['userMusicResults'])) {
            $dbr = PlayerMusicResults::where([
                'userId' => $userId,
            ]);
            $__user_all_records = PlayerMusicResults::where([
                'userId' => $userId,
            ])->get();
            $user_all_records = $__user_all_records->keyBy(function ($item) {
                return $item['musicId'] . '-' . $item['musicDifficulty'] . '-' . $item['playType'];
            });
            $user_master_records_by_mid = $__user_all_records->filter(function ($value, $key) {
                return $value->fullComboFlg == 1 || $value->fullPerfectFlg == 1;
            })->keyBy(function ($item) {
                return $item['musicId'] . '-' . $item['musicDifficulty'];
            });
            $basePP = 0;
            $clearProgress_old = SekaiHelper::GetUserClearProgress($userId);
            $isFirstInit = $__user_all_records->count() == 0;
            $bestScores = []; // 取前30難度
            $diff_pp = [
                'master' => 1,
                'expert' => 0.8,
                'hard' => 0.5,
                'easy' => 0.2,
            ];
            $res_pp = [
                'ap' => 1,
                'fc' => 0.7,
                'nc' => 0.3,
            ];
            $musicDiffCache = [];
            $notiMaster = [];
            foreach ($this->data['userMusicResults'] as $userMusicResult) {
                $query_key = ['userId', 'musicId', 'musicDifficulty'];
                $query = [
                    'userId', 'musicId', 'musicDifficulty', 'playType', 'playResult', 'highScore', 'fullComboFlg', 'fullPerfectFlg', 'mvpCount', 'superStarCount', 'createdAt', 'updatedAt',
                ];
                $query_data = [
                    'userId' => $userId,
                    'musicId' => $userMusicResult['musicId'],
                    'musicDifficulty' => $userMusicResult['musicDifficulty'],
                    'playType' => $userMusicResult['playType'],
                ];
                $musicId = $userMusicResult['musicId'];
                $musicDifficulty = $userMusicResult['musicDifficulty'];
                if (!isset($musicDiffCache[$musicId])) {
                    $musicDiffCache[$musicId] = SekaiHelper::getMusicPlayLvAndNoteCount($musicId);
                }
                if (isset($musicDiffCache[$musicId][$musicDifficulty])) {
                    $musicDiffInfo = $musicDiffCache[$musicId][$musicDifficulty];
                    // $playLevel = $musicDiffInfo['playLevel'];
                    $playLevel = $musicDiffInfo['playLevel'] / 42;
                    $noteCount = $musicDiffInfo['noteCount'];
                    $clearFlg = $userMusicResult['fullPerfectFlg'] ? 'ap' : ($userMusicResult['fullComboFlg'] ? 'fc' : 'nc');
                    $DP = (isset($diff_pp[$musicDifficulty]) ? $diff_pp[$musicDifficulty] : 0.1) * $playLevel;
                    $NP = (isset($res_pp[$clearFlg]) ? $res_pp[$clearFlg] : 0.1);
                    if ($noteCount > 3939) {
                        $NP *= 2;
                    } else if ($noteCount >= 3339) {
                        $NP *= 1.6;
                    } else if ($noteCount >= 2339) {
                        $NP *= 1.3;
                    } else if ($noteCount >= 1339) {
                        $NP *= 1.2;
                    } else if ($noteCount >= 939) {
                        $NP *= 1.1;
                    } else {
                        $NP *= 0.8;
                    }
                    $PP = $DP * $NP;
                    if ($PP <= 0) {
                        $PP = 0.001;
                    }

                    if (count($bestScores) < 30) {
                        $bestScores[] = $PP;
                    } else {
                        $mPP = min($bestScores);
                        if ($PP > $mPP) {
                            sort($bestScores);
                            array_shift($bestScores);
                            $bestScores[] = $PP;
                        }
                    }
                }
                $uniKey = $userMusicResult['musicId'] . '-' . $userMusicResult['musicDifficulty'] . '-' . $userMusicResult['playType'];
                $uniKey2 = $userMusicResult['musicId'] . '-' . $userMusicResult['musicDifficulty'];
                if (isset($user_all_records[$uniKey])) {
                    $old_highScore = $user_all_records[$uniKey]->value('highScore');
                    if (isset($user_master_records_by_mid[$uniKey2])) {
                        // 有ap/fc紀錄
                        $old_playResult = $user_master_records_by_mid[$uniKey2]->value('playResult');
                        if ($old_playResult != $userMusicResult['playResult']) {
                            if ($userMusicResult['playResult'] != "clear" && $old_playResult != "full_perfect") {
                                $notiMaster[] = [
                                    'i' => $userMusicResult['musicId'],
                                    'd' => $userMusicResult['musicDifficulty'],
                                    'r' => $old_playResult,
                                    'r2' => $userMusicResult['playResult'],
                                    's' => $userMusicResult['highScore'],
                                ];
                            }
                        }
                    } else {
                        // 無ap/fc紀錄
                        $old_playResult = $user_all_records[$uniKey]->value('playResult');
                        if ($old_playResult != $userMusicResult['playResult']) {
                            if ($userMusicResult['playResult'] != "clear" && $old_playResult != "full_perfect") {
                                $notiMaster[] = [
                                    'i' => $userMusicResult['musicId'],
                                    'd' => $userMusicResult['musicDifficulty'],
                                    'r' => $old_playResult,
                                    'r2' => $userMusicResult['playResult'],
                                    's' => $userMusicResult['highScore'],
                                ];
                            }
                        }
                    }
                    if ($userMusicResult['highScore'] == $old_highScore) {
                        continue;
                    }

                    $user_all_records[$uniKey]->update([
                        'playResult' => $userMusicResult['playResult'],
                        'highScore' => $userMusicResult['highScore'],
                        'fullComboFlg' => $userMusicResult['fullComboFlg'],
                        'fullPerfectFlg' => $userMusicResult['fullPerfectFlg'],
                        'mvpCount' => $userMusicResult['mvpCount'],
                        'superStarCount' => $userMusicResult['superStarCount'],
                        // 'createdAt' => \Carbon\Carbon::createFromTimestampMs($userMusicResult['createdAt'], "Asia/Taipei"),
                        // 'updatedAt' => \Carbon\Carbon::createFromTimestampMs($userMusicResult['updatedAt'], "Asia/Taipei")
                        // 'createdAt' => \Carbon\Carbon::Now("Asia/Taipei"),
                        'updatedAt' => \Carbon\Carbon::Now("Asia/Taipei"),
                    ]);
                } else {
                    $db = $dbr->where($query_data);
                    $db->insert([
                        'userId' => $userId,
                        'musicId' => $userMusicResult['musicId'],
                        'musicDifficulty' => $userMusicResult['musicDifficulty'],
                        'playType' => $userMusicResult['playType'],
                        'playResult' => $userMusicResult['playResult'],
                        'highScore' => $userMusicResult['highScore'],
                        'fullComboFlg' => $userMusicResult['fullComboFlg'],
                        'fullPerfectFlg' => $userMusicResult['fullPerfectFlg'],
                        'mvpCount' => $userMusicResult['mvpCount'],
                        'superStarCount' => $userMusicResult['superStarCount'],
                        // 'createdAt' => \Carbon\Carbon::createFromTimestampMs($userMusicResult['createdAt'], "Asia/Taipei"),
                        // 'updatedAt' => \Carbon\Carbon::createFromTimestampMs($userMusicResult['updatedAt'], "Asia/Taipei")
                        'createdAt' => \Carbon\Carbon::Now("Asia/Taipei"),
                        'updatedAt' => \Carbon\Carbon::Now("Asia/Taipei"),
                    ]);

                    if ($userMusicResult['playResult'] != "clear" && count($notiMaster) < 10 && !$isFirstInit) {
                        if (isset($user_master_records_by_mid[$uniKey2])) {
                            $old_playResult = $user_master_records_by_mid[$uniKey2]->value('playResult');
                            // PushDC::dispatchNow("有紀錄v2: {$old_playResult}\n".json_encode($userMusicResult));
                            if ($old_playResult != $userMusicResult['playResult'] && $userMusicResult['playResult'] != "clear" && $old_playResult != "full_perfect") {
                                $notiMaster[] = [
                                    'i' => $userMusicResult['musicId'],
                                    'd' => $userMusicResult['musicDifficulty'],
                                    'r' => $old_playResult,
                                    'r2' => $userMusicResult['playResult'],
                                    's' => $userMusicResult['highScore'],
                                ];
                            }
                        } else {
                            $notiMaster[] = [
                                'i' => $userMusicResult['musicId'],
                                'd' => $userMusicResult['musicDifficulty'],
                                'r' => null,
                                'r2' => $userMusicResult['playResult'],
                                's' => $userMusicResult['highScore'],
                            ];
                        }
                    }
                }
                $userMusicResults++;
            }

            if (count($bestScores) > 0) {
                $tPP = array_sum($bestScores) / 30;
                if ($tPP <= 0) {
                    $tPP = 0.01;
                }

                $dbr = PlayerPps::where([
                    'userId' => $userId,
                ]);
                if ($dbr->exists()) {
                    $dbr->update([
                        'pp' => $tPP,
                        'updatedAt' => \Carbon\Carbon::Now("Asia/Taipei"),
                    ]);
                } else {
                    $dbr->insert([
                        'userId' => $userId,
                        'pp' => $tPP,
                        'createdAt' => \Carbon\Carbon::Now("Asia/Taipei"),
                        'updatedAt' => \Carbon\Carbon::Now("Asia/Taipei"),
                    ]);
                }
            }

            if ($notiMaster) {
                // SCORE PUSH
                $mqtt = MQTT::connection();
                $text = "[{$userName}] 譜面成績更新";
                $icon_url = base_url() . "/db/pjsk/images/ab/character/member_cutout/res017_no005/normal.png";
                $COVER_URL = null;
                $fields = [];
                if (isset($this->data['userDecks'][0]['leader'])) {
                    $leader_id = $this->data['userDecks'][0]['leader'];
                    foreach ($this->data['userCards'] as $_user_card) {
                        if ($_user_card['cardId'] == $leader_id) {
                            $cardData = SekaiHelper::GetCardByCardId($_user_card['cardId']);
                            if ($cardData) {
                                $card_img_name = $_user_card['specialTrainingStatus'] == 'done' ? "after_training" : "normal";
                                $icon_url = base_url() . '/db/pjsk/images/ab/character/member_cutout/' . $cardData['assetbundleName'] . "/{$card_img_name}.png";
                            }
                        }
                    }
                }
                foreach ($notiMaster as $ni => $nm) {
                    if ($ni > 0 && $ni % 5 == 0) {
                        $mqtt->publish("gw-web/DearSakura", json_encode([
                            'name' => $text,
                            'to' => '1121971050721333290',
                            'fields' => $fields,
                            'icon_url' => $icon_url,
                            "footer" => [
                                "text" => "Player Track | 世界計畫繽紛舞台！feat. 初音未來",
                                "icon_url" => base_url() . "/db/pjsk/images/ab/character/member_cutout/res017_no005/normal.png",
                            ],
                            "color" => hexdec("bed77d"),
                            "author_url" => base_url() . "/db/pjsk/player/{$userId}",
                        ]));
                        $fields = [];
                    }
                    $em = [
                        'clear' => 'Clear',
                        'full_combo' => '<:pjsr_fc_0_0:1137131733750399062><:pjsr_fc_1_0:1137131735541354526><:pjsr_fc_2_0:1137131738733228092><:pjsr_fc_3_0:1137131742063505539><:pjsr_fc_4_0:1137131745376997449>',
                        'full_perfect' => '<:pjsr_ap_0_0:1137132338694848543><:pjsr_ap_1_0:1137132340787814440><:pjsr_ap_2_0:1137132343904174231><:pjsr_ap_3_0:1137132345841942598><:pjsr_ap_4_0:1137132348606005338><:pjsr_ap_5_0:1137132335763042324>',

                        'easy' => "<:pjsr_difficulty_easy:1137133572352917514>",
                        'normal' => "<:pjsr_difficulty_normal:1137133582431834172>",
                        'hard' => "<:pjsr_difficulty_hard:1137133577750990890>",
                        'expert' => "<:pjsr_difficulty_expert:1137133575926448289>",
                        'master' => "<:pjsr_difficulty_master:1137133580653436940>",

                        'new_record' => "<:pjsr_nr_0_0:1137139091985670295><:pjsr_nr_1_0:1137139094753906838><:pjsr_nr_2_0:1137139096263856168>",
                    ];
                    $mdata = SekaiHelper::GetMusicDataById($nm['i']);
                    $ddata = SekaiHelper::getMusicPlayLvAndNoteCount($nm['i']);
                    $_title = ($nm['r'] == null ? $em['new_record'] : '') . "[**__{$mdata['title']}__**](" . base_url() . "/db/pjsk/music/list)";
                    $fields[] = [
                        'name' => "",
                        "value" => $_title,
                        "inline" => false,
                    ];
                    $fields[] = [
                        'name' => "",
                        "value" => "▸ {$em[$nm['d']]}  {$em[$nm['r2']]}",
                        "inline" => true,
                    ];
                    $fields[] = [
                        'name' => "",
                        "value" => "**{$nm['s']}**",
                        "inline" => true,
                    ];
                    $fields[] = [
                        'name' => "",
                        "value" => "▸ **Lv.{$ddata[$nm['d']]['playLevel']}  x{$ddata[$nm['d']]['noteCount']}**",
                        "inline" => false,
                    ];
                }
                if ($userId) {
                    $clearProgress = SekaiHelper::GetUserClearProgress($userId);
                    $ap_diff = $clearProgress['ap'] - $clearProgress_old['ap'];
                    $fc_diff = $clearProgress['fc'] - $clearProgress_old['fc'];
                    $cl_diff = $clearProgress['cl'] - $clearProgress_old['cl'];
                    foreach ([&$ap_diff, &$fc_diff, &$cl_diff] as &$itme) {
                        if ($itme == 0) {
                            $itme = '';
                        } elseif ($itme > 0) {
                            $itme = "`(+{$itme})`";
                        } elseif ($itme < 0) {
                            $itme = "`({$itme})`";
                        }
                    }
                    $fields[] = [
                        'name' => "譜面進度",
                        "value" => "AP **{$clearProgress['ap']} {$ap_diff}** ● FC **{$clearProgress['fc']} {$fc_diff}** ● NC **{$clearProgress['cl']} {$cl_diff}**",
                        "inline" => false,
                    ];
                }
                $mqtt->publish("gw-web/DearSakura", json_encode([
                    'name' => $text,
                    'to' => '1121971050721333290',
                    'fields' => $fields,
                    'icon_url' => $icon_url,
                    "footer" => [
                        "text" => "Player Track | 世界計畫繽紛舞台！feat. 初音未來",
                        "icon_url" => base_url() . "/db/pjsk/images/ab/character/member_cutout/res017_no005/normal.png",
                    ],
                    "color" => hexdec("bed77d"),
                    "author_url" => base_url() . "/db/pjsk/player/{$userId}",
                ]));

                $SUBS = Subscription::where([
                    'otype' => 3,
                ])->get()->groupBy('otarget');
                if (isset($SUBS[$userId])) {
                    foreach ($SUBS[$userId] as $_SUB_DATA) {
                        $mqtt->publish("gw-web/DearSakura", json_encode([
                            'name' => $text,
                            'to' => $_SUB_DATA->ofrom,
                            'fields' => $fields,
                            'icon_url' => $icon_url,
                            "footer" => [
                                "text" => "Player Track | 世界計畫繽紛舞台！feat. 初音未來",
                                "icon_url" => base_url() . "/db/pjsk/images/ab/character/member_cutout/res017_no005/normal.png",
                            ],
                            "color" => hexdec("bed77d"),
                            "author_url" => base_url() . "/db/pjsk/player/{$userId}",
                            "sub_id" => $_SUB_DATA->id,
                        ]));
                    }
                }
                $mqtt->disconnect();
            }
        }

        $player_data = PlayerData::where("userId", $userId)->first();
        if($player_data == null){
            $player_data = new PlayerData;
            $player_data->userId = $userId;
        }
        $_fields = ["user", "userProfile", "userDeck", "userCards", "userCharacters", "userChallengeLiveSoloResult", "userChallengeLiveSoloStages", "userMusicDifficultyClearCount", "userProfileHonors", "userHonors", "userBondsHonors", "userStoryFavorites", "userMultiLiveTopScoreCount", "totalPower", "userHonorMissions"];
        $_ignores = ["userConfig", "userCustomProfileCards"];
        foreach ($this->data as $_key => $_value) {
            if(in_array($_key, $_fields)){
                $player_data->{$_key} = $_value;
            }else{
                if(!in_array($_key, $_ignores)){
                    PushDC::dispatchSync("UpdatePlayerInfo for PlayerData: key {$_key} not found!!");
                }
            }
        }
        $player_data->save();
    }
}
