<?php

namespace App\Models\SINoALICE;

use App\Jobs\PushDC;
use App\Models\SINoALICE\Model;
use App\Models\Subscription;
use Illuminate\Support\Facades\Storage;
use PhpMqtt\Client\Facades\MQTT;

class Guild extends Model
{
    public static function getNowGuildEvent($region)
    {
        $data_path = "{$region}_db/guild_now_event.json";
        $data = [
            'lastUpdated' => 0,
            'nowEventId' => 0,
            'type' => 0,
        ];
        if (Storage::exists($data_path)) {
            $data = json_decode(Storage::get($data_path), true);
        }
        return $data;
    }

    public static function getGuildEventStatus($region)
    {
        $data_path = "{$region}_db/guild_event_status.json";
        $data = [];
        if (Storage::exists($data_path)) {
            $data = json_decode(Storage::get($data_path), true);
        }
        $checked = self::getData($region, "gvg_event", 60 * 30, true, false);
        if ($checked !== false) {
            Storage::put($data_path, $checked);
            $data = json_decode($checked, true);
        }
        return $data;
    }

    public static function getGuildEventStatusForCampaignId($region, $currentCampaignId)
    {
        $baseStatus = [
            "currentCampaignId" => $currentCampaignId,
            "beforeCampaignId" => null,
            "afterCampaignId" => null,
            "status" => -1,
        ];
        $cacheKey = "soa:guild-event-status:{$region}:{$currentCampaignId}";

        $stats = GvgRanking::where([
            'server' => AliceHelper::GetServerType($region),
        ])->select('gvgEventId')->distinct('gvgEventId');

        $stats2 = GvgUltimateBattle::where([
            'server' => AliceHelper::GetServerType($region),
            'gvgEventId' => $currentCampaignId,
        ]);
        return cache_remember_mutexed($cacheKey, 60 * 60, $baseStatus, function () use (&$baseStatus, $stats, $stats2, $currentCampaignId) {
            $all = [];
            foreach ($stats->get() as $row) {
                $all[] = $row->gvgEventId;
            };
            sort($all);
            $curr = array_search($currentCampaignId, $all);
            if ($curr !== false) {
                $baseStatus["status"] = $stats2->exists() ? 1 : 0;
                if (isset($all[$curr + 1])) {
                    $baseStatus["afterCampaignId"] = $all[$curr + 1];
                }
                if (isset($all[$curr - 1])) {
                    $baseStatus["beforeCampaignId"] = $all[$curr - 1];
                }
            }
            return $baseStatus;
        });
        return $baseStatus;
    }

    public static function notifyGvgEntry($server, $gvgId, $startTime, $endTime)
    {
        $data_path = "setting/notify_gvg_entry.json";
        $gvg_unit_id = "{$server}_{$gvgId}";
        $data = [];
        $isInAdvance = false;
        if (time() < $startTime) {
            $isInAdvance = true;
            $gvg_unit_id = "{$server}_{$gvgId}_A{$startTime}";
        }
        if (Storage::exists($data_path)) {
            $data = json_decode(Storage::get($data_path), true);
        }
        if (!isset($data[$gvg_unit_id])) {
            $data[$gvg_unit_id] = [];
        }

        $SINOALICE_DB = AliceHelper::GetAliceDB("notify");
        $sdb_query = $SINOALICE_DB->where([
            'notifyType' => 1,
            'server' => $server,
        ]);
        $all_discord_webhooks = $sdb_query->get();
        $success = [];
        $startTimeMarkdown = "<t:{$startTime}:R>";
        $endTimeMarkdown = "<t:{$endTime}:R>";
        $startTime = "<t:{$startTime}>";
        $endTime = "<t:{$endTime}>";
        $i18n_message = [
            0 => [
                "title" => "SINoALICE GvG Entry Notify",
                "description" => "目前已開放 第{$gvgId}屆大競技場 的報名作業, 請公會管理員盡快上線進行報名動作\n\n開始時間: {$startTime} | {$startTimeMarkdown}\n結束時間: {$endTime} | {$endTimeMarkdown}",
            ],
            1 => [
                "title" => "SINoALICE GvG Entry Notify",
                "description" => "第{$gvgId}回 アリーナの登録は現在開いています。ギルド管理者に登録を依頼してください\n\n開始時間: {$startTime} | {$startTimeMarkdown}\n終了時間: {$endTime} | {$endTimeMarkdown}",
            ],
            2 => [
                "title" => "SINoALICE GvG Entry Notify",
                "description" => "The registration for the {$gvgId}th GRAN COLOSSEUM is now open, please go to apply now\n\nStart.T: {$startTime} | {$startTimeMarkdown}\nEnd.T: {$endTime} | {$endTimeMarkdown}",
            ],
        ];
        if ($isInAdvance) {
            $i18n_message = [
                0 => [
                    "title" => "SINoALICE GvG Entry Notify",
                    "description" => "第{$gvgId}屆大競技場 的報名作業已更新, 請自行留意時間上線完成作業\n\n開始時間: {$startTime} | {$startTimeMarkdown}\n結束時間: {$endTime} | {$endTimeMarkdown}",
                ],
                1 => [
                    "title" => "SINoALICE GvG Entry Notify",
                    "description" => "第{$gvgId}回 アリーナの登録時刻が更新されましたので、ご注意ください\n\n開始時間: {$startTime} | {$startTimeMarkdown}\n終了時間: {$endTime} | {$endTimeMarkdown}",
                ],
                2 => [
                    "title" => "SINoALICE GvG Entry Notify",
                    "description" => "the {$gvgId}th GRAN COLOSSEUM registration time has been updated.\n\nStart.T: {$startTime} | {$startTimeMarkdown}\nEnd.T: {$endTime} | {$endTimeMarkdown}",
                ],
            ];
        }
        global $account;
        foreach ($all_discord_webhooks as $dw) {
            if (in_array($dw->id, $data[$gvg_unit_id])) {
                continue;
            }

            try {
                $account->pushDC(null, "SINoALICE Webhooks", [
                    [
                        "title" => $i18n_message[$server]['title'],
                        "type" => "rich",
                        "description" => $i18n_message[$server]['description'],
                        "timestamp" => date("c", strtotime("now")),
                        "color" => hexdec("ff66ab"),
                    ],
                ], $dw->url);
                $data[$gvg_unit_id][] = $dw->id;
                $success[] = $dw->id;
            } catch (\Throwable $th) {
                throw $th;
            }
        }
        if (count($success) > 0) {
            Storage::put($data_path, json_encode($data));
        }

        $SUBS = Subscription::where([
            'otype' => 2,
        ])->get();
        $mqtt = MQTT::connection();
        foreach ($SUBS as $sub) {
            try {
                if ($sub->otarget == $server) {
                    // MQTT PUSH
                    $push_unit_id = "DC-PUSH-{$sub->id}";
                    if (in_array($push_unit_id, $data[$gvg_unit_id])) {
                        continue;
                    }

                    $mqtt->publish("gw-web/DearSakura", json_encode([
                        'name' => $i18n_message[$server]['title'],
                        'to' => $sub->ofrom,
                        'text' => $i18n_message[$server]['description'],
                        "sub_id" => $sub->id,
                    ]));
                    $data[$gvg_unit_id][] = $push_unit_id;
                    $success[] = $push_unit_id;
                }
            } catch (\Throwable $th) {
                throw $th;
            }
        }
        if (count($success) > 0) {
            Storage::put($data_path, json_encode($data));
        }

        $mqtt->disconnect();
        return $success;
    }
}
