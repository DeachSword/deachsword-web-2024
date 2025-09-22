<?php

namespace App\Models\D4DJ;

use App\Jobs\d4dj\GetRaidActiveBosses;
use App\Jobs\d4dj\UploadPlayerChartScore;
use App\Jobs\PushDC;
use App\Models\Model;
use Exception;
use Illuminate\Support\Facades\Storage;

class D4Model extends Model
{
    public static function GetMst(string $mstName, $region = null)
    {
        throw new Exception("D4DJ:GetMst已棄用");

        if ($region == null) {
            $region = request()->route('region');
        }
        $api_path = "{$region}/mst/{$mstName}";
        $fixed_region_name = '';
        if ($region !== 'tw') {
            $fixed_region_name = '_' . $region;
        }
        $mst_unitname = "d4dj{$fixed_region_name}/data/mst/{$mstName}.json";
        $mst_diff_unitname = "/d4dj{$fixed_region_name}\/data\/mst\/diff\/{$mstName}_(.*?)\.json/";
        $mst_diffs = [];
        $data = null;
        if (Storage::exists($mst_unitname)) {
            $data = Storage::get($mst_unitname);
        }
        if ($mstName == 'growth_episode_master') {
            return json_decode($data, true);
        }
        if ($region == 'tw') {
            return json_decode($data, true);
        }

        $new_data = self::CheckGetApi($api_path);
        if ($new_data !== false && $new_data != $data) {
            // 有新資料才去抓diffs 不然常常報讀檔timeout
            $mst_diff_files = Storage::files("d4dj{$fixed_region_name}/data/mst/diff");
            foreach ($mst_diff_files as $file) {
                preg_match($mst_diff_unitname, $file, $matches);
                if (isset($matches[1])) {
                    $mst_diffs[$matches[1]] = $file;
                }
            }

            $diff_ver = count($mst_diffs) + 1;
            Storage::put($mst_unitname, $new_data);
            $mst_diff_unitname = "d4dj{$fixed_region_name}/data/mst/diff/{$mstName}_{$diff_ver}.json";
            Storage::put($mst_diff_unitname, $new_data);
            $data = $new_data;
        }
        $data = json_decode($data, true);
        return $data;
    }
    
    public static function GetMstV2(string $mstName, $region = null)
    {
        if ($region == null) {
            $region = request()->route('region');
        }
        return app('d4-mst')->byName($mstName, $region);
        
        static $MST_V2;
        if ($MST_V2 === null) {
            $MST_V2 = [
                0 => [],
                1 => [],
                2 => [],
            ];
        }
        $region = D4Helpers::GetRegionType($region);
        if(isset($MST_V2[$region][$mstName])){
            // CACHE
            return $MST_V2[$region][$mstName];
        }

        $table = D4MstTable::where([
            'region' => $region,
            'name' => $mstName,
        ]);
        $table->orderByDesc('revision');
        $table->limit(1);
        $table = $table->first();
        if($table) {
            $MST_V2[$region][$mstName] = [collect($table->data), $table];
            return $MST_V2[$region][$mstName];
        }
        return [collect([]), -1];
    }
    
    public static function GetMusicHcaKey($musicId, $region, $getNew = true)
    {
        $table = MusicHcaKey::where([
            'region' => D4Helpers::GetRegionType($region),
            'music_id' => $musicId,
        ]);
        $table = $table->first();
        if($table) {
            return $table->key;
        }
        $api_path = "get_music_info?musicId={$musicId}";
        $data = null;
        if($getNew){
            $new_data = self::CallScApi($region, $api_path, 60 * 60 * 24);
            if ($new_data !== false && $new_data != $data) {
                $data = $new_data;
                $music_hca_key = new MusicHcaKey;
                $music_hca_key->music_id = $musicId;
                $music_hca_key->key = $data;
                $music_hca_key->region = D4Helpers::GetRegionType($region);
                $music_hca_key->save();
            }
        }
        return $data;
    }

