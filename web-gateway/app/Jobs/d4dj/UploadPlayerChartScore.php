<?php

namespace App\Jobs\d4dj;

use App\Jobs\PushDC;
use App\Models\D4DJ\D4Helpers;
use App\Models\D4DJ\PlayerCharts;
use App\Models\Subscription;
use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use PhpMqtt\Client\Facades\MQTT;

class UploadPlayerChartScore implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 1;
    public $maxTries = 1;
    public $timeout = 300;

    private $userId;
    private $region;
    private $data;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($userId, $region, $data)
    {
        $this->userId = $userId;
        $this->region = $region;
        $this->data = $data;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $data2 = $this->data;
        $displayName = '(Unknower)';
        $ProfileCard = [];
        try {
            if (isset($data2['Profile']['Nickname'])) {
                $displayName = $data2['Profile']['Nickname'];
                if (mb_strlen($displayName) > 20) {
                    $displayName = mb_substr($displayName, 0, 20);
                }
            }
            if (isset($data2['Profile']['ProfileCard'])) {
                $ProfileCard = $data2['Profile']['ProfileCard'];
            }
            $db = D4Helpers::GetData4MySQL('player_charts');
            $query_data = [
                'userId' => $this->userId,
                'region' => $this->region,
            ];
            $__user_all_records = PlayerCharts::where($query_data)->get();
            $user_all_records = $__user_all_records->keyBy('chartId');
            $notiMaster = [];
            $UserMusicDifficultyClearCount = D4Helpers::GetUserMusicDifficultyClearCount($this->userId, $this->region);
            foreach ($data2['ChartClearInfos'] as $chartId => $ChartClearInfo) {
                $ClearInfo = D4Helpers::GetSerializationData('ClearInfo', $ChartClearInfo);
                if ($ClearInfo['ScoreRank'] == null || $ClearInfo['ClearRank'] == null) {
                    continue;
                }
                $db = D4Helpers::GetData4MySQL('player_charts');
                $query_data = [
                    'userId' => $this->userId,
                    'chartId' => (int) $chartId,
                    'region' => $this->region,
                ];
                $query_data2 = [
                    'userId' => $this->userId,
                    'chartId' => (int) $chartId,
                    'score' => $ClearInfo['Score'],
                    'maxCombo' => $ClearInfo['MaxCombo'],
                    'clearCount' => $ClearInfo['ClearCount'],
                    'soloScore' => $ClearInfo['SoloScore'],
                    'clearRank' => $ClearInfo['ClearRank'],
                    'technicalScore' => $ClearInfo['TechnicalScore'],
                    // 'updatedDete' => \Carbon\Carbon::now("Asia/Taipei"),
                    'region' => $this->region,
                    'displayName' => $displayName,
                ];
                $_notiMaster = [
                    'i' => (int) $chartId,
                    'c' => $ClearInfo['MaxCombo'],
                    'r' => null,
                    'new' => false,
                    's' => $ClearInfo['Score'],
                    'sr' => 'rank_' . $ClearInfo['ScoreRank'],
                    'cr' => 'rank_' . $ClearInfo['ComboRank'],
                ];
                if (!isset($user_all_records[$chartId])) {
                    $query_data2['updatedDete'] = \Carbon\Carbon::now("Asia/Taipei");
                    $db->insert($query_data2);
                    $_notiMaster['r'] = $ClearInfo['ClearRank'];
                    $_notiMaster['new'] = true;
                } else {
                    $dbr = $user_all_records[$chartId];
                    if ($ClearInfo['ClearRank'] > $dbr->clearRank) {
                        $_notiMaster['r'] = $dbr->clearRank;
                    }
                    $dbr->update($query_data2);
                }
                if ($_notiMaster['r'] != null) {
                    $notiMaster[] = $_notiMaster;
                }
            }

            if ($notiMaster) {
                // SCORE PUSH
                $SUBS = Subscription::where([
                    'otype' => 6,
                    'otarget' => $this->region . "-" . $this->userId,
                ])->get();
                $text = "[{$displayName}] 譜面成績更新";
                $icon_url = D4Helpers::IssueCardIconUrlByProfileCard($ProfileCard, D4Helpers::GetRegionByType($this->region));
                $fields = [];
                $UserMusicDifficultyClearCount2 = D4Helpers::GetUserMusicDifficultyClearCount($this->userId, $this->region);
                $em = [
                    'Normal' => '`Clear`',
                    'FullCombo' => '`Full Combo`',
                    'GreatFullCombo' => '`Great Full Combo`',
                    'PerfectFullCombo' => '`Perfect Full Combo`',

                    '1' => "<:DifficultyLabel_Easy_0:1175973763481882776><:DifficultyLabel_Easy_1:1175973766208167967><:DifficultyLabel_Easy_2:1175973761569259541>",
                    '2' => "<:DifficultyLabel_Normal_0:1175973863973199974><:DifficultyLabel_Normal_1:1175973866502369380><:DifficultyLabel_Normal_2:1175973862433902692>",
                    '3' => "<:DifficultyLabel_Hard_0:1175975753498767441><:DifficultyLabel_Hard_1:1175975749463851149><:DifficultyLabel_Hard_2:1175975750906687570>",
                    '4' => "<:DifficultyLabel_Expert_0:1175973944805818551><:DifficultyLabel_Expert_1:1175973940422774845><:DifficultyLabel_Expert_2:1175973942276669502>",
                    'master' => "<:pjsr_difficulty_master:1137133580653436940>",

                    'rank_0' => '<:ScoreRank_D:1175971744763346954>',
                    'rank_1' => '<:ScoreRank_C:1175971740975902801>',
                    'rank_2' => '<:ScoreRank_B:1175971738471903373>',
                    'rank_3' => '<:ScoreRank_A:1175971736940974110>',
                    'rank_4' => '<:ScoreRank_S:1175971746248147034>',
                    'rank_5' => '<:ScoreRank_SS:1175971749632950393>',

                    'new_record' => "<:pjsr_nr_0_0:1137139091985670295><:pjsr_nr_1_0:1137139094753906838><:pjsr_nr_2_0:1137139096263856168>",
                ];
                $MAX_COUNT = 4;
                $group_notiMaster = [];
                foreach ($notiMaster as $ni => $nm) {
                    $ser = D4Helpers::GetChartSerializationDataById($nm['i'], D4Helpers::GetRegionByType($this->region));
                    if ($ser == null) {
                        // mst還沒更新 先跳過處理
                        continue;
                    }
                    $mKey = $ser['MusicPrimaryKey'];
                    $nm['cd'] = $ser;
                    if (!isset($group_notiMaster[$mKey])) {
                        $group_notiMaster[$mKey] = [];
                    }
                    $group_notiMaster[$mKey][] = $nm;
                }
                $ni = 0;
                foreach ($group_notiMaster as $mKey => $nms) {
                    if ($ni > $MAX_COUNT) {
                        break;
                    }
                    $mdata = D4Helpers::GetMusicSerializationDataById($mKey, D4Helpers::GetRegionByType($this->region));
                    $music_name = "(nil)";
                    if($mdata != null){
                        $music_name = $mdata['name'];
                    }
                    $_title = "[**__{$music_name}__**](" . base_url() . "/db/d4dj/" . D4Helpers::GetRegionByType($this->region) . "/musics/{$mKey}/detail)";
                    $fields[] = [
                        'name' => "",
                        "value" => $_title,
                        "inline" => false,
                    ];
                    foreach ($nms as $nm) {
                        $chart_data = $nm['cd'];
                        $difficulty = $chart_data['difficulty'];
                        $level = $chart_data['level'];
                        $ClearRank = $nm['r'];
                        $ScoreRank = $nm['sr'];
                        $ComboRank = $nm['cr'];
                        if ($nm['r'] == 5) {
                            $ClearRank = 'PerfectFullCombo'; // PerfectFullCombo
                        } else if ($nm['r'] == 4) {
                            $ClearRank = 'GreatFullCombo'; // GreatFullCombo
                        } else if ($nm['r'] == 3) {
                            $ClearRank = 'FullCombo';
                        } else if ($nm['r'] == 1) {
                            $ClearRank = 'Normal';
                        } else {
                            continue;
                        }
                        $fields[] = [
                            'name' => "",
                            "value" => "▸ {$em[$difficulty]} {$em[$ClearRank]} **Lv.{$level} {$em[$ComboRank]} x{$nm['c']} {$em[$ScoreRank]} {$nm['s']}**",
                            "inline" => false,
                        ];
                    }

                    $ni++;
                }
                if ($fields) {
                    $content = "";
                    if ($UserMusicDifficultyClearCount['Rank'] > 0) {
                        $diff_rank = $UserMusicDifficultyClearCount2['Rank'] - $UserMusicDifficultyClearCount['Rank'];
                        $diff_PerfectFullCombo = $UserMusicDifficultyClearCount2['PerfectFullCombo'] - $UserMusicDifficultyClearCount['PerfectFullCombo'];
                        $diff_GreatFullCombo = $UserMusicDifficultyClearCount2['GreatFullCombo'] - $UserMusicDifficultyClearCount['GreatFullCombo'];
                        $diff_FullCombo = $UserMusicDifficultyClearCount2['FullCombo'] - $UserMusicDifficultyClearCount['FullCombo'];
                        $diff_Clear = $UserMusicDifficultyClearCount2['Clear'] - $UserMusicDifficultyClearCount['Clear'];
                        $diff_NotFullCombo = $UserMusicDifficultyClearCount2['NotFullCombo'] - $UserMusicDifficultyClearCount['NotFullCombo'];
                        if ($diff_rank > 0) {
                            # 23 -> 24 = 1
                            $diff_rank = " `(-{$diff_rank})`";
                        } else if ($diff_rank < 0) {
                            # 23 -> 21 = -2
                            $diff_rank = -$diff_rank;
                            $diff_rank = " `(+{$diff_rank})`";
                        } else {
                            $diff_rank = '';
                        }
                        foreach ([&$diff_PerfectFullCombo, &$diff_GreatFullCombo, &$diff_FullCombo, &$diff_Clear, &$diff_NotFullCombo] as &$diff_value) {
                            if ($diff_value > 0) {
                                $diff_value = " (+{$diff_value})";
                            } else if ($diff_value < 0) {
                                $diff_value = " ({$diff_value})";
                            } else {
                                $diff_value = '';
                            }
                        }

                        $content = "**[" . strtoupper(D4Helpers::GetRegionByType($this->region)) . "] D4DJ Chart Ranking #{$UserMusicDifficultyClearCount2['Rank']}{$diff_rank} for `{$displayName}`**\n```py\nPFC {$UserMusicDifficultyClearCount2['PerfectFullCombo']}{$diff_PerfectFullCombo} • GFC {$UserMusicDifficultyClearCount2['GreatFullCombo']}{$diff_GreatFullCombo}\nFC {$UserMusicDifficultyClearCount2['FullCombo']}{$diff_FullCombo} • Not FC {$UserMusicDifficultyClearCount2['NotFullCombo']}{$diff_NotFullCombo}\nJust Clear {$UserMusicDifficultyClearCount2['Clear']}{$diff_Clear}```";
                    }
                    $mqtt = MQTT::connection();
                    foreach ($SUBS as $_SUB_DATA) {
                        $mqtt->publish("gw-web/DearSakura", json_encode([
                            'content' => $content,
                            'name' => $text,
                            'to' => $_SUB_DATA->ofrom,
                            'fields' => $fields,
                            'icon_url' => $icon_url,
                            "footer" => [
                                "text" => "Track • Player Chart | D4DJ " . strtoupper(D4Helpers::GetRegionByType($this->region)),
                                "icon_url" => base_url() . "/db/d4dj/images/4tw/ab/card_icon/40220012.png",
                            ],
                            "color" => hexdec("DC9D00"),
                            "author_url" => base_url() . "/db/d4dj/" . D4Helpers::GetRegionByType($this->region) . "/player/u/{$this->userId}",
                            "sub_id" => $_SUB_DATA->id,
                        ]));
                    }
                    $mqtt->disconnect();
                }
            }
        } catch (Exception $e) {
            PushDC::dispatch("Upload {$this->userId}($this->region) Chart data got FAILED!")->onQueue('LOG');
            throw $e;

        }
    }

    public function failed(\Throwable$exception)
    {
        PushDC::dispatch("[ JOB ] UploadPlayerChartScore Error!\nTraget: {$this->userId}({$this->region})\n" . $exception);
    }
}
