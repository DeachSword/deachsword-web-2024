<?php

namespace App\Models\SINoALICE;

use App\Jobs\PushDC;
use App\Models\Curve25519;
use App\Models\Model;
use Illuminate\Support\Facades\DB;

class AliceHelper extends Model
{
    public static function GetCharacterAbilitySkillTypeName($effectType)
    {
        $AbilitySkillColor = [
            1 => '#8f8f8f',
            2 => '#ac1313',
            3 => '#6ad6b9',
            4 => '#6ad6b9',
        ];
        switch ($effectType) {
            case 1:
                return [__("soa.character-ability-skill-type.common"), "#8f8f8f"];
            case 2:
                return [__("soa.character-ability-skill-type.job"), "#ac1313"];
            case 3:
                return [__("soa.character-ability-skill-type.support"), "#6ad6b9"];
            case 4:
                return [__("soa.character-ability-skill-type.support2"), "#6ad6b9"];
            default:
                PushDC::dispatchSync("[AliceHelper:GetCharacterAbilitySkillTypeName] AbilitySkillType not init: {$effectType}")->onQueue('LOG');
                return ["Unknower", "text-mute"];
        }
    }

    public static function GenerateJsonData4Js(string $json_name, $params)
    {
        $region = request()->region;
        $data = null;
        if ($params === null) {
            return json_encode($data);
        }
        $build_struct = fn($array, $is_key = false) => implode("\x01", array_map(function ($item) use ($is_key) {
            if ($is_key) {
                return $item;
            }

            if (is_string($item)) {
                return 's' . str_replace("\x01", "\\x01", $item);
            } elseif (is_integer($item)) {
                return 'i' . $item;
            } elseif (is_bool($item)) {
                return 'b' . ($item ? 'T' : 'F');
            } elseif (is_array($item)) {
                return 'l' . implode(',', $item);
            } elseif ($item == null) {
                return 'vNil';
            } else {
                return 'v' . $item;
            }
        }, $array));
        switch ($json_name) {
            case 'alice-quest-areas':
                [$alice_quest_area_group_mst] = AliceModel::GetMstByIds([48]);

                $alice_quest_area_groups = [];
                $alice_quest_area_group_struct = ['id', 'name', 'type', 'uid', 'pic', 'url', 'atk', 'atk_m', 'def', 'def_m', 'rarity', 'sell_price', 'merge_exp', 'skill_exp', 'total_power', 'quest_skill', 'auto_skill', 'front_skill', 'art', 'quest_art', 'protector_skill', 'set_effect_series_id'];

                $data = [
                    'i18n' => [
                    ],
                    'data' => [
                        'alice_quest_area_groups' => [
                            "sk" => $build_struct($alice_quest_area_group_struct, true),
                            "sv" => $alice_quest_area_groups,
                        ],
                    ],
                    'version_info' => [
                        'Alice Quest Area Group Mst' => $alice_quest_area_group_mst ? $alice_quest_area_group_mst->version : 'ERR',
                    ],
                ];
                break;
            case 'card-detail':
                [$card_mst, $card_story_mst, $skill_mst, $art_mst, $protector_skill_mst, $set_effect_series_mst, $card_evolution_mst, $item_mst] = AliceModel::GetMstByIds([9, 25, 14, 5, 31, 30, 61, 1]);

                $cards = [];
                $cardIds = [];
                $card_others = [];
                $cardUniqueIds = [];
                $card_struct = ['id', 'name', 'type', 'uid', 'pic', 'url', 'atk', 'atk_m', 'def', 'def_m', 'rarity', 'sell_price', 'merge_exp', 'skill_exp', 'total_power', 'quest_skill', 'auto_skill', 'front_skill', 'art', 'quest_art', 'protector_skill', 'set_effect_series_id'];
                $card_display_values = [
                    $build_struct(['atk']),
                    $build_struct(['atk_m']),
                    $build_struct(['def']),
                    $build_struct(['def_m']),
                    $build_struct(['total_power']),
                ];
                $card_display_value_struct = ['key'];
                $card_storys = [];
                $card_story_struct = ['step', 'story'];
                $skillIds = [];
                $skills = [];
                $skill_struct = ['id', 'name', 'sp', 'description'];
                $artIds = [];
                $arts = [];
                $art_struct = ['id', 'name', 'sp', 'description', 'duration', 'lead_time'];
                $protectorSkillIds = [];
                $protector_skills = [];
                $protector_skill_struct = ['id', 'name', 'description'];
                $setEffectSeriesIds = [];
                $set_effect_series = [];
                $set_effect_series_struct = ['id', 'name1', 'name2', 'name3', 'name4', 'skill_id', 'card_uid1', 'card_uid2', 'card_uid3', 'card_uid4'];
                $card_evolutions = [];
                $card_evolution_struct = ['card_id', 'item1', 'item2', 'item3', 'item4', 'item5', 'item_num1', 'item_num2', 'item_num3', 'item_num4', 'item_num5', 'card_next_id', 'money'];
                $itemIds = [];
                $items = [];
                $item_struct = ['id', 'pic', 'name'];

                if ($card_mst) {
                    foreach ($card_mst->data as $card) {
                        if ($card['cardUniqueId'] != $params) {
                            continue;
                        }

                        $_card = [];
                        $ext = [];
                        switch ($card['cardType']) {
                            case 1:
                                $skillIds[] = $card['frontSkillMstId'];
                                $skillIds[] = $card['autoSkillMstId'];
                                $skillIds[] = $card['questSkillMstId'];
                                $ext = [
                                    // "lv" => $card['maxLevel'],
                                    "atk" => $card['maxAttack'],
                                    "atk_m" => $card['maxMagicAttack'],
                                    "def" => $card['maxDefence'],
                                    "def_m" => $card['maxMagicDefence'],
                                    "total_power" => $card['maxAttack'] + $card['maxMagicAttack'] + $card['maxDefence'] + $card['maxMagicDefence'],
                                    "quest_skill" => $card['questSkillMstId'],
                                    "auto_skill" => $card['autoSkillMstId'],
                                    "front_skill" => $card['frontSkillMstId'],
                                ];
                                break;
                            case 3:
                                $artIds[] = $card['artMstId'];
                                $artIds[] = $card['questArtMstId'];
                                $ext = [
                                    // "lv" => $card['maxLevel'],
                                    "atk" => $card['maxAttack'],
                                    "atk_m" => $card['maxMagicAttack'],
                                    "def" => $card['maxDefence'],
                                    "def_m" => $card['maxMagicDefence'],
                                    "total_power" => $card['maxAttack'] + $card['maxMagicAttack'] + $card['maxDefence'] + $card['maxMagicDefence'],
                                    'art' => $card['artMstId'],
                                    'quest_art' => $card['questArtMstId'],
                                ];
                                break;
                            case 2:
                                $protectorSkillIds[] = $card['protectorSkillMstId'];
                                $setEffectSeriesIds[] = $card['setEffectSeriesId'];
                                $ext = [
                                    "def" => $card['maxDefence'],
                                    "def_m" => $card['maxMagicDefence'],
                                    "total_power" => $card['maxAttack'] + $card['maxMagicAttack'] + $card['maxDefence'] + $card['maxMagicDefence'],
                                    'protector_skill' => $card['protectorSkillMstId'],
                                    'set_effect_series_id' => $card['setEffectSeriesId'],
                                ];
                                $card_display_values = [
                                    $build_struct(['def']),
                                    $build_struct(['def_m']),
                                    $build_struct(['total_power']),
                                ];
                                break;
                            case 5:
                            case 7:
                                $ext = [
                                    "merge_exp" => $card['materialMergeExp'],
                                    "skill_exp" => $card['materialSkillExp'],
                                ];
                                $card_display_values = [
                                    $build_struct(['merge_exp']),
                                    $build_struct(['skill_exp']),
                                ];
                                break;
                            case 6:
                                $ext = [
                                    "sell_price" => $card['defaultSellPrice'],
                                ];
                                $card_display_values = [
                                    $build_struct(['sell_price']),
                                ];
                                break;
                            default:
                                // PushDC::dispatch("[AliceHelper:GenerateJsonData4Js] cardType not init: {$card['cardType']}")->onQueue('LOG');
                                break;
                        }
                        foreach ($card_struct as $struct_key) {
                            switch ($struct_key) {
                                case 'pic':
                                    $_card[] = self::GetSINoImageWithUrlPath('ab/' . $card['assetBundleName'] . '/' . $card['resourceName'] . '.png');
                                    break;
                                case 'id':
                                    $_card[] = $card['cardMstId'];
                                    break;
                                case 'type':
                                    $_card[] = $card['cardType'];
                                    break;
                                default:
                                    if (isset($ext[$struct_key])) {
                                        $_card[] = $ext[$struct_key];
                                    } else {
                                        $_card[] = isset($card[$struct_key]) ? $card[$struct_key] : null;
                                    }
                                    break;
                            }
                        }
                        $cards[] = $build_struct($_card);
                        $cardIds[] = $card['cardMstId'];
                    }
                }

                if ($card_story_mst) {
                    foreach ($card_story_mst->data as $card_story) {
                        if ($card_story['cardUniqueId'] != $params) {
                            continue;
                        }

                        $_card_story = [];
                        foreach ($card_story_struct as $struct_key) {
                            switch ($struct_key) {
                                default:
                                    $_card_story[] = isset($card_story[$struct_key]) ? $card_story[$struct_key] : null;
                                    break;
                            }
                        }
                        $card_storys[] = $build_struct($_card_story);
                    }
                }

                if ($set_effect_series_mst) {
                    foreach ($set_effect_series_mst->data as $set_effect_series_data) {
                        if (!in_array($set_effect_series_data['setEffectSeriesMstId'], $setEffectSeriesIds)) {
                            continue;
                        }
                        $_set_effect_series_data = [];
                        $skillIds[] = $set_effect_series_data['skillMstId']; // 套裝技能
                        foreach ($set_effect_series_struct as $struct_key) {
                            switch ($struct_key) {
                                case 'id':
                                    $_set_effect_series_data[] = $set_effect_series_data['setEffectSeriesMstId'];
                                    break;
                                case 'name1':
                                    $_set_effect_series_data[] = $set_effect_series_data['armName'];
                                    break;
                                case 'name2':
                                    $_set_effect_series_data[] = $set_effect_series_data['footName'];
                                    break;
                                case 'name3':
                                    $_set_effect_series_data[] = $set_effect_series_data['headName'];
                                    break;
                                case 'name4':
                                    $_set_effect_series_data[] = $set_effect_series_data['breastName'];
                                    break;
                                case 'card_uid1':
                                    $_set_effect_series_data[] = $set_effect_series_data['armCardUniqueId'];
                                    $cardUniqueIds[] = $set_effect_series_data['armCardUniqueId'];
                                    break;
                                case 'card_uid2':
                                    $_set_effect_series_data[] = $set_effect_series_data['footCardUniqueId'];
                                    $cardUniqueIds[] = $set_effect_series_data['footCardUniqueId'];
                                    break;
                                case 'card_uid3':
                                    $_set_effect_series_data[] = $set_effect_series_data['headCardUniqueId'];
                                    $cardUniqueIds[] = $set_effect_series_data['headCardUniqueId'];
                                    break;
                                case 'card_uid4':
                                    $_set_effect_series_data[] = $set_effect_series_data['breastCardUniqueId'];
                                    $cardUniqueIds[] = $set_effect_series_data['breastCardUniqueId'];
                                    break;
                                case 'skill_id':
                                    $_set_effect_series_data[] = $set_effect_series_data['skillMstId'];
                                    break;
                                default:
                                    $_protector_skill[] = isset($set_effect_series_data[$struct_key]) ? $set_effect_series_data[$struct_key] : null;
                                    break;
                            }
                        }
                        $set_effect_series[] = $build_struct($_set_effect_series_data);
                    }
                }

                if ($skill_mst) {
                    foreach ($skill_mst->data as $skill) {
                        if (!in_array($skill['skillMstId'], $skillIds)) {
                            continue;
                        }
                        $_skill = [];
                        foreach ($skill_struct as $struct_key) {
                            switch ($struct_key) {
                                case 'id':
                                    $_skill[] = $skill['skillMstId'];
                                    break;
                                default:
                                    $_skill[] = isset($skill[$struct_key]) ? $skill[$struct_key] : null;
                                    break;
                            }
                        }
                        $skills[] = $build_struct($_skill);
                    }
                }

                if ($art_mst) {
                    foreach ($art_mst->data as $art) {
                        if (!in_array($art['artMstId'], $artIds)) {
                            continue;
                        }
                        $_art = [];
                        foreach ($art_struct as $struct_key) {
                            switch ($struct_key) {
                                case 'id':
                                    $_art[] = $art['artMstId'];
                                    break;
                                case 'lead_time':
                                    $_art[] = secondsToMinutesAndSeconds($art['leadTime']);
                                    break;
                                case 'duration':
                                    $_art[] = secondsToMinutesAndSeconds($art['duration']);
                                    break;
                                default:
                                    $_art[] = isset($art[$struct_key]) ? $art[$struct_key] : null;
                                    break;
                            }
                        }
                        $arts[] = $build_struct($_art);
                    }
                }

                if ($protector_skill_mst) {
                    foreach ($protector_skill_mst->data as $protector_skill) {
                        if (!in_array($protector_skill['protectorSkillMstId'], $protectorSkillIds)) {
                            continue;
                        }
                        $_protector_skill = [];
                        foreach ($protector_skill_struct as $struct_key) {
                            switch ($struct_key) {
                                case 'id':
                                    $_protector_skill[] = $protector_skill['protectorSkillMstId'];
                                    break;
                                default:
                                    $_protector_skill[] = isset($protector_skill[$struct_key]) ? $protector_skill[$struct_key] : null;
                                    break;
                            }
                        }
                        $protector_skills[] = $build_struct($_protector_skill);
                    }
                }

                if ($cardUniqueIds) {
                    if ($card_mst) {
                        foreach ($card_mst->data as $card) {
                            if (!in_array($card['cardUniqueId'], $cardUniqueIds)) {
                                continue;
                            }

                            $_card = [];
                            foreach ($card_struct as $struct_key) {
                                switch ($struct_key) {
                                    case 'pic':
                                        $_card[] = self::GetSINoImageWithUrlPath('ab/' . $card['assetBundleName'] . '/' . $card['resourceName'] . '.png');
                                        break;
                                    case 'type':
                                        $_card[] = $card['cardType'];
                                        break;
                                    case 'url':
                                        $_card[] = route('db.sinoalice.region.card.detail', [
                                            'region' => request()->route('region'),
                                            'cardUniqueId' => $card['cardUniqueId'],
                                        ]);
                                        break;
                                    case 'uid':
                                        $_card[] = $card['cardUniqueId'];
                                        break;
                                    default:
                                        $_card[] = isset($card[$struct_key]) ? $card[$struct_key] : null;
                                        break;
                                }
                            }
                            $card_others[] = $build_struct($_card);
                        }
                    }
                }

                if ($cardIds && $card_evolution_mst) {
                    foreach ($card_evolution_mst->data as $card_evolution) {
                        if (!in_array($card_evolution['cardMstId'], $cardIds)) {
                            continue;
                        }

                        $_card_evolution = [];
                        foreach ($card_evolution_struct as $struct_key) {
                            switch ($struct_key) {
                                case "card_id":
                                    $_card_evolution[] = $card_evolution["cardMstId"];
                                    break;
                                case "card_next_id":
                                    $_card_evolution[] = $card_evolution["evolvedCardMstId"];
                                    break;
                                case "item1":
                                    $_card_evolution[] = $card_evolution["itemMstId1"];
                                    $itemIds[] = $card_evolution["itemMstId1"];
                                    break;
                                case "item2":
                                    $_card_evolution[] = $card_evolution["itemMstId2"];
                                    $itemIds[] = $card_evolution["itemMstId2"];
                                    break;
                                case "item3":
                                    $_card_evolution[] = $card_evolution["itemMstId3"];
                                    $itemIds[] = $card_evolution["itemMstId3"];
                                    break;
                                case "item4":
                                    $_card_evolution[] = $card_evolution["itemMstId4"];
                                    $itemIds[] = $card_evolution["itemMstId4"];
                                    break;
                                case "item5":
                                    $_card_evolution[] = $card_evolution["itemMstId5"];
                                    $itemIds[] = $card_evolution["itemMstId5"];
                                    break;
                                case "item_num1":
                                    $_card_evolution[] = $card_evolution["itemMstNum1"];
                                    break;
                                case "item_num2":
                                    $_card_evolution[] = $card_evolution["itemMstNum2"];
                                    break;
                                case "item_num3":
                                    $_card_evolution[] = $card_evolution["itemMstNum3"];
                                    break;
                                case "item_num4":
                                    $_card_evolution[] = $card_evolution["itemMstNum4"];
                                    break;
                                case "item_num5":
                                    $_card_evolution[] = $card_evolution["itemMstNum5"];
                                    break;
                                default:
                                    $_card_evolution[] = isset($card_evolution[$struct_key]) ? $card_evolution[$struct_key] : null;
                                    break;
                            }
                        }
                        $card_evolutions[] = $build_struct($_card_evolution);
                    }
                }

                if ($itemIds && $item_mst) {
                    foreach ($item_mst->data as $item) {
                        if (!in_array($item['itemMstId'], $itemIds)) {
                            continue;
                        }

                        $_item = [];
                        foreach ($item_struct as $struct_key) {
                            switch ($struct_key) {
                                case "id":
                                    $_item[] = $item["itemMstId"];
                                    break;
                                case "pic":
                                    $_item[] = self::GetSINoImageWithUrlPath('ab/' . $item['assetBundleName'] . '/' . $item['resourceName'] . '.png');
                                    break;
                                default:
                                    $_item[] = isset($item[$struct_key]) ? $item[$struct_key] : null;
                                    break;
                            }
                        }
                        $items[] = $build_struct($_item);
                    }
                }

                $data = [
                    'i18n' => [
                        'card-list--card-type--atk' => __('soa.card-list--card-type.atk'),
                        'card-list--card-type--atk_m' => __('soa.card-list--card-type.atk_m'),
                        'card-list--card-type--def' => __('soa.card-list--card-type.def'),
                        'card-list--card-type--def_m' => __('soa.card-list--card-type.def_m'),
                        'card-list--card-type--total_power' => __('soa.card-list--card-type.total_power'),
                        'card-list--card-type--merge_exp' => __('soa.card-list--card-type.merge_exp'),
                        'card-list--card-type--skill_exp' => __('soa.card-list--card-type.skill_exp'),
                        'card-list--card-type--sell_price' => __('soa.card-list--card-type.sell_price'),
                        'card-list--card-type--type' => __('soa.card-list--card-type.type'),
                        'card-list--card-type--description' => __('soa.card-list--card-type.description'),
                        'card-list--card-type--description' => __('soa.card-list--card-type.description'),
                        'card-detail--quest_skill' => __('soa.card-detail--quest_skill'),
                        'card-detail--front_skill' => __('soa.card-detail--front_skill'),
                        'card-detail--auto_skill' => __('soa.card-detail--auto_skill'),
                        'card-detail--art' => __('soa.card-detail--front_skill'),
                        'card-detail--quest_art' => __('soa.card-detail--quest_skill'),
                        'card-detail--lead-time' => __('soa.card-detail--lead-time'),
                        'card-detail--duration' => __('soa.card-detail--duration'),
                        'card-detail--protector_skill' => __('soa.card-detail--protector_skill'),
                        'card-detail--set_effect' => __('soa.card-detail--set_effect'),
                        'card-detail--evo-item--num' => __('soa.card-detail--evo-item--num'),
                        'card-detail--evo-item--info' => __('soa.card-detail--evo-item--info'),
                        'card-detail--evo-item--money' => __('soa.card-detail--evo-item--money'),
                    ],
                    'data' => [
                        'cards' => [
                            "sk" => $build_struct($card_struct, true),
                            "sv" => $cards,
                        ],
                        'card_storys' => [
                            "sk" => $build_struct($card_story_struct, true),
                            "sv" => $card_storys,
                        ],
                        'card_display_values' => [
                            "sk" => $build_struct($card_display_value_struct, true),
                            "sv" => $card_display_values,
                        ],
                        'skills' => [
                            "sk" => $build_struct($skill_struct, true),
                            "sv" => $skills,
                        ],
                        'arts' => [
                            "sk" => $build_struct($art_struct, true),
                            "sv" => $arts,
                        ],
                        'protector_skills' => [
                            "sk" => $build_struct($protector_skill_struct, true),
                            "sv" => $protector_skills,
                        ],
                        'set_effect_series' => [
                            "sk" => $build_struct($set_effect_series_struct, true),
                            "sv" => $set_effect_series,
                        ],
                        'card_others' => [
                            "sk" => $build_struct($card_struct, true),
                            "sv" => $card_others,
                        ],
                        'card_evolutions' => [
                            "sk" => $build_struct($card_evolution_struct, true),
                            "sv" => $card_evolutions,
                        ],
                        'items' => [
                            "sk" => $build_struct($item_struct, true),
                            "sv" => $items,
                        ],
                    ],
                    'version_info' => [
                        'Card Mst' => $card_mst ? $card_mst->version : 'ERR',
                        'Card Story Mst' => $card_story_mst ? $card_story_mst->version : 'ERR',
                        'Skill Mst' => $skill_mst ? $skill_mst->version : 'ERR',
                        'Art Mst' => $art_mst ? $art_mst->version : 'ERR',
                        'Protector Skill Mst' => $protector_skill_mst ? $protector_skill_mst->version : 'ERR',
                        'Set Effect Series Mst' => $set_effect_series_mst ? $set_effect_series_mst->version : 'ERR',
                        'Card Evolution Mst' => $card_evolution_mst ? $card_evolution_mst->version : 'ERR',
                        'Item Mst' => $item_mst ? $item_mst->version : 'ERR',
                    ],
                ];
                break;
            case 'card-list':
                [$card_mst] = AliceModel::GetMstByIds([9]);

                $cards = [];
                $card_struct = ['name', 'type', 'pic', 'url', 'atk', 'atk_m', 'def', 'def_m', 'rarity', 'sell_price', 'merge_exp', 'skill_exp', 'total_power', 'description'];
                $card_types = [
                    $build_struct(['武器', [1], [], ['atk', 'atk_m', 'def', 'def_m', 'total_power']]),
                    $build_struct(['防具', [2], [], ['def', 'def_m', 'total_power']]),
                    $build_struct(['ナイトメア', [3], [], ['atk', 'atk_m', 'def', 'def_m', 'total_power']]),
                    $build_struct(['強化素材', [5, 7], [], ['merge_exp', 'skill_exp', 'description']]),
                    $build_struct(['売卻素材', [6], [], ['sell_price', 'description']]),
                    $build_struct(['突破素材', [4, 8, 9, 10, 13], [], ['description']]),
                    $build_struct(['其他', [], [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 13], ['type', 'description']]),
                ];
                $card_type_struct = ['name', 'includes', 'excludes', 'display_fields'];
                $card_raritys = [
                    $build_struct(['C', 1]),
                    $build_struct(['B', 2]),
                    $build_struct(['A', 3]),
                    $build_struct(['S', 4]),
                    $build_struct(['SS', 5]),
                    $build_struct(['L', 6]),
                    $build_struct(['LL', 7]),
                ];
                $card_rarity_struct = ['name', 'rarity'];
                $card_sorts = [
                    $build_struct(['atk']),
                    $build_struct(['atk_m']),
                    $build_struct(['def']),
                    $build_struct(['def_m']),
                    $build_struct(['total_power']),
                    $build_struct(['sell_price']),
                    $build_struct(['merge_exp']),
                    $build_struct(['skill_exp']),
                ];
                $card_sort_struct = ['name'];

                if ($card_mst) {
                    foreach ($card_mst->data as $card) {
                        $_card = [];
                        $ext = [];
                        switch ($card['cardType']) {
                            case 1:
                            case 3:
                                $ext = [
                                    // "lv" => $card['maxLevel'],
                                    "atk" => $card['maxAttack'],
                                    "atk_m" => $card['maxMagicAttack'],
                                    "def" => $card['maxDefence'],
                                    "def_m" => $card['maxMagicDefence'],
                                    "total_power" => $card['maxAttack'] + $card['maxMagicAttack'] + $card['maxDefence'] + $card['maxMagicDefence'],
                                ];
                                break;
                            case 2:
                                $ext = [
                                    "def" => $card['maxDefence'],
                                    "def_m" => $card['maxMagicDefence'],
                                    "total_power" => $card['maxAttack'] + $card['maxMagicAttack'] + $card['maxDefence'] + $card['maxMagicDefence'],
                                ];
                                break;
                            case 5:
                            case 7:
                                $ext = [
                                    "merge_exp" => $card['materialMergeExp'],
                                    "skill_exp" => $card['materialSkillExp'],
                                ];
                                break;
                            case 6:
                                $ext = [
                                    "sell_price" => $card['defaultSellPrice'],
                                ];
                                break;
                            default:
                                // PushDC::dispatch("[AliceHelper:GenerateJsonData4Js] cardType not init: {$card['cardType']}")->onQueue('LOG');
                                break;
                        }
                        foreach ($card_struct as $struct_key) {
                            switch ($struct_key) {
                                case 'pic':
                                    $_card[] = self::GetSINoImageWithUrlPath('ab/' . $card['assetBundleName'] . '/' . $card['resourceName'] . '.png');
                                    break;
                                case 'url':
                                    $_card[] = route('db.sinoalice.region.card.detail', [
                                        'region' => request()->route('region'),
                                        'cardUniqueId' => $card['cardUniqueId'],
                                    ]);
                                    break;
                                case 'type':
                                    $_card[] = $card['cardType'];
                                    break;
                                default:
                                    if (isset($ext[$struct_key])) {
                                        $_card[] = $ext[$struct_key];
                                    } else {
                                        $_card[] = isset($card[$struct_key]) ? $card[$struct_key] : null;
                                    }
                                    break;
                            }
                        }
                        $cards[] = $build_struct($_card);
                    }
                }

                $data = [
                    'i18n' => [
                        'card-list--card-type--atk' => __('soa.card-list--card-type.atk'),
                        'card-list--card-type--atk_m' => __('soa.card-list--card-type.atk_m'),
                        'card-list--card-type--def' => __('soa.card-list--card-type.def'),
                        'card-list--card-type--def_m' => __('soa.card-list--card-type.def_m'),
                        'card-list--card-type--total_power' => __('soa.card-list--card-type.total_power'),
                        'card-list--card-type--merge_exp' => __('soa.card-list--card-type.merge_exp'),
                        'card-list--card-type--skill_exp' => __('soa.card-list--card-type.skill_exp'),
                        'card-list--card-type--sell_price' => __('soa.card-list--card-type.sell_price'),
                        'card-list--card-type--type' => __('soa.card-list--card-type.type'),
                        'card-list--card-type--description' => __('soa.card-list--card-type.description'),
                        'card-list--card-type--description' => __('soa.card-list--card-type.description'),
                        'card-list--filter--card-type' => __('soa.card-list--filter.card-type'),
                        'card-list--filter--card-rarity' => __('soa.card-list--filter.card-rarity'),
                    ],
                    'data' => [
                        'cards' => [
                            "sk" => $build_struct($card_struct, true),
                            "sv" => $cards,
                        ],
                        'card_types' => [
                            "sk" => $build_struct($card_type_struct, true),
                            "sv" => $card_types,
                        ],
                        'card_raritys' => [
                            "sk" => $build_struct($card_rarity_struct, true),
                            "sv" => $card_raritys,
                        ],
                        'card_sorts' => [
                            "sk" => $build_struct($card_sort_struct, true),
                            "sv" => $card_sorts,
                        ],
                    ],
                    'version_info' => [
                        'Card Mst' => $card_mst ? $card_mst->version : 'ERR',
                    ],
                ];
                break;
            case 'gvg-ranking':
                $currentCampaignId = isset($params['currentCampaignId']) ? $params['currentCampaignId'] : null;
                $beforeCampaignId = isset($params['beforeCampaignId']) ? $params['beforeCampaignId'] : null;
                $afterCampaignId = isset($params['afterCampaignId']) ? $params['afterCampaignId'] : null;
                $event_unlock = false;
                if (isset($params['gvgEventScheduleData']['dispRankingStartDate'])) {
                    $event_unlock = $params['gvgEventScheduleData']['dispRankingStartDate'] >= time();
                }
                $query = [
                    'gvgEventId' => $currentCampaignId,
                    'server' => AliceHelper::GetServerType($region),
                ];
                $navigation = [
                    'newer' => $afterCampaignId,
                    'older' => $beforeCampaignId,
                ];
                $rcs = [GvgRanking::where($query)->count()];
                $legs = GvgRanking::where($query)->distinct('leagueId')->pluck('leagueId');
                if (count($legs) > 1) {
                    for ($i = 0; $i < count($legs); $i++) {
                        $rcs[] = GvgRanking::where(array_merge($query, [
                            'leagueId' => $legs[$i],
                        ]))->count();
                    }
                }
                $data = [
                    'i18n' => [
                        'soa.gvg-rankings--guild--no-data' => __('soa.gvg-rankings--guild--no-data'),
                        'soa.gvg-rankings--nav-older' => __('soa.gvg-rankings--nav-older'),
                        'soa.gvg-rankings--nav-newer' => __('soa.gvg-rankings--nav-newer'),
                        'soa.gvg-page--info-view--title' => __('soa.gvg-page--info-view--title'),
                        'soa.gvg-rankings--view-tab--heads.name' => __('soa.gvg-rankings--view-tab--heads.name'),
                        'soa.gvg-rankings--view-tab--heads.pt' => __('soa.gvg-rankings--view-tab--heads.pt'),
                        'soa.gvg-rankings--view-tab--heads.time-team' => __('soa.gvg-rankings--view-tab--heads.time-team'),
                        'soa.gvg-rankings--view-tab--heads.league' => __('soa.gvg-rankings--view-tab--heads.league'),
                        'soa.gvg-rankings--view-status.nil' => __('soa.gvg-rankings--view-status.nil'),
                        'soa.gvg-rankings--view-status.waiting' => __('soa.gvg-rankings--view-status.waiting'),
                        'soa.gvg-rankings--view-status.no-data' => __('soa.gvg-rankings--view-status.no-data'),
                        'soa.gvg-rankings--view-status.failed' => __('soa.gvg-rankings--view-status.failed'),
                        'soa.gvg-rankings--view-status.title' => __('soa.gvg-rankings--view-status.title'),
                        'soa.gvg-rankings--view-status.unknown' => __('soa.gvg-rankings--view-status.unknown'),
                        'soa.gvg-rankings--view-tab--heads.rk' => __('soa.gvg-rankings--view-tab--heads.rk'),
                        'soa.gvg-rankings--dear-sakura--desc' => __('soa.gvg-rankings--dear-sakura--desc'),
                    ],
                    'data' => [
                        'eventId' => $currentCampaignId,
                        'navigation' => $navigation,
                        'event_unlock' => $event_unlock,
                        'rankings' => $rcs,
                        'leagues' => $legs,
                    ],
                    'end_point' => [
                        'api.soa-gvg.rankings' => route('db.sinoalice.region.api.ranking4eid', [
                            'region' => request()->route('region'),
                            'eventId' => ':eventId',
                        ]),
                        'api.soa-gvg.guild.rankings' => route('db.sinoalice.region.api.ranking4gid', [
                            'region' => request()->route('region'),
                            'guildId' => ':guildId',
                        ]),
                        'page.soa.gvg.rankings' => route('db.sinoalice.region.gvg.ranking4id', [
                            'region' => request()->route('region'),
                            'eventId' => ':eventId',
                        ]),
                    ],
                ];
                break;
            case "character-list":
                [$character_mst] = AliceModel::GetMstByIds([27]);
                $characters = [];
                $character_struct = ['name', 'characterUniqueName', 'img', 'url', 'disableStanding', 'isAvailable', 'collaborationId'];

                if ($character_mst) {
                    foreach ($character_mst->data as $character) {
                        $_character = [];
                        foreach ($character_struct as $struct_key) {
                            if ($struct_key == 'img') {
                                $_character[] = base_url() . "/db/sinoalice/en/images/ab/{$character['assetBundleName']}/{$character['resourceName']}.png";
                            } elseif ($struct_key == "url") {
                                $_character[] = route('db.sinoalice.region.chara.detail', [
                                    'region' => request()->route('region'),
                                    'charaId' => $character['characterMstId'],
                                ]);
                            } else {
                                $_character[] = isset($character[$struct_key]) ? $character[$struct_key] : null;
                            }
                        }
                        $characters[] = $build_struct($_character);
                    }
                }
                $data = [
                    'i18n' => [
                    ],
                    'data' => [
                        'characters' => [
                            "sk" => $build_struct($character_struct, true),
                            "sv" => $characters,
                        ],
                    ],
                    'version_info' => [
                        'Character Mst' => $character_mst ? $character_mst->version : 'ERR',
                    ],
                    'end_point' => [
                    ],
                ];
                break;
            case "character-detail":
                $hasFavorite = false;
                $storyChunks = [];
                $cleanStorys = [];
                $medias = [];
                if (auth()->check()) {
                    $user = auth()->user();
                    $hasFavorite = CharacterFavorite::where([
                        'accountId' => $user->accountId,
                        'characterMstId' => $params["characterMstId"],
                    ])->exists();
                }
                if ($params["clearStory"]) {
                    foreach ($params["clearStory"] as $_clearStory) {
                        $charaImg = base_url() . "/db/sinoalice/jp/images/ab/" . $_clearStory['assetBundleName'] . "/" . $_clearStory['thumbResourceName'] . ".png";
                        $voiceUrl = base_url() . "/db/sinoalice/jp/cri/" . $_clearStory['voiceQueueSheet'] . "/" . $_clearStory['voiceQueueName'];
                        if (!in_array($charaImg, $medias)) {
                            $medias[] = $charaImg;
                        }

                        if (!in_array($voiceUrl, $medias)) {
                            $medias[] = $voiceUrl;
                        }

                        $charaImgSeq = array_search($charaImg, $medias);
                        $voiceUrlSeq = array_search($voiceUrl, $medias);
                        $cleanStoryData = json_encode([
                            "st" => $_clearStory['storyText'],
                            "im" => $charaImgSeq,
                            "vo" => $voiceUrlSeq,
                        ]);
                        $salt = random_bytes(16);
                        $data = $cleanStoryData;
                        $sign = random_bytes(16);
                        $curve25519 = new Curve25519();
                        $selfKey = pack('C*', ...json_decode(getenv("LEGY_ENC_V3.4SOA_CLEARSTORY_PRIV_KEY"), true)); // PRIV
                        $senderKey = pack('C*', ...[
                            167, 85, 134, 248, 94, 203, 44, 42, 186, 171, 145, 236, 75, 5, 19, 119,
                            88, 63, 153, 70, 243, 115, 130, 70, 224, 242, 95, 5, 94, 5, 19, 170,
                        ]); // PRIV
                        $pSelfKey = $curve25519->publicKey($selfKey); // PUBLIC
                        $pSenderKey = $curve25519->publicKey($senderKey); // PUBLIC
                        $sharedKey = $curve25519->sharedKey($selfKey, $pSenderKey);
                        $sha = hash_init('sha256');
                        hash_update($sha, $sharedKey);
                        hash_update($sha, $salt);
                        hash_update($sha, 'Key');
                        $gcmKey = hash_final($sha, true);
                        $aad = "SINoALICE_DSDB_{$_clearStory['cleaningStoryMstId']}_{$_clearStory['characterUniqueId']}_CLEANSTORY";
                        $tag = "";
                        $encrypted = openssl_encrypt($data, "aes-256-gcm", $gcmKey, OPENSSL_RAW_DATA, $sign, $tag, $aad);
                        $encData = base64_encode($encrypted . $tag);
                        $senderKeyId = base64_encode(pack('N', $_clearStory['cleaningStoryMstId']));
                        $receiverKeyId = base64_encode(pack('N', $_clearStory['characterUniqueId']));
                        $cleanStorys[] = [base64_encode($salt), $encData, base64_encode($sign), $senderKeyId, $receiverKeyId, base64_encode($pSelfKey)];
                    }
                }
                if ($params["characterStory"]) {
                    // like e2ee.
                    foreach ($params["characterStory"] as $characterStory) {
                        $salt = random_bytes(16);
                        $data = $characterStory['story'];
                        $sign = random_bytes(16);
                        $curve25519 = new Curve25519();
                        $selfKey = pack('C*', ...json_decode(getenv("LEGY_ENC_V3.4SOA_CHARASTORY_PRIV_KEY"), true)); // PRIV
                        $senderKey = pack('C*', ...[
                            127, 45, 32, 21, 10, 98, 97, 84, 7, 5, 54, 201, 31, 5, 19, 33,
                            247, 49, 125, 54, 111, 71, 69, 58, 54, 210, 100, 44, 34, 5, 19, 53,
                        ]); // PRIV
                        $pSelfKey = $curve25519->publicKey($selfKey); // PUBLIC
                        $pSenderKey = $curve25519->publicKey($senderKey); // PUBLIC
                        $sharedKey = $curve25519->sharedKey($selfKey, $pSenderKey);
                        $sha = hash_init('sha256');
                        hash_update($sha, $sharedKey);
                        hash_update($sha, $salt);
                        hash_update($sha, 'Key');
                        $gcmKey = hash_final($sha, true);
                        $aad = "SINoALICE_DSDB_{$characterStory['characterStoryMstId']}_{$characterStory['characterMstId']}_CHARASTORY";
                        $tag = "";
                        $encrypted = openssl_encrypt($data, "aes-256-gcm", $gcmKey, OPENSSL_RAW_DATA, $sign, $tag, $aad);
                        $encData = base64_encode($encrypted . $tag);
                        $senderKeyId = base64_encode(pack('N', $characterStory['characterStoryMstId']));
                        $receiverKeyId = base64_encode(pack('N', $characterStory['characterMstId']));
                        $storyChunks[] = [base64_encode($salt), $encData, base64_encode($sign), $senderKeyId, $receiverKeyId, base64_encode($pSelfKey)];
                    }
                }
                $data = [
                    'i18n' => [
                        'soa.character-detail--story' => __('soa.character-detail--story'),
                        'soa.character-detail--need-fav' => __('soa.character-detail--need-fav'),
                        'soa.character-detail--clean-story' => __('soa.character-detail--clean-story'),
                    ],
                    'data' => [
                        "hasFavorite" => $hasFavorite,
                        "storyChunks" => $storyChunks,
                        "cleanStoryChunks" => $cleanStorys,
                        "medias" => $medias,
                    ],
                    'end_point' => [
                        "soa-api.character.favorite" => route('db.sinoalice.region.chara.favorite', [
                            'region' => request()->route('region'),
                            'charaId' => $params["characterMstId"],
                        ]),
                    ],
                ];
                break;
        }
        if ($data) {
            if (isset($data['i18n'])) {
                $data['i18n']['common.time.remaining'] = __('common.time.remaining');
                $data['i18n']['common.countdown.days'] = __('common.countdown.days');
                $data['i18n']['common.countdown.hours'] = __('common.countdown.hours');
                $data['i18n']['common.countdown.minutes'] = __('common.countdown.minutes');
                $data['i18n']['common.countdown.seconds'] = __('common.countdown.seconds');
            }
        }
        return json_encode($data);
    }