    public static function GetSceData($cid, $eid, int $coolingtime = 3600, bool $tryReload = true)
    {
        $region = request()->route('region');
        $fixedId = str_repeat('0', (9 - strlen($eid)));
        $sceId = "{$cid}{$fixedId}{$eid}";
        $fixed_region_name = '';
        if ($region !== 'tw') {
            $fixed_region_name = '_' . $region;
        }
        $unitname = "d4dj{$fixed_region_name}/data/sce/{$sceId}.sce";
        $api_path = "{$region}/sce/{$sceId}";
        $data = null;

        if (Storage::exists($unitname)) {
            $data = Storage::get($unitname);
            if (empty($data)) {
                Storage::delete($unitname);
                if ($tryReload) {
                    return self::GetSceData($cid, $eid, $coolingtime, false);
                }
            }
        } else {
            $data = self::CheckGetApi($api_path, $coolingtime);
            if (!empty($data)) {
                Storage::put($unitname, $data);
            }
        }
        return $data;
    }

    public static function GetRaveEventShiftInfo($eventId, $shift_id, int $coolingtime = 3600)
    {
        $region = request()->route('region');
        $fixed_region_name = '';
        if ($region !== 'tw') {
            $fixed_region_name = '_' . $region;
        }
        $unitname = "d4dj{$fixed_region_name}/data/rave/shift_info_{$eventId}_{$shift_id}.json";
        $api_path = "get_shift_info/{$eventId}+{$shift_id}";
        $data = null;
        if (Storage::exists($unitname)) {
            $data = Storage::get($unitname);
            $data = json_decode($data, true);
        }
        $new_data = self::CallScApi($region, $api_path, $coolingtime);
        if ($new_data !== false && $new_data != $data) {
            Storage::put($unitname, $new_data);
            $data = json_decode($new_data, true);
        }
        return $data;
    }

    public static function GetRaveEventShiftInfoV2($eventId, $shift_id, $club_id, int $coolingtime = 3600)
    {
        $region = request()->route('region');
        $fixed_region_name = '';
        if ($region !== 'tw') {
            $fixed_region_name = '_' . $region;
        }
        $unitname = "d4dj{$fixed_region_name}/data/rave/shift_info_{$eventId}_{$shift_id}_{$club_id}.json";
        $api_path = "get_shift_info_v2/{$eventId}+{$shift_id}+{$club_id}";
        $data = null;
        if (Storage::exists($unitname)) {
            $data = Storage::get($unitname);
            $data = json_decode($data, true);
        }
        $new_data = self::CallScApi($region, $api_path, $coolingtime);
        if ($new_data !== false && $new_data != $data) {
            Storage::put($unitname, $new_data);
            $data = json_decode($new_data, true);
        }
        return $data;
    }

    public static function GetRaidEventRankingData($region, $bossId, $base_seq, int $coolingtime)
    {
        $api_path = "get_raid2/{$bossId}+{$base_seq}";
        $data = self::CallScApi($region, $api_path, $coolingtime);
        if ($data !== false) {
            return json_decode($data, true);
        }
        return $data;
    }

    public static function GetActiveBosses($eventId, $getNew = false)
    {
        $region = request()->route('region');
        $fixed_region_name = '';
        if ($region !== 'tw') {
            $fixed_region_name = '_' . $region;
        }
        $unitname = "d4dj{$fixed_region_name}/data/raid_bosses/{$eventId}.json";
        $data = null;
        $lastmodified = '從未更新';
        if (Storage::exists($unitname)) {
            $lastmodified = Storage::lastModified($unitname);
            $data = Storage::get($unitname);
            $data = json_decode($data, true);
        }
        if ($getNew) {
            GetRaidActiveBosses::dispatch($eventId, $region);
        }
        return [$data, $lastmodified];
    }

