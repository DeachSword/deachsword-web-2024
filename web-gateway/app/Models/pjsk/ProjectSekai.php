<?php

namespace App\Models\pjsk;

use App\Jobs\PJSK\CheckSystemData;
use App\Jobs\PJSK\UpdatePlayerInfo;
use App\Jobs\PushDC;
use App\Models\Model;
use App\Models\pjsk\PackFormatters\SekaiPackHelper;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

class ProjectSekai extends Model
{
    public static function checkSystemVersion()
    {
        CheckSystemData::dispatch();
    }

    public static function checkGetApi(string $apiPath, int $coolingtime = 3600, bool $getResponse = true, bool $puchDC = false, bool $rawPath = false)
    {
        $api_coolingtime_unitname = "pjsk/setting/api_coolingtime.json";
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
        if (!$rawPath) {
            $apiPath = "/serverbot/line/nds/pjsk_tw/{$apiPath}";
        }
        $data_json = @file_get_contents("http://python:5000{$apiPath}", false, $context);
        $cooling[$apiPath] = time() + $coolingtime;
        Storage::disk("local")->put($api_coolingtime_unitname, json_encode($cooling));
        if ($puchDC) {

        }
        if ($getResponse) {
            if ($data_json === false) {
                $error = error_get_last();
                if ($error != null) {
                    PushDC::dispatchSync("[ProjectSekai] checkGetApi failed:{$apiPath}\n```json\n" . json_encode($error) . "\n```");
                }
            }
            return $data_json;
        }
        return true;
    }

    public static function getEventRankings(int $eventId, bool $tryUpdateData = false)
    {
        $rankings = [];

        $cacheKey = "pjsk:event-rankings:tw:{$eventId}-v4";
        return cache_remember_mutexed($cacheKey, 60 * 60, [], function () use ($eventId) {
            $RK_TARGET = array_merge(range(1, 100), [200, 300, 500, 1000, 2000, 3000, 5000, 10000, 20000, 30000, 50000, 100000, 150000, 200000, 250000, 300000, 350000, 400000]);
            return EventRanking::where([
                'eventId' => $eventId,
            ])->whereIn('rank', $RK_TARGET)->get();
        });
        return null;
    }

    public static function getAllEventRankings(int $userId)
    {
        $rankings = [];
        $cacheKey = "pjsk:user-all-event-rankings:tw:{$userId}-v2";
        return cache_remember_mutexed($cacheKey, 60 * 60 * 2, [], function () use ($userId) {
            return EventRanking::where([
                'userId' => $userId,
            ])->get()->sortBy('eventId')->keyBy('eventId');
        });
    }