    public static function GetSINoImageWithUrlPath($urlPath)
    {
        return base_url() . "/db/sinoalice/" . request()->route('region') . "/images/{$urlPath}";
    }

    public static function GetGvgEventRankings($eventId, $is_now = false)
    {

    }

    public static function GetAliceDB($name)
    {
        $db = DB::connection('sinoalice');
        return $db->table($name);
    }

    public static function GetServerType($region)
    {
        switch ($region) {
            case 'tw':
                return 0;
            case 'jp':
                return 1;
            case 'en':
                return 2;
        }
        return -1;
    }

    public static function GetGvgTime($time)
    {
        $ss = [
            1,
            2,
            4,
            8,
            16,
            32,
            64,
            128,
            256,
            512,
            1024,
            2048,
            4096,
        ];
        if (in_array($time, $ss)) {
            return 'T' . array_search($time, $ss);
        }

        PushDC::dispatch("[Alice:GetGvgTime] gvg time not init: {$time}");
        return 'Unknown';
    }

    public static function GetCharacterSpines(array $character)
    {
        $characterSpines = [];
        [$character_mst] = AliceModel::GetMstByIds([27]);

        if ($character_mst) {
            foreach ($character_mst->data as $_character) {
                if ($_character["characterMstId"] == $character["characterMstId"]) {
                    continue;
                }

                if ($_character["characterUniqueId"] == $character["characterUniqueId"] && $_character["name"] == $character["name"]) {
                    $characterSpines[] = $_character;
                }
            }
        }
        return $characterSpines;
    }