    public static function GetRaidBossesRanking($eventId, $getNew = false)
    {
        $region = request()->route('region');
        $fixed_region_name = '';
        if ($region !== 'tw') {
            $fixed_region_name = '_' . $region;
        }
        $unitname = "d4dj{$fixed_region_name}/data/raid_bosses/{$eventId}.json";
        $data = null;
        $lastmodified = '從未更新';
        if (Storage::exists($unitname)) {
            $lastmodified = Storage::lastModified($unitname);
            $data = Storage::get($unitname);
            $data = json_decode($data, true);
        }
        if ($getNew) {
            // GetRaidActiveBosses::dispatch($eventId, $region);
        }
        return [$data, $lastmodified];
    }

    public static function CallScApi(string $region, string $apiPath, int $coolingtime = 3600)
    {
        $api_path = "{$region}/sc/{$apiPath}";
        return self::CheckGetApi($api_path, $coolingtime);
    }

    public static function GetProfileDetailByUserId($userId, $region = 'tw', $getNew = true)
    {
        $fixed_region_name = '';
        if ($region !== 'tw') {
            $fixed_region_name = '_' . $region;
        }else{
            $getNew = false;
        }
        $api_path = "get_user_detail_profile?userId=" . urlencode($userId);
        $unitname = "d4dj{$fixed_region_name}/data/profile/{$userId}.json";
        $data = null;

        if (Storage::exists($unitname)) {
            $data = Storage::get($unitname);
        }
        if (!$getNew) {
            if ($data) {
                $data = json_decode($data, true);
            }

            return $data;
        }
        $new_data = self::CallScApi($region, $api_path, 60 * 60);
        if ($new_data !== false && $new_data != $data) {
            $regionType = [
                'tw' => 0,
                'jp' => 1,
                'en' => 2,
            ];
            Storage::put($unitname, $new_data);
            $data = $new_data;
            try {
                $data2 = json_decode($data, true);
                if (isset($data2['ChartClearInfos'])) {
                    UploadPlayerChartScore::dispatch($userId, $regionType[$region], $data2);
                }
            } catch (\Throwable$th) {
                throw $th;
            }
        }
        $data = json_decode($data, true);
        return $data;
    }

    public static function getAllEventRankings($userId, $region = 'tw')
    {
        $rankings = [];
        return $rankings;

        // TODO: 更改邏輯至MYSQL

        $fixed_region_name = '';
        if ($region !== 'tw') {
            $fixed_region_name = '_' . $region;
        }
        $directory = "d4dj{$fixed_region_name}/data/event_ranking";
        $files = Storage::files($directory);
        $event_ranking_cache = "d4dj{$fixed_region_name}/data/event_ranking/player_cache/{$userId}.json";
        if (Storage::exists($event_ranking_cache) && time() - Storage::lastModified($event_ranking_cache) <= 60 * 60) {
            $rankings = json_decode(Storage::get($event_ranking_cache), true);
            return $rankings;
        }
        $event_ranking_unitname = "/d4dj{$fixed_region_name}\/data\/event_ranking\/(.*?)\.json/";
        foreach ($files as $file) {
            $event = json_decode(Storage::get($file), true);
            $is_rave = false;
            $other_data = [];
            if (isset($event['type'])) {
                if ($event['type'] == 'rave') {
                    $is_rave = true;
                    $other_data[] = $event['data'][0];
                    $other_data[] = $event['data'][2];
                    $event = $event['data'][1];
                }
            }
            foreach (array_merge([$event], $other_data) as $event) {
                foreach ($event as $dk => $dv) {
                    if ($dk === "_keys") {
                        continue;
                    }

                    if (isset($dv[1])) {
                        $rankInfos = $dv[1];
                        if (isset($dv[2])) {
                            $rankInfos = array_merge($rankInfos, $dv[2]);
                        }
                        foreach ($rankInfos as $rankInfo) {
                            if (isset($rankInfo[2]) && isset($rankInfo[2][0])) {
                                if ($rankInfo[2][0] == $userId) {
                                    preg_match($event_ranking_unitname, $file, $matches);
                                    if (isset($matches[1])) {
                                        $rankings[$matches[1] . ':' . $dk] = $rankInfo;
                                    }
                                    break;
                                }
                            }
                        }
                    }
                }
            }
        }
        uksort($rankings, function ($a, $b) {
            $a_splitted = explode(':', $a);
            $b_splitted = explode(':', $b);
            $eventId_a = isset($a_splitted[0]) ? $a_splitted[0] : 0;
            $eventId_b = isset($b_splitted[0]) ? $b_splitted[0] : 0;
            return $eventId_a - $eventId_b;
        });
        Storage::put($event_ranking_cache, json_encode($rankings));
        return $rankings;
    }

