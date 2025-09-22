<?php

namespace App\Singletons;

use App\Libraries\Sekai\MstStoreV2;
use App\Models\pjsk\PackFormatters\SekaiPackHelper;
use App\Models\pjsk\ProjectSekai;
use App\Models\pjsk\SekaiHelper;
use App\Traits\Memoizes;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use MessagePack\MessagePack;

class SekaiMst
{
    use Memoizes;
    static $SEKAI_CACHE_KEY_PREFIX = "sekai-mst:";

    public function byName(string $db_name, $mst_ver = null, $skip_map = false, $dataQuery = null, $fieldSelect = null)
    {
        $cache_key = __FUNCTION__ . ":master-mst-v{$mst_ver}-" . ($skip_map ? '1' : '0') . ":tw:{$db_name}";
        if ($dataQuery !== null) {
            $cache_key .= ":query-" . md5(json_encode($dataQuery));
        }
        if ($fieldSelect !== null) {
            $cache_key .= ":select-" . md5(json_encode($fieldSelect));
        }
        return $this->memoize($cache_key, fn() => MstStoreV2::fetch($db_name, $mst_ver, $skip_map, $dataQuery, $fieldSelect));
    }

    public function fetch(string $db_name, $mst_ver = null, $skip_map = false)
    {
        $is_msgpack = false;
        $cache_key = self::$SEKAI_CACHE_KEY_PREFIX . "{$db_name}-" . ($skip_map ? '1' : '0');
        $db_unitname = "pjsk/data/{$db_name}.json";

        if ($mst_ver != null) {
            $cache_key = self::$SEKAI_CACHE_KEY_PREFIX . "{$mst_ver}-{$db_name}-" . ($skip_map ? '1' : '0');
            $db_unitname = "pjsk/data/{$mst_ver}/{$db_name}.json";
        }
        if ($is_msgpack) {
            $cache_key .= ":with_msgpack";
        } else {
            $cache_key .= ":with_json";
        }
        Log::channel("stderr")->info("-- [$cache_key] START: " . microtime(true));
        $data = cache_remember_mutexed($cache_key, 60 * 60 * 1, null, function () use ($db_unitname, $db_name, $is_msgpack) {
            $data = null;
            Log::channel("stderr")->info("-- [$db_name] READ: " . microtime(true));
            if (Storage::exists($db_unitname)) {
                $data = Storage::get($db_unitname);
            };
            if ($is_msgpack) {
                $data = json_decode($data, true);
                return MessagePack::pack($data);
            }
            return $data;
        });
        Log::channel("stderr")->info("-- [$db_name] DECODE: " . microtime(true));

        if ($data !== null) {
            if ($is_msgpack) {
                $data = MessagePack::unpack($data);
            } else {
                $data = json_decode($data, true);
            }
            $data = collect($data);
            $hasId = isset($data[0]) && isset($data[0]['id']);
            if ($db_name == 'musics') {
                if (!$hasId) {
                    $data = SekaiPackHelper::serializeDataByName($data, "MasterMusicFormatter")->map(function ($item) use ($skip_map) {
                        if (!$skip_map) {
                            $item['_img'] = base_url() . '/db/pjsk/images/ab/music/jacket/' . $item['assetbundleName'] . '/' . $item['assetbundleName'] . '.png';
                        }

                        return $item;
                    });
                }
            } else if ($db_name == 'virtualLives') {
                if (!$hasId) {
                    $data = SekaiPackHelper::serializeDataByName($data, "MasterVirtualLiveFormatter");
                }
            } else if ($db_name == 'areaItemLevels') {
                if (!$hasId) {
                    $data = SekaiPackHelper::serializeDataByName($data, "MasterAreaItemLevelFormatter");
                }
            } else if ($db_name == 'actionSets') {
                if (!$hasId) {
                    $data = SekaiPackHelper::serializeDataByName($data, "MasterActionSetFormatter");
                }
            } else if ($db_name == 'events') {
                if (!$hasId) {
                    $data = SekaiPackHelper::serializeDataByName($data, "MasterEventFormatter")->map(function ($item) use ($skip_map) {
                        if (!$skip_map) {
                            $item['_img'] = base_url() . '/db/pjsk/images/ab/event_story/' . $item['assetbundleName'] . '/screen_image/banner_event_story.png';
                        }

                        return $item;
                    });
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
                if (!$hasId) {
                    $gameCharacterUnits = ProjectSekai::getMasterData('gameCharacterUnits', $mst_ver, $skip_map);
                    $bondsHonorWords = ProjectSekai::getMasterData('bondsHonorWords', $mst_ver, $skip_map);
                    $data = SekaiPackHelper::serializeDataByName($data, "MasterBondsHonorFormatter")->map(function ($item) use ($skip_map, $gameCharacterUnits, $bondsHonorWords) {
                        if (!$skip_map) {
                            $item['_gameCharacter1'] = $gameCharacterUnits->firstWhere('id', $item['gameCharacterUnitId1']);
                            $item['_gameCharacter2'] = $gameCharacterUnits->firstWhere('id', $item['gameCharacterUnitId2']);
                            $item['_bondsHonorWords'] = $bondsHonorWords->where('bondsGroupId', $item['bondsGroupId']);
                        }

                        return $item;
                    });
                }
            } else if ($db_name == 'gachas') {
                if (!$hasId) {
                    $data = SekaiPackHelper::serializeDataByName($data, "MasterGachaFormatter")->map(function ($item) use ($skip_map) {
                        if (!$skip_map) {
                            $item['_img'] = base_url() . '/db/pjsk/images/ab/gacha/' . $item['assetbundleName'] . '/logo/logo.png';
                        }

                        return $item;
                    });
                }
            } else if ($db_name == 'stamps') {
                if (!$hasId) {
                    $data = SekaiPackHelper::serializeDataByName($data, "MasterStampFormatter")->map(function ($item) use ($skip_map) {
                        if (!$skip_map) {
                            $item['_img'] = base_url() . '/db/pjsk/images/ab/stamp/' . $item['assetbundleName'] . '/' . $item['assetbundleName'] . '.png';
                        }

                        return $item;
                    });
                }
            } else if ($db_name == "gameCharacters") {
                $characterProfiles = ProjectSekai::getMasterData('characterProfiles', $mst_ver, $skip_map);
                $data = $data->map(function ($item) use ($skip_map, $characterProfiles) {
                    if (!$skip_map) {
                        $item['_displayName'] = (isset($item['firstName']) ? $item['firstName'] : "") . $item['givenName'];
                        $characterProfile = $characterProfiles->firstWhere('characterId', $item['id']);
                        preg_match('/(\d+)月(\d+)日/', $characterProfile['birthday'], $matches);
                        $month = str_pad($matches[1], 2, "0", STR_PAD_LEFT);
                        $day = str_pad($matches[2], 2, "0", STR_PAD_LEFT);
                        $item['_birthday'] = $month . $day;
                        $item["_image"] = base_url() . '/db/pjsk/images/ab/_/chr_ts/chr_ts_' . $item['id'] . '.png';
                    }

                    return $item;
                });
            } else if ($db_name == 'eventDeckBonuses') {
                if (!$hasId) {
                    $data = SekaiPackHelper::serializeDataByName($data, "MasterEventDeckBonusFormatter");
                }
            } else if ($db_name == 'cards') {
                if (!$hasId) {
                    $gameCharacters = ProjectSekai::getMasterData('gameCharacters', $mst_ver, $skip_map);
                    $data = SekaiPackHelper::serializeDataByName($data, "MasterCardFormatter")->map(function ($item) use ($skip_map, $gameCharacters) {
                        if (!$skip_map) {
                            $character = $gameCharacters->firstWhere('id', $item['characterId']);
                            $item['_character_name'] = isset($character['_displayName']) ? $character['_displayName'] : "(NOTSET)";
                            $item["_image"] = base_url() . '/db/pjsk/images/ab/character/member_cutout/' . $item['assetbundleName'] . "/normal.png";
                        }

                        return $item;
                    });
                }
            } else if ($db_name == 'musicDifficulties') {
                if (!$hasId) {
                    $data = SekaiPackHelper::serializeDataByName($data, "MasterMusicDifficultyFormatter");
                }
            } else if ($db_name == 'musicTags') {
                $data = collect($data);
                $hasId = $data->has(0) && isset($data[0]['musicId']);
                if (!$hasId) {
                    $data = SekaiPackHelper::serializeDataByName($data, "MasterMusicTagFormatter");
                }
            } else if ($db_name == 'shopItems') {
                if (!$hasId) {
                    $data = SekaiPackHelper::serializeDataByName($data, "MasterShopItemFormatter");
                }
            } else if ($db_name == 'honors') {
                $honorGroups = ProjectSekai::getMasterData('honorGroups', $mst_ver, $skip_map);
                if (!$hasId) {
                    $data = SekaiPackHelper::serializeDataByName($data, "MasterHonorFormatter")->map(function ($item) use ($skip_map, $honorGroups) {
                        if (!$skip_map) {
                            $item['_group_info'] = $honorGroups->firstWhere('id', $item['groupId']);
                        }
                        return $item;
                    });
                }
            }
        }
        Log::channel("stderr")->info("-- [$cache_key] END RES: " . microtime(true));
        return $data;
    }

    public function resetMemoized(): void
    {
        Log::channel("stderr")->info("RESET memoize: " . json_encode(array_keys($this->memoized)));
        $this->memoized = [];

        MstStoreV2::clearCheckedTablesCache();
    }
}
