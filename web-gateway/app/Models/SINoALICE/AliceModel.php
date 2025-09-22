<?php

namespace App\Models\SINoALICE;

use App\Models\SINoALICE\Model;
use Illuminate\Support\Facades\Storage;

class AliceModel extends Model
{
    public static $serverType = [
        'tw' => 0,
        'jp' => 1,
        'en' => 2,
    ];

    public static function CheckAndGetMsts(array $mstTables)
    {
        $region = request()->region;
        if ($region == 'en') {
            return;
        }

        // CheckMst::dispatch($region, $mstTables);

        $data = [];
        foreach ($mstTables as $tableName) {
            $unitname = "soa/{$region}/mst/{$tableName}.json";
            if (Storage::exists($unitname)) {
                $data[] = json_decode(Storage::get($unitname), true) ?? [];
            } else {
                $data[] = [];
            }
        }
        return $data;
    }

    public static function GetMstByIds(array $mstTableIds)
    {
        $region = request()->region;
        $data = [];
        foreach ($mstTableIds as $mstTableId) {
            $mst = MstTable::where('mstTableId', $mstTableId)
                ->select(['id'])
                ->orderBy('version', 'desc')
                ->first();
            if ($mst) {
                $data[] = MstTable::find($mst->id);;
            } else {
                $data[] = null;
            }
        }
        return $data;
    }

    public static function checkGuildEventStatus(string $region)
    {
        if ($region == 'en') {
            return;
        }

        $status = Guild::getGuildEventStatus($region);
        $canNotify = false;
        $gvgEventScheduleData = $status['gvgEventScheduleData'];
        if (time() < $gvgEventScheduleData['noticeEndDate']) {
            $canNotify = true;
            Guild::notifyGvgEntry(self::$serverType[$region], $status['currentCampaignId'], $gvgEventScheduleData['noticeStartDate'], $gvgEventScheduleData['noticeEndDate']);
        }
        return [
            "region" => $region,
            "data" => $status,
            "canNotify" => $canNotify,
        ];
    }

    public static function reqApi(string $region, string $path)
    {
        if ($region == 'en') {
            return;
        }

        $header = [];
        $context = stream_context_create(array(
            "http" => array(
                "method" => "GET",
                "header" => implode("\r\n", $header),
                // 'timeout' => 30,
            ),
        ));
        $api_path = "soa_{$region}/{$path}";
        $data_json = @file_get_contents("http://python:5000/serverbot/line/nds/{$api_path}", false, $context);
        return $data_json;
    }
}