    public static function getEventStatusForCampaignId(int $currentCampaignId)
    {
        $baseStatus = [
            "currentCampaignId" => $currentCampaignId,
            "beforeCampaignId" => null,
            "afterCampaignId" => null,
            "status" => -1,
        ];
        $cacheKey = "pjsk:event-status:tw:{$currentCampaignId}";
        return cache_remember_mutexed($cacheKey, 60 * 60, $baseStatus, function () use (&$baseStatus, $currentCampaignId) {
            $stats = EventRanking::select('eventId')->distinct('eventId');
            $all = [];
            foreach ($stats->get() as $row) {
                $all[] = $row->eventId;
            };
            sort($all);
            $curr = array_search($currentCampaignId, $all);
            if ($curr !== false) {
                $baseStatus["status"] = 1;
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

    public static function getPlayerInfo(int $playerId, bool $needUpdate = true)
    {
        static $player_datas = [];
        $cacheKey = "pjsk:player-data:tw:{$playerId}";
        if (isset($player_datas[$cacheKey])) {
            return $player_datas[$cacheKey];
        }
        $old_profile = null;
        $profile_unitname = "pjsk/profile/{$playerId}.json";
        if (Storage::exists($profile_unitname)) {
            $old_profile = json_decode(Storage::get($profile_unitname), true);
            $player_datas[$cacheKey] = $old_profile;
        }
        if (!$needUpdate) {
            return $old_profile;
        }
        $new_profile = ProjectSekai::checkGetApi("player/{$playerId}", 60 * 60, true);
        if ($new_profile == false) {
            return $old_profile;
        } else {
            try {
                $new_profile = json_decode($new_profile, true);
                if (isset($new_profile['user'])) {
                    Storage::put($profile_unitname, json_encode($new_profile));
                    $old_profile = $new_profile;
                    UpdatePlayerInfo::dispatch($new_profile);
                    $player_datas[$cacheKey] = $old_profile;
                } else {
                    PushDC::dispatch("[PJSK] getPlayerInfo got null user: {$playerId}\n" . json_encode($new_profile));
                }
            } catch (\Throwable$th) {
                PushDC::dispatch("[PJSK] getPlayerInfo got failed\n" . $th->getMessage());
            }
        }
        return $old_profile;
    }

    public static function getMasterData(string $db_name, $mst_ver = null, $skip_map = false, $dataQuery = null, $fieldSelect = null): ?Collection
    {
        return app('sekai-mst')->byName($db_name, $mst_ver, $skip_map, $dataQuery, $fieldSelect);

        static $masterData = [];
        $cacheKey = "pjsk:master-mst-v{$mst_ver}-{($skip_map ? '1' : '0')}:tw:{$db_name}";
        if (isset($masterData[$cacheKey])) {
            return $masterData[$cacheKey];
        }

        $db_unitname = "pjsk/data/{$db_name}.json";
        $data = null;
        if ($mst_ver != null) {
            $db_unitname = "pjsk/data/{$mst_ver}/{$db_name}.json";
        }
        if (Storage::exists($db_unitname)) {
            $data = json_decode(Storage::get($db_unitname), true);
            $data = collect($data);
            if ($db_name == 'musics') {
                $hasId = $data->has(0) && isset($data[0]['id']);
                if (!$hasId) {
                    $data = SekaiPackHelper::serializeDataByName($data->toArray(), "MasterMusicFormatter");
                }
            } else if ($db_name == 'virtualLives') {
                $hasId = $data->has(0) && isset($data[0]['id']);
                if (!$hasId) {
                    $data = SekaiPackHelper::serializeDataByName($data->toArray(), "MasterVirtualLiveFormatter");
                }
            } else if ($db_name == 'events') {
                $hasId = $data->has(0) && isset($data[0]['id']);
                if (!$hasId) {
                    $data = SekaiPackHelper::serializeDataByName($data->toArray(), "MasterEventFormatter");
                }
            } else if ($db_name == 'gameCharacterUnits') {
                $data = $data->map(function ($item) {
                    $sd_key = 'chr_sd_' . str_pad($item['gameCharacterId'], 2, "0", STR_PAD_LEFT) . '_01';
                    $item['_url_bonds_honor_sd'] = SekaiHelper::GetImageUrlByAssetName('bonds_honor/character/' . $sd_key, $sd_key);

                    return $item;
                });
            } else if ($db_name == 'bondsHonorWords') {
                $data = $data->map(function ($item) {
                    $assetbundleName = $item['assetbundleName'];
                    $item['_url_bonds_honor_word'] = SekaiHelper::GetImageUrlByAssetName('bonds_honor/word/' . $assetbundleName . '_01', $assetbundleName . '_01');
                    $item['_url_bonds_honor_word2'] = SekaiHelper::GetImageUrlByAssetName('bonds_honor/word/' . $assetbundleName . '_02', $assetbundleName . '_02');

                    return $item;
                });
            } else if ($db_name == 'bondsHonors') {
                $hasId = $data->has(0) && isset($data[0]['id']);
                if (!$hasId) {
                    $gameCharacterUnits = self::getMasterData('gameCharacterUnits', $mst_ver, $skip_map);
                    $bondsHonorWords = self::getMasterData('bondsHonorWords', $mst_ver, $skip_map);
                    $data = SekaiPackHelper::serializeDataByName($data->toArray(), "MasterBondsHonorFormatter")->map(function ($item) use ($skip_map, $gameCharacterUnits, $bondsHonorWords) {
                        if (!$skip_map) {
                            $item['_gameCharacter1'] = $gameCharacterUnits->firstWhere('id', $item['gameCharacterUnitId1']);
                            $item['_gameCharacter2'] = $gameCharacterUnits->firstWhere('id', $item['gameCharacterUnitId2']);
                            $item['_bondsHonorWords'] = $bondsHonorWords->where('bondsGroupId', $item['bondsGroupId']);
                        }

                        return $item;
                    });
                }
            } else if ($db_name == 'gachas') {
                $hasId = $data->has(0) && isset($data[0]['id']);
                if (!$hasId) {
                    $data = SekaiPackHelper::serializeDataByName($data->toArray(), "MasterGachaFormatter");
                }
            } else if ($db_name == 'cards') {
                $hasId = $data->has(0) && isset($data[0]['id']);
                if (!$hasId) {
                    $data = $data->map(function ($item) {
                        return [
                            'id' => $item[0],
                            'seq' => $item[1],
                            'characterId' => $item[2],
                            'cardRarityType' => $item[3],
                            'attr' => $item[7],
                            'supportUnit' => $item[8],
                            'skillId' => $item[9],
                            'cardSkillName' => $item[10],
                            'prefix' => $item[11],
                            'assetbundleName' => $item[12],
                            'gachaPhrase' => $item[13],
                            'archiveDisplayType' => $item[14],
                            'archivePublishedAt' => $item[15],
                        ];
                    });
                }
            } else if ($db_name == 'musicDifficulties') {
                $hasId = $data->has(0) && isset($data[0]['id']);
                if (!$hasId) {
                    $data = SekaiPackHelper::serializeDataByName($data->toArray(), "MasterMusicDifficultyFormatter");
                }
            } else if ($db_name == 'musicTags') {
                $data = collect($data);
                $hasId = $data->has(0) && isset($data[0]['musicId']);
                if (!$hasId) {
                    $data = SekaiPackHelper::serializeDataByName($data->toArray(), "MasterMusicTagFormatter");
                }
            } else if ($db_name == 'shopItems') {
                $hasId = $data->has(0) && isset($data[0]['id']);
                if (!$hasId) {
                    $data = SekaiPackHelper::serializeDataByName($data->toArray(), "MasterShopItemFormatter");
                }
            } else if ($db_name == 'honors') {
                $honorGroups = self::getMasterData('honorGroups', $mst_ver, $skip_map);
                $hasId = $data->has(0) && isset($data[0]['id']);
                if (!$hasId) {
                    $data = SekaiPackHelper::serializeDataByName($data->toArray(), "MasterHonorFormatter")->map(function ($item) use ($skip_map, $honorGroups) {
                        if (!$skip_map) {
                            $item['_group_info'] = $honorGroups->firstWhere('id', $item['groupId']);
                        }
                        return $item;
                    });
                }
            }
        }
        if ($data) {
            $masterData[$cacheKey] = $data;

        }
        return $data;
    }

    public static function GetCurrRankMatchSeasonId(): ?int
    {
        $seasons = self::getMasterData("rankMatchSeasons");
        $prev = null;
        foreach ($seasons as $season) {
            if ($prev === null) {
                $prev = $season;
            } else {
                if (time() > $season['startAt'] / 1000 && $season['closedAt'] > $prev['closedAt']) {
                    $prev = $season;
                }
            }

            if (time() >= $season['startAt'] / 1000 && time() < $season['closedAt'] / 1000) {
                return $season['id'];
            }
        }
        if ($prev) {
            return $prev['id'];
        }

        return null;
    }

    public static function GetCurrEventId(): ?int
    {
        $seasons = self::getMasterData("events");
        $prev = null;
        foreach ($seasons as $season) {
            if ($prev === null) {
                $prev = $season;
            } else {
                if (time() < $season['startAt'] / 1000 && $season['closedAt'] > $prev['closedAt']) {
                    $prev = $season;
                }
            }

            if (time() >= $season['startAt'] / 1000 && time() < $season['closedAt'] / 1000) {
                return $season['id'];
            }
        }
        if ($prev) {
            return $prev['id'];
        }

        return null;
    }

    public static function getTriagedDatas(string $db_name, string $startAtKey = "startAt", string $closedAtKey = "closedAt", array | null $sortKey = null)
    {
        $eventsDB = self::getMasterData($db_name);
        $event = [
            'now' => collect(),
            'coming' => collect(),
            'over' => collect(),
        ];
        $now = now()->timestamp * 1000;
        if ($eventsDB) {
            foreach ($eventsDB as $_event) {
                if (time() >= $_event[$startAtKey] / 1000) {
                    if (time() < $_event[$closedAtKey] / 1000) {
                        $event['now']->push($_event);
                    } else {
                        $event['over']->push($_event);
                    }
                } else {
                    $event['coming']->push($_event);
                }
            }
            foreach ($event as $key => $value) {
                $_sortKey = $startAtKey;
                if (isset($sortKey[$key])) {
                    $_sortKey = $sortKey[$key];
                }
                $event[$key] = $event[$key]->sortBy($_sortKey);
            }
        }
        return $event;
    }

    public static function getTriagedDatasById(string $db_name, string $idKey = "id")
    {
        static $TriagedDatas = [];
        if (isset($TriagedDatas[$db_name])) {
            return $TriagedDatas[$db_name];
        }

        $eventsDB = self::getMasterData($db_name);
        $event = [];
        foreach ($eventsDB as $_event) {
            $event[$_event[$idKey]] = $_event;
        }
        $TriagedDatas[$db_name] = $event;
        return $event;
    }

    public static function GetCheerfulCarnivalTeamCount(int $eventId)
    {
        $cacheKey = "pjsk:GetCheerfulCarnivalTeamCount:tw:{$eventId}";
        return cache_remember_mutexed($cacheKey, 60 * 60, [], function () use ($eventId) {
            $teamCount = [];
            $teams = SekaiHelper::GetCheerfulCarnivalTeamByEventId($eventId);
            foreach ($teams as $team) {
                $rmr = EventRanking::where([
                    'eventId' => $eventId,
                    'cheerfulCarnivalTeamId' => $team['id'],
                ]);
                $teamCount[$team['assetbundleName']] = $rmr->count();
            }
            return $teamCount;
        });
    }

    public static function GetMstVersionCompareData(string $version, string $compareVersion)
    {
        $respData = [];
        $quary = [
            'target_version' => $version,
            'compare_version' => $compareVersion,
        ];
        $resp = MstVersionCompare::where($quary)->first();
        if ($resp) {
            return $resp->data;
        }

        $dataVersionPath = "pjsk/data/{$version}";
        $compareVersionPath = "pjsk/data/{$compareVersion}";
        if (Storage::exists($compareVersionPath)) {
            $files = Storage::files($compareVersionPath);
            if (Storage::exists($dataVersionPath)) {
                $new_files = Storage::files($dataVersionPath);

                // 開始比較差異
                foreach ($new_files as $new_fn) {
                    $data_name = basename($new_fn, '.json');
                    $old_fn = "{$compareVersionPath}/{$data_name}.json";
                    $new_data = self::getMasterData($data_name, $version);
                    if (in_array($old_fn, $files)) {
                        $etag1 = Storage::disk('s3')->checksum($old_fn);
                        $etag2 = Storage::disk('s3')->checksum($new_fn);
                        if ($etag1 == $etag2) {
                            continue;
                        }
                        $old_data = self::getMasterData($data_name, $compareVersion);
                        $group_by_id = [];
                        $forGo = [];
                        foreach ($old_data as $odata) {
                            if (isset($odata['id'])) {
                                $UNIT_ID = $odata['id'];
                                if (isset($odata['seq'])) {
                                    $UNIT_ID = "{$UNIT_ID}-" . $odata['seq'];
                                }
                                $group_by_id[$UNIT_ID] = $odata;
                            }
                        }
                        if ($group_by_id) {
                            foreach ($new_data as $ndata) {
                                $UNIT_ID = $ndata['id'];
                                if (isset($ndata['seq'])) {
                                    $UNIT_ID = "{$UNIT_ID}-" . $ndata['seq'];
                                }
                                if (isset($group_by_id[$UNIT_ID])) {
                                    if ($group_by_id[$UNIT_ID] == $ndata) {
                                        unset($group_by_id[$UNIT_ID]);
                                        continue;
                                    } else {
                                        $group_by_id[$UNIT_ID]["CHECK_TYPE"] = "UPDATED";
                                        $group_by_id[$UNIT_ID]["RAW"] = $ndata;
                                    }
                                } else {
                                    $group_by_id[$UNIT_ID] = $ndata;
                                    $group_by_id[$UNIT_ID]["CHECK_TYPE"] = "ADDED";
                                }
                            }
                        }
                        foreach ($group_by_id as $key => $vv) {
                            if (!isset($vv['CHECK_TYPE'])) {
                                $vv['CHECK_TYPE'] = "MISSING";
                            }
                            $forGo[$key] = $vv;
                        }
                        $diff = $forGo;
                        if ($diff) {
                            $respData[$data_name] = $diff;
                        }
                    } else {
                        $forGo = [];
                        foreach ($new_data as $key => $vv) {
                            $vv["CHECK_TYPE"] = "ADDED";
                            $forGo[$key] = $vv;
                        }
                        $respData[$data_name] = $forGo;
                    }
                }

                $mvc = new MstVersionCompare;
                $mvc->target_version = $version;
                $mvc->compare_version = $compareVersion;
                $mvc->data = $respData;
                $mvc->hash = md5("GetMstVersionCompareData:{$version}:{$compareVersion}");
                $mvc->save();
            }
        }
        return $respData;
    }

    public static function GetUserSimpleEventRecord($userId)
    {
        $events = EventRanking::where([
            'userId' => $userId,
        ])->select('id', 'eventId', 'userId', 'score', 'rank', 'name')->get()->map(function ($event) {
            $event->url = $event->url();
            $event_data = SekaiHelper::GetEventDataById($event->eventId);
            $event->event_name = data_get($event_data, "name", "未知活動");
            return $event;
        }); //
        $best = $events->sortBy('rank')->first();
        $recent = $events->sortByDesc('eventId')->take(3)->values();
        return [
            'best' => $best,
            'recent' => $recent,
            'avg_rank' => floor($events->where('rank', '<=', 100)->avg("rank") ?? 0),
            'avg_score' => floor($events->where('rank', '<=', 100)->avg("score") ?? 0),
        ];
    }

    public static function GetActionSetName($actionSetId, $scriptId)
    {
        $groupId = (1374389535 * (int) $actionSetId >> 37) + ((1374389535 * (int) $actionSetId) >> 63);
        return "actionset/group{$groupId}/{$scriptId}";
    }

    public static function GetActionSetScenarioName($actionSetId, $scenarioId)
    {
        $groupId = (1374389535 * (int) $actionSetId >> 37) + ((1374389535 * (int) $actionSetId) >> 63);
        return "scenario/actionset/group{$groupId}/$scenarioId";
    }

    public static function GetStoryData($path)
    {
        $filename = basename($path);
        $story = ActionSetStory::where("name", $filename)->first();
        if ($story) {
            return $story->data;
        }
        $data = self::checkGetApi("/db/pjsk/images/ab/alice_story_gateway/{$path}.png", 60, true, false, true);
        if ($data) {
            $data = json_decode($data, true);
            $story = new ActionSetStory;
            $story->data = $data;
            $story->save();
            return $story->data;
        }
        return null;
    }
}
