<?php

namespace App\Jobs\SINoALICE;

use App\Jobs\PushDC;
use App\Models\SINoALICE\AliceHelper;
use App\Models\SINoALICE\AliceModel;
use App\Models\SINoALICE\GvgRanking;
use App\Models\SINoALICE\GvgUltimateBattle;
use App\Models\SINoALICE\Webhook;
use App\Models\Subscription;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PhpMqtt\Client\Facades\MQTT;

class UpdateNowGuildEvent implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $region;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($region)
    {
        $this->region = $region;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $data_path = "{$this->region}_db/guild_now_event.json";
        $data = [
            'lastUpdated' => 0,
            'nowEventId' => 0,
            'type' => 0,
        ];
        if (Storage::exists($data_path)) {
            $data = json_decode(Storage::get($data_path), true);
        }
        if (time() + 60 * 15 >= $data['lastUpdated']) {
            $data['lastUpdated'] = time();
            Storage::put($data_path, json_encode(($data))); // pre update.
            $this->checkServerData();
            $db = AliceHelper::GetAliceDB('gvg_rankings');
            $db2 = AliceHelper::GetAliceDB('gvg_ultimate_battle');
            $select = [
                DB::raw('MAX(gvgEventId) as gvgEventId'),
            ];
            $n = $db->select($select)->where([
                'server' => AliceHelper::GetServerType($this->region),
            ])->first();
            $data['nowEventId'] = $n->gvgEventId;
            $data['type'] = 0;
            $m = $db2->select($select)->where([
                'server' => AliceHelper::GetServerType($this->region),
            ])->first();
            if ($m->gvgEventId >= $data['nowEventId']) {
                $data['type'] = 1;
            }
            Storage::put($data_path, json_encode(($data)));
        }
    }

    public function checkServerData($type = null)
    {
        $data_path = "{$this->region}_db/guild_event_ranking.json";
        $api_path = "getguildeventranking";
        if ($type == "normal") {
            $api_path .= "/normal";
        }
        $checked = AliceModel::getData($this->region, $api_path, 0, true, false);
        if ($checked !== false) {
            Storage::put($data_path, $checked);
            $data = json_decode($checked, true);

            if (!isset($data["type"])) {
                PushDC::dispatch("[UpdateNowGuildEvent] 沒有資料: {$checked}");
                return;
            }
            $mainEventId = null;
            $NORMAL_DB_KEYS = explode(", ", "id, gvgEventRankingDataId, guildDataId, gvgEventId, guildName, guildLevel, memberNum, guildMasterUserId, guildMasterName, guildMasterGvgCharacterMstId, guildCountryCode, point, winPoint, sourceCount, achievementCount, ranking, rankingInBattleTerm, isEntryUltimateBattle, rank, gvgTimeType, leagueId, region, server, createdTime, updatedTime, isDeleted");
            $MAIN_DB_KEYS = explode(", ", "id, gvgEventId, battleNum, gvgDataId, guildDataIdA, guildDataIdB, guildNameA, guildNameB, rankingA, rankingB, totalGuildPointA, totalGuildPointB, guildMasterUserIdA, guildMasterUserIdB, guildMasterNameA, guildMasterNameB, guildDataCountryCodeA, guildDataCountryCodeB, leagueId, region, server, createdTime, updatedTime, mainGroup");
            $EX_KEYS = [];
            $DATA_NUM = 0;

            // 新增至sql
            switch ($data["type"]) {
                case 'main':
                    $main_datas = null;
                    foreach ($data["data"] as $_leag) {
                        DB::transaction(function () use ($_leag, &$DATA_NUM, $MAIN_DB_KEYS, &$EX_KEYS, &$mainEventId, &$main_datas) {
                            foreach ($_leag as $_ranking) {
                                foreach (array_keys($_ranking) as $_dataKey) {
                                    if (!in_array($_dataKey, $MAIN_DB_KEYS)) {
                                        if (!in_array($_dataKey, $EX_KEYS)) {
                                            $EX_KEYS[] = $_dataKey;
                                            PushDC::dispatch("[UpdateNowGuildEvent] 預期外的Key: " . $_dataKey);
                                        }
                                    }
                                }
                                $dbc = GvgUltimateBattle::where([
                                    'gvgEventId' => $_ranking['gvgEventId'],
                                    'gvgDataId' => $_ranking['gvgDataId'],
                                    // 'mainGroup' => $_ranking['mainGroup'],
                                    'guildDataIdA' => $_ranking['guildDataIdA'],
                                    'guildDataIdB' => $_ranking['guildDataIdB'],
                                    'leagueId' => $_ranking['leagueId'],
                                    'region' => $_ranking['region'],
                                    'server' => AliceHelper::GetServerType($this->region),
                                ]);
                                $mainEventId = $_ranking['gvgEventId'];
                                if ($main_datas == null) {
                                    $main_datas = GvgUltimateBattle::where([
                                        'gvgEventId' => $_ranking['gvgEventId'],
                                        'region' => $_ranking['region'],
                                        'server' => AliceHelper::GetServerType($this->region),
                                    ])
                                        ->get()
                                        ->keyBy('guildDataIdA');
                                    $DATA_NUM = $main_datas->count();
                                }
                                $data_all = [
                                    'gvgEventId' => $_ranking['gvgEventId'],
                                    'battleNum' => $_ranking['battleNum'],
                                    'gvgDataId' => $_ranking['gvgDataId'],
                                    // 'mainGroup' => $_ranking['mainGroup'],
                                    'guildDataIdA' => $_ranking['guildDataIdA'],
                                    'guildDataIdB' => $_ranking['guildDataIdB'],
                                    'guildNameA' => $_ranking['guildNameA'],
                                    'guildNameB' => $_ranking['guildNameB'],
                                    'rankingA' => $_ranking['rankingA'],
                                    'rankingB' => $_ranking['rankingB'],
                                    'totalGuildPointA' => $_ranking['totalGuildPointA'],
                                    'totalGuildPointB' => $_ranking['totalGuildPointB'],
                                    'guildMasterUserIdA' => $_ranking['guildMasterUserIdA'],
                                    'guildMasterUserIdB' => $_ranking['guildMasterUserIdB'],
                                    'guildMasterNameA' => $_ranking['guildMasterNameA'],
                                    'guildMasterNameB' => $_ranking['guildMasterNameB'],
                                    'guildDataCountryCodeA' => -1,
                                    'guildDataCountryCodeB' => -1,
                                    'leagueId' => $_ranking['leagueId'],
                                    'region' => $_ranking['region'],
                                    'server' => AliceHelper::GetServerType($this->region),
                                    // 'createdTime' => \Carbon\Carbon::Now("Asia/Taipei"),
                                    'updatedTime' => \Carbon\Carbon::Now("Asia/Taipei"),
                                ];
                                if (isset($_ranking['mainGroup'])) {
                                    $data_all['mainGroup'] = $_ranking['mainGroup'];
                                }
                                if (isset($_ranking['guildDataCountryCodeA'])) {
                                    $data_all['guildDataCountryCodeA'] = $_ranking['guildDataCountryCodeA'];
                                    $data_all['guildDataCountryCodeB'] = $_ranking['guildDataCountryCodeB'];
                                }
                                if (!isset($main_datas[$_ranking['guildDataIdA']])) {
                                    $data_all['createdTime'] = \Carbon\Carbon::Now("Asia/Taipei");
                                    $dbc->insert($data_all);
                                } else {
                                    $main_datas[$_ranking['guildDataIdA']]->update($data_all);
                                }
                            }
                        });
                    }
                    $this->checkServerData("normal");
                    break;
                case 'normal':
                    $normal_datas = null;
                    $dc_push_urls = [];
                    $whs = Webhook::where([
                        'server' => AliceHelper::GetServerType($this->region),
                    ])
                        ->get();
                    foreach ($whs as $wh) {
                        if (!isset($dc_push_urls[$wh->gid])) {
                            $dc_push_urls[$wh->gid] = [];
                        }

                        $dc_push_urls[$wh->gid][] = $wh->url;
                    }

                    $SUBS = Subscription::where([
                        'otype' => 1,
                    ])->get()->groupBy('otarget');
                    $checked_GIDS = [];
                    foreach ($data["data"] as $_leag) {
                        DB::transaction(function () use ($_leag, &$DATA_NUM, $NORMAL_DB_KEYS, &$EX_KEYS, &$mainEventId, &$normal_datas, $dc_push_urls, $SUBS, &$checked_GIDS) {
                            $dc_push_pts = [];
                            $old_points = [];
                            $new_points = [];
                            foreach ($_leag as $_ranking) {
                                $SUB_UNIT_KEY = AliceHelper::GetServerType($this->region) . "-" . $_ranking['guildDataId'];
                                foreach (array_keys($_ranking) as $_dataKey) {
                                    if (!in_array($_dataKey, $NORMAL_DB_KEYS)) {
                                        if (!in_array($_dataKey, $EX_KEYS)) {
                                            $EX_KEYS[] = $_dataKey;
                                            PushDC::dispatch("[UpdateNowGuildEvent] 預期外的Key(N): " . $_dataKey);
                                        }
                                    }
                                }
                                $dbc = GvgRanking::where([
                                    'gvgEventRankingDataId' => $_ranking['gvgEventRankingDataId'],
                                    'guildDataId' => $_ranking['guildDataId'],
                                    'gvgEventId' => $_ranking['gvgEventId'],
                                    'leagueId' => $_ranking['leagueId'],
                                    'region' => $_ranking['region'],
                                    'server' => AliceHelper::GetServerType($this->region),
                                ]);
                                $mainEventId = $_ranking['gvgEventId'];
                                if ($normal_datas == null) {
                                    $normal_datas = GvgRanking::withTrashed()->where([
                                        'gvgEventId' => $_ranking['gvgEventId'],
                                        'region' => $_ranking['region'],
                                        'server' => AliceHelper::GetServerType($this->region),
                                    ])
                                        ->get()
                                        ->keyBy('guildDataId');
                                    $DATA_NUM = $normal_datas->count();
                                }
                                if (count($old_points) === 0) {
                                    foreach ($normal_datas as $_ => $ndata) {
                                        if ($ndata->leagueId != $_ranking['leagueId']) {
                                            continue;
                                        }

                                        $old_points[] = $ndata->point;
                                    }
                                }
                                $data_all = [
                                    'gvgEventRankingDataId' => $_ranking['gvgEventRankingDataId'],
                                    'guildDataId' => $_ranking['guildDataId'],
                                    'gvgEventId' => $_ranking['gvgEventId'],
                                    'guildName' => $_ranking['guildName'],
                                    'guildLevel' => $_ranking['guildLevel'],
                                    'memberNum' => $_ranking['memberNum'],
                                    'guildMasterUserId' => $_ranking['guildMasterUserId'],
                                    'guildMasterName' => $_ranking['guildMasterName'],
                                    'guildMasterGvgCharacterMstId' => $_ranking['guildMasterGvgCharacterMstId'],
                                    'guildCountryCode' => -1,
                                    'point' => $_ranking['point'],
                                    'winPoint' => $_ranking['winPoint'],
                                    'sourceCount' => $_ranking['sourceCount'],
                                    'achievementCount' => $_ranking['achievementCount'],
                                    'ranking' => $_ranking['ranking'],
                                    'rankingInBattleTerm' => $_ranking['rankingInBattleTerm'],
                                    'isEntryUltimateBattle' => $_ranking['isEntryUltimateBattle'],
                                    'rank' => $_ranking['rank'],
                                    'gvgTimeType' => $_ranking['gvgTimeType'],
                                    'isDeleted' => (int) $_ranking['isDeleted'],
                                    'leagueId' => $_ranking['leagueId'],
                                    'region' => $_ranking['region'],
                                    'server' => AliceHelper::GetServerType($this->region),
                                    // 'createdTime' => \Carbon\Carbon::Now("Asia/Taipei"),
                                    'updatedTime' => \Carbon\Carbon::Now("Asia/Taipei"),
                                ];
                                $new_points[] = $data_all['point'];
                                if (isset($_ranking['guildCountryCode'])) {
                                    $data_all['guildCountryCode'] = $_ranking['guildCountryCode'];
                                }
                                if (!isset($normal_datas[$_ranking['guildDataId']])) {
                                    $data_all['createdTime'] = \Carbon\Carbon::Now("Asia/Taipei");
                                    $dbc->insert($data_all);
                                } else {
                                    if (isset($dc_push_urls[$_ranking['guildDataId']]) || isset($SUBS[$SUB_UNIT_KEY])) {
                                        $dc_push_pts[$_ranking['guildDataId']] = [$normal_datas[$_ranking['guildDataId']]->point, $data_all['point'], $data_all['guildName'], $data_all['leagueId']];
                                    }
                                    $normal_datas[$_ranking['guildDataId']]->update($data_all);
                                    if ($normal_datas[$_ranking['guildDataId']]->trashed()) {
                                        PushDC::dispatch("已被刪除的資料: {$_ranking['guildDataId']}, {$_ranking['region']}");
                                        $normal_datas[$_ranking['guildDataId']]->restore();
                                    }
                                }
                                $checked_GIDS[] = $_ranking['guildDataId'];
                            }

                            try {
                                // 檢查點數通知排名變化
                                rsort($old_points);
                                rsort($new_points);
                                global $account;
                                $mqtt = MQTT::connection();
                                foreach ($dc_push_pts as $guildDataId => $points) {
                                    $SUB_UNIT_KEY = AliceHelper::GetServerType($this->region) . "-" . $guildDataId;
                                    $old_rank = array_search($points[0], $old_points) + 1;
                                    $new_rank = array_search($points[1], $new_points) + 1;
                                    $rank_diff = -($new_rank - $old_rank);
                                    if ($rank_diff === 0) {
                                        continue;
                                    }

                                    if (isset($dc_push_urls[$guildDataId])) {
                                        // DC PUSH
                                        foreach ($dc_push_urls[$guildDataId] as $push_url) {
                                            $account->pushDC(null, $username = "死亡愛麗絲 大競技場排名", [
                                                [
                                                    "title" => "[" . strtoupper($this->region) . "]公會 " . $points[2] . "[{$points[3]}]",
                                                    "type" => "rich",
                                                    "description" => "排名從 {$old_rank} -> {$new_rank} (" . ($rank_diff >= 0 ? '+' . $rank_diff : $rank_diff) . ")",
                                                    "timestamp" => date("c", strtotime("now")),
                                                    "color" => hexdec("ff66ab"),
                                                ],
                                            ], $push_url);
                                        }
                                    }
                                    if (isset($SUBS[$SUB_UNIT_KEY])) {
                                        // MQTT PUSH
                                        foreach ($SUBS[$SUB_UNIT_KEY] as $_SUB_DATA) {
                                            $mqtt->publish("gw-web/DearSakura", json_encode([
                                                'name' => "SINoALICE GvG Ranking Track",
                                                'to' => $_SUB_DATA->ofrom,
                                                'text' => "[" . strtoupper($this->region) . "]公會 " . $points[2] . "[{$points[3]}]" . "\n\n排名從 #{$old_rank} → #{$new_rank} (" . ($rank_diff >= 0 ? '+' . $rank_diff : $rank_diff) . ")",
                                                'color' => hexdec("547de5"),
                                                'sub_id' => $_SUB_DATA->id,
                                            ]));
                                        }
                                    }
                                }
                                $mqtt->disconnect();
                            } catch (\Throwable$th) {
                                PushDC::dispatch("[UpdateNowGuildEvent][{$this->region}] err: {$th})");
                            }
                        });
                    }

                    if ($normal_datas) {
                        foreach ($normal_datas->keys()->all() as $gid) {
                            if ($normal_datas[$gid]->trashed() || in_array($gid, $checked_GIDS)) {
                                unset($normal_datas[$gid]);
                            }
                        }
                        if (count($normal_datas) > 0) {
                            $old_gids = array_keys($normal_datas->all());
                            PushDC::dispatch("[UpdateNowGuildEvent][{$this->region}] 擁有多餘資料: " . json_encode($old_gids));
                            foreach ($old_gids as $old_gid) {
                                $normal_datas[$old_gid]->delete();
                            }
                        }
                    }
                    break;
                case 'close':
                    break;
                default:
                    PushDC::dispatch("[UpdateNowGuildEvent][{$this->region}] 未知的Type: {$data['type']}");
                    break;
            }
        }
    }
}