    public static function GetCharacterByUniqueId($characterUniqueId)
    {
        static $character_mst_data;
        if (!$character_mst_data) {
            [$character_mst] = AliceModel::GetMstByIds([27]);
            if ($character_mst) {
                $character_mst_data = $character_mst->data;
            }
        }

        if ($character_mst_data) {
            foreach ($character_mst_data as $_cleaning_story) {
                if ($_cleaning_story['characterUniqueId'] == $characterUniqueId) {
                    return $_cleaning_story;
                }
            }
        }
        return null;
    }

    public static function GetBossStoryImageByCharacterUniqueId($characterUniqueId)
    {
        static $cleaning_story_mst_data;
        if (!$cleaning_story_mst_data) {
            [$cleaning_story_mst] = AliceModel::GetMstByIds([59]);
            if ($cleaning_story_mst) {
                $cleaning_story_mst_data = $cleaning_story_mst->data;
            }
        }

        if ($cleaning_story_mst_data) {
            foreach ($cleaning_story_mst_data as $_cleaning_story) {
                if ($_cleaning_story['characterUniqueId'] == $characterUniqueId) {
                    return self::GetSINoImageWithUrlPath('ab/' . $_cleaning_story['assetBundleName'] . '/' . $_cleaning_story['thumbResourceName'] . '.png');
                }
            }
        }
        return base_url() . "/web/img/nologinuser.jpg";
    }