    public static function GetUserIdFromPlayerId($playerId, $region = 'tw')
    {
        $api_path = "get_user_id_4_player_id?playerId=" . urlencode($playerId);
        $regionType = [
            'tw' => 0,
            'jp' => 1,
            'en' => 2,
        ];
        $db = D4Helpers::GetData4MySQL('player_ids');
        $query_data = [
            'playerId' => $playerId,
            'region' => $regionType[$region],
        ];
        if ($db->where($query_data)->exists()) {
            return $db->first()->userId;
        }
        $data = self::CallScApi($region, $api_path, 60 * 60);
        if ($data !== false) {
            $data = json_decode($data, true);
            if (isset($data['userId'])) {
                $db = D4Helpers::GetData4MySQL('player_ids');
                $db->insert([
                    'playerId' => $playerId,
                    'userId' => $data['userId'],
                    'region' => $regionType[$region],
                ]);
                return $data['userId'];
            }
        }
        return -1;
    }

    public static function GetEventRanking($eventId, $getNew = false, $region = 'tw', $isRave = false)
    {
        $fixed_region_name = '';
        if ($region !== 'tw') {
            $fixed_region_name = '_' . $region;
        }
        $api_path = "event_ranking/{$eventId}";
        if ($isRave) {
            $api_path = "rave_event_ranking/{$eventId}";
        }
        $unitname = "d4dj{$fixed_region_name}/data/event_ranking/{$eventId}.json";
        $data = null;
        $lastmodified = '從未更新';
        if (Storage::exists($unitname)) {
            $lastmodified = Storage::lastModified($unitname);
            $data = Storage::get($unitname);
        }
        if ($getNew) {
            $new_data = self::CallScApi($region, $api_path, 60 * 10);
            if ($new_data !== false && $new_data != $data) {
                $new_data2 = json_decode($new_data, true);
                if ((!$isRave && count($new_data2["_keys"]) > 0) || ($isRave && count($new_data2["data"]) > 0)) {
                    Storage::put($unitname, $new_data);
                    $data = $new_data;
                }
            }
        }
        if($data){
            $data = json_decode($data, true);
        }
        return [$data, $lastmodified];
    }

    public static function CheckGetApi(string $apiPath, int $coolingtime = 3600, bool $getResponse = true, bool $puchDC = false)
    {
        $api_coolingtime_unitname = "d4dj/setting/api_coolingtime.json";
        $cooling = [];
        if (Storage::disk("local")->exists($api_coolingtime_unitname)) {
            $cooling = json_decode(Storage::disk("local")->get($api_coolingtime_unitname), true);
        }
        if ($coolingtime > 0 && isset($cooling[$apiPath])) {
            $targetTime = $cooling[$apiPath];
            if (time() <= $targetTime) {
                return false;
            }
        }
        $header = [];
        if (!$getResponse) {
            $header = array(
                "Content-Type: application/json",
                "Connection-Timeout: 1",
            );
        }
        $context = stream_context_create(array(
            "http" => array(
                "method" => "GET",
                "header" => implode("\r\n", $header),
                'timeout' => $getResponse ? 60 : 1,
            ),
        ));
        $cooling[$apiPath] = time() + $coolingtime;
        Storage::disk("local")->put($api_coolingtime_unitname, json_encode($cooling));
        $data_json = @file_get_contents("http://python:5000/serverbot/line/nds/d4dj_{$apiPath}", false, $context);
        if ($puchDC) {
  
        }
        if ($getResponse) {
            return $data_json;
        }
        return true;
    }

}