    public static function GetQuestCharacterImage($questMapMstId, $characterUniqueId)
    {
        // https://yinmo.deachsword.com/db/sinoalice/jp/images/ab/questcharacter/questmapselection/AkazukinSelection001.png

        $alice_map_ids = [1, 2, 3, 4, 59, 173, 187, 206, 363, 365, 487, 576, 582, 605, 630, 639, 664, 681];
        // hatredmatchgirl hatred_1 impulse
        // questmapselection_1 questmapselectionsecond
        // questmapsinoalicePr
        // questmapdesire
        $maps = [
            1 => [
                'questcharacter/questmapimpulse',
                '001',
                [
                    'Ibarahime' => ['questcharacter/questmapimpulse', 'Ibara001'],
                    'Kaguyahime' => ['questcharacter/questmapimpulse', 'kaguya001'],
                    'Pinocchio' => ['questcharacter/questmapimpulse', 'Pinokio001'],
                ],
            ],
            3 => [
                'questcharacter/questmapimpulse',
                '001',
                [
                    'Ibarahime' => ['questcharacter/questmapimpulse', 'Ibara001'],
                    'Kaguyahime' => ['questcharacter/questmapimpulse', 'kaguya001'],
                    'Pinocchio' => ['questcharacter/questmapimpulse', 'Pinokio001'],

                    // 憎惡篇
                    'Mermaid' => ['questcharacter/questmaphatred', 'Mermaid001'],
                    'Dorothy' => ['questcharacter/questmaphatred', 'Dorothy001'],
                    'LittlePigs' => ['questcharacter/questmaphatred', 'ThreePigs001'],
                    'Aladdin' => ['questcharacter/questmaphatred', 'Aladdin001'],
                    'Rapunzel' => ['questcharacter/questmaphatred', 'Rapunzel001'],
                    'Hameln' => ['questcharacter/questmaphatred', 'Hameln001'],
                    'MatchGirl' => ['questcharacter/questmaphatredmatchgirl', 'MatchGirl001'],
                ],
            ],
            59 => [
                'questcharacter/questmapreal',
                'Real001',
                [
                    'LittlePigs' => ['questcharacter/questmapreal_1', 'ThreeLittlePigsReal001'],
                    'Kaguyahime' => ['questcharacter/questmapreal', 'kaguyaReal001'],
                    'Nutcracker' => ['questcharacter/questmapreal', 'KurumiReal001'],
                    'Ibarahime' => ['questcharacter/questmapreal', 'IbaraReal001'],
                    'Hameln' => ['questcharacter/questmapreal', 'HamelinReal001'],
                    'Aladdin' => ['questcharacter/questmapreal_2', 'AladdinReal001'],
                    'Rapunzel' => ['questcharacter/questmapreal_2', 'RapunzelReal001'],
                ],
            ],
            187 => [
                'questcharacter/questmapreal',
                'Real001',
                [
                    'LittlePigs' => ['questcharacter/questmapreal_1', 'ThreeLittlePigsReal001'],
                    'Kaguyahime' => ['questcharacter/questmapreal', 'kaguyaReal001'],
                    'Nutcracker' => ['questcharacter/questmapreal', 'KurumiReal001'],
                    'Ibarahime' => ['questcharacter/questmapreal', 'IbaraReal001'],
                    'Hameln' => ['questcharacter/questmapreal', 'HamelinReal001'],
                    'Aladdin' => ['questcharacter/questmapreal_2', 'AladdinReal001'],
                    'Rapunzel' => ['questcharacter/questmapreal_2', 'RapunzelReal001'],
                ],
            ],
            365 => [
                'questcharacter/questmapselection',
                'Selection001',
                [
                    'LittlePigs' => ['questcharacter/questmapselection_1', 'KurumiSelection001'],
                    'Gretel' => ['questcharacter/questmapselection_1', 'GretelSelection001'],
                    'Dorothy' => ['questcharacter/questmapselection_1', 'DorothySelection001'],
                    'Ibarahime' => ['questcharacter/questmapselection', 'IbaraSelection001'],
                    'Aladdin' => ['questcharacter/questmapselection', 'RapunzelSelection001'],
                    'Rapunzel' => ['questcharacter/questmapselection_1', 'RapunzelSelection001'],
                    'Kaguyahime' => ['questcharacter/questmapselection_1', 'KaguyaSelection001'],
                ],
            ],
            487 => [
                'questcharacter/questmapselectionsecond',
                'SelectionSecond001',
                [

                    'Nutcracker' => ['questcharacter/questmapselectionsecond', 'KurumiSelectionSecond001'],
                    '????' => ['questcharacter/questmapselectionsecond', 'MaskedSelectionSecond001'],

                    // 憎惡篇
                    'Hameln' => ['questcharacter/questmaphatred', 'Hameln001'],
                    'MatchGirl' => ['questcharacter/questmaphatredmatchgirl', 'MatchGirl001'],
                    'Ibarahime' => ['questcharacter/questmapimpulse', 'Ibara001'],
                    'LittlePigs' => ['questcharacter/questmaphatred', 'ThreePigs001'],

                    // 現實篇
                    'Akazukin' => ['questcharacter/questmapreal', 'AkazukinReal001'],
                ],
            ],
            605 => [
                'questcharacter/questmapimpulse',
                '001',
                [
                    'Ibarahime' => ['questcharacter/questmapimpulse', 'Ibara001'],
                    'Kaguyahime' => ['questcharacter/questmapimpulse', 'kaguya001'],
                    'Pinocchio' => ['questcharacter/questmapimpulse', 'Pinokio001'],
                ],
            ],
            630 => [
                'questcharacter/questmapsinoalice',
                '001',
                [
                    'SnowWhite' => ['questcharacter/questmapsinoalice', 'Alice_SnowWhite001'],
                    'MatchGirl' => ['questcharacter/questmapsinoalice', 'Ibara_Match001'],
                    'Rapunzel' => ['questcharacter/questmapsinoalice', 'Cinderella_Rapunzel001'],
                    'Akazukin' => ['questcharacter/questmapsinoalice', 'Gretel_Akazukin001'],
                    'Mermaid' => ['questcharacter/questmapsinoalice', 'Kaguya_Mermaid001'],
                    'Nutcracker' => ['questcharacter/questmapsinoalice', 'Pinocchio_Kurumi001'],
                    'Dorothy' => ['questcharacter/questmapsinoalice', 'ThreePig_Dorothy001'],
                    'Hameln' => ['questcharacter/questmapsinoalice', 'Aladdin_Hameln001'],
                ],
            ],
            664 => [
                'questcharacter/questmapimpulse',
                '001',
                [
                    'Ibarahime' => ['questcharacter/questmapimpulse', 'Ibara001'],
                    'Kaguyahime' => ['questcharacter/questmapimpulse', 'kaguya001'],
                    'Pinocchio' => ['questcharacter/questmapimpulse', 'Pinokio001'],

                    'LittlePigs' => ['questcharacter/questmaphatred', 'ThreePigs001'],
                    'Nutcracker' => ['questcharacter/questmapreal', 'KurumiReal001'],
                    'Hameln' => ['questcharacter/questmaphatred', 'Hameln001'],
                    'Aladdin' => ['questcharacter/questmaphatred', 'Aladdin001'],
                    'Rapunzel' => ['questcharacter/questmaphatred', 'Rapunzel001'],

                    'Mermaid' => ['questcharacter/questmaphatred', 'Mermaid001'],
                    'Dorothy' => ['questcharacter/questmaphatred', 'Dorothy001'],
                    'MatchGirl' => ['questcharacter/questmaphatredmatchgirl', 'MatchGirl001'],
                ],
            ],
        ];

        if (isset($maps[$questMapMstId])) {
            $character = self::GetCharacterByUniqueId($characterUniqueId);
            if ($character) {
                $p1 = $maps[$questMapMstId][0];
                $p2 = $character['characterUniqueEnglishName'] . $maps[$questMapMstId][1];
                $p_fixed = $maps[$questMapMstId][2];
                if (isset($p_fixed[$character['characterUniqueEnglishName']])) {
                    $p1 = $p_fixed[$character['characterUniqueEnglishName']][0];
                    $p2 = $p_fixed[$character['characterUniqueEnglishName']][1];
                }
                return self::GetSINoImageWithUrlPath('ab/' . $p1 . '/' . $p2 . '.png');
            }
        }

        return base_url() . "/web/img/nologinuser.jpg";
    }

    public static function GetAliceQuestAreaById($questAreaMstId)
    {
        static $alice_quest_area_mst_data;
        if (!$alice_quest_area_mst_data) {
            [$alice_quest_area_mst] = AliceModel::GetMstByIds([46]);
            if ($alice_quest_area_mst) {
                $alice_quest_area_mst_data = $alice_quest_area_mst->data;
            }
        }

        if ($alice_quest_area_mst_data) {
            foreach ($alice_quest_area_mst_data as $_data) {
                if ($_data['questAreaMstId'] == $questAreaMstId) {
                    return $_data;
                }
            }
        }
    }
}
