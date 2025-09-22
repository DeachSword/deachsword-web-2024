<?php

namespace App\Http\Controllers\Web\DB\pjsk;

use App\Exceptions\ApiException;
use App\Exceptions\ModelNotSavedException;
use App\Jobs\PushDC;
use App\Libraries\CommentBundle;
use App\Libraries\DSCore\HeaderKeyTable;
use App\Libraries\DSCore\RespCodeTable;
use App\Models\pjsk\EventRanking;
use App\Models\pjsk\PackFormatters\SekaiPackHelper;
use App\Models\pjsk\ProjectSekai;
use App\Models\pjsk\SekaiComments;
use App\Models\pjsk\UserWorldBloomChapterRanking;
use App\Models\StruckPacker;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Laravel\Telescope\ExceptionContext;
use Laravel\Telescope\IncomingExceptionEntry;
use Laravel\Telescope\Telescope;

class ApiController extends BaseController
{
    public function __construct()
    {
        parent::__construct();
    }

    public function check_mst_version(Request $request)
    {
        return $this->fetch_mst_table($request, "check_mst_version");
    }

    public function fetch_mst_table(Request $request, $mst_table)
    {
        $req_data = collect(request()->attributes->get("DS_REQ_DATA", []));
        $master_page = $req_data->get(HeaderKeyTable::DS_ENC_MASTER_PAGE_QUERY_STR);
        $GLOBAL_CACHE_TIME = 60 * 60 * 1;
        if ($request->getHost() == 'localhost') {
            $GLOBAL_CACHE_TIME = 60;
        }
        $error = [
            'code' => (RespCodeTable::INCOMPATIBLE_APP_VERSION)->value,
            'reason' => '',
        ];
        if (empty($master_page) || empty($mst_table)) {
            $error['code'] = (RespCodeTable::ILLEGAL_ARGUMENT)->value;
            $error['reason'] = "";
        } else {
            $res = null;
            $p_event_unit_border = str_replace_first("__unit_type__", "", parse_url(route("db.pjsk.event.unitBorderRankings", ["unit_type" => "__unit_type__"]), PHP_URL_PATH));
            $func_dump_table_data = function ($table_key, $data) {
                switch ($table_key) {
                    case 'event':
                        return [
                            "id" => $data["id"],
                            "name" => $data["name"],
                            "is_world_bloom" => $data['eventType'] == 'world_bloom',
                            "parts_suport" => null,
                        ];
                        break;

                    default:
                        # code...
                        break;
                }
            };
            $func_get_all_events = function () {
                return ProjectSekai::getMasterData('events')->filter(function ($item) {
                    $start = Carbon::createFromTimestamp($item['startAt'] / 1000, "Asia/Taipei");
                    $end = Carbon::createFromTimestamp($item['closedAt'] / 1000, "Asia/Taipei");
                    $now = Carbon::now("Asia/Taipei");
                    return $now >= $start && $now >= $end;
                });
            };
            $func_get_event_ranking_summary = function ($events, $gameCharacters, $eventIdGroupByCharacterId) {
                $res = [
                    "tops" => collect(),
                    "top_range_4_rks" => collect(),
                    "top_birthdays" => collect(),
                ];
                $RK_TARGET = array_merge(range(1, 100), [200, 300, 400, 500, 1000, 2000, 3000, 4000, 5000, 10000, 20000, 30000, 40000, 50000]);
                $event_rankings = EventRanking::whereIn('eventId', $events->pluck("id"))
                    ->whereIn('rank', $RK_TARGET)
                    ->get()
                    ->groupBy("eventId");
                $events = $events->map(function ($item) use ($event_rankings) {
                    $item["rankings"] = $event_rankings[$item['id']];
                    $start = Carbon::createFromTimestamp($item['startAt'] / 1000, "Asia/Taipei");
                    $end = Carbon::createFromTimestamp($item['closedAt'] / 1000, "Asia/Taipei");
                    $diffTime = $end->diff($start);
                    $daysDifference = $diffTime->days;
                    if ($diffTime->h >= 12) {
                        $daysDifference += 1;
                    }
                    $item["days"] = $daysDifference;
                    return $item;
                });
                $RK_RANGES = [
                    [1, 5],
                    [6, 10],
                    [11, 20],
                    [21, 30],
                    [31, 40],
                    [41, 50],
                    [51, 60],
                    [61, 70],
                    [71, 80],
                    [81, 90],
                    [91, 100],
                ];
                foreach ($events as $event) {
                    $res['tops'] = $res['tops']->merge($event["rankings"]->whereIn("rank", [1, 2, 3, 10, 100, 1000, 10000])->map(function ($item) use ($event) {
                        return [
                            'event_record_id' => $event["id"],
                            'rk' => $item['rank'],
                            'pt' => $item["score"],
                        ];
                    }));
                    $totalRanks = $event['rankings']->where("rank", "<=", 100)->collect();
                    $topNums = ($totalRanks->groupBy(function ($data) {
                        return mb_substr((string) $data['score'], -4);
                    })->map(function ($group) {
                        return [
                            "c" => $group->count(),
                            "t" => $group->sum("score"),
                        ];
                    }));
                    foreach ($eventIdGroupByCharacterId as $characterId => $eventIds) {
                        $gameCharacter = $gameCharacters->firstWhere('id', $characterId);
                        $birthday = (string) $gameCharacter['_birthday'];
                        if ($eventIds->contains($event["id"])) {
                            $g = $topNums->get((string) $birthday);
                            if ($g != null) {
                                $num = $g["c"];
                                $total_pt = $g["t"];
                                $_record = $res["top_birthdays"]->firstWhere("4c", $characterId);
                                if ($_record == null) {
                                    $_record = collect([
                                        "4c" => $characterId,
                                        "birthday" => $birthday,
                                        "num" => 0,
                                        "total" => 0,
                                    ]);
                                    $res["top_birthdays"]->push($_record);
                                }
                                //$_record["num"] += $num;
                                $res["top_birthdays"]->each(function (&$item) use ($characterId, $birthday, $num, $total_pt) {
                                    if ($item['birthday'] == $birthday && $item['4c'] == $characterId) {
                                        $item['num'] += $num;
                                        $item['total'] += $total_pt;
                                    }
                                });
                            }
                        }
                    }
                    foreach ($RK_RANGES as $range) {
                        $filtered = $totalRanks->filter(function ($item) use ($range) {
                            return $item['rank'] >= $range[0] && $item['rank'] <= $range[1];
                        });
                        $res["top_range_4_rks"] = $res['top_range_4_rks']->push([
                            'event_record_id' => $event["id"],
                            'rng' => $filtered->min("rank") . "-" . $filtered->max("rank"),
                            'pt' => $filtered->sum("score"),
                        ]);
                    }
                }
                return $res;
            };
            try {
                switch ($mst_table) {
                    case 'check_mst_version':
                        $res = [
                            "lastMstVersionCreatedTime" => 1733088606,
                            "lastCreatedTime" => "2024-06-30 13:00:00",
                            "mstVersionSummaryList" => [],
                        ];
                        $cache_key = "sekai-api:fetch_mst_table:check_mst_version-lastMstVersionCreatedTime";
                        $lastMstVersionCreatedTime = cache_remember_mutexed($cache_key, $GLOBAL_CACHE_TIME, null, function () {
                            $system_version_unitname = "pjsk/setting/system_version.json";
                            if (Storage::exists($system_version_unitname)) {
                                return Storage::lastModified($system_version_unitname);
                            }
                            return 1733088606;
                        });
                        if (str_starts_with($master_page, $p_event_unit_border)) {
                            $tables = ["event", "event_ranking_summary", "character", "world_bloom_ranking_summary", "today_brioche_for_kagamine_11"];
                            foreach ($tables as $table) {
                                $res["mstVersionSummaryList"][] = [
                                    "mstTableKey" => $table,
                                    "version" => SekaiPackHelper::VERSION,
                                    "gw_door" => route("db.pjsk.api.mst.fetch_mst_table", [
                                        "mst_table" => $table,
                                    ]),
                                ];
                            }
                        }
                        if (count($res["mstVersionSummaryList"]) > 0) {
                            $res["lastMstVersionCreatedTime"] = $lastMstVersionCreatedTime;
                            $res["lastCreatedTime"] = Carbon::createFromTimestamp($res["lastMstVersionCreatedTime"], "Asia/Taipei")->format('Y-m-d H:i:s');
                        }
                        break;

                    case 'event':
                        $res = [
                            "events" => [],
                        ];
                        if (str_starts_with($master_page, $p_event_unit_border)) {
                            // 團體精彩時刻
                            $unit_type = mb_split($p_event_unit_border, $master_page, 2)[1];
                            $events = ProjectSekai::getMasterData('events')->filter(function ($item) {
                                $start = Carbon::createFromTimestamp($item['startAt'] / 1000, "Asia/Taipei");
                                $end = Carbon::createFromTimestamp($item['closedAt'] / 1000, "Asia/Taipei");
                                $now = Carbon::now("Asia/Taipei");
                                return $now >= $start && $now >= $end;
                            })->where("unit", $unit_type);
                            foreach ($events as $event) {
                                $res["events"][] = $func_dump_table_data("event", $event);
                            }
                        }
                        break;
                    case 'event_ranking_summary':
                        $res = [
                            "tops" => collect(),
                            "top_range_4_rks" => collect(),
                            "top_birthdays" => collect(),
                        ];
                        if (str_starts_with($master_page, $p_event_unit_border)) {
                            $unit_type = mb_split($p_event_unit_border, $master_page, 2)[1];
                            $cache_key = "sekai-api:fetch_mst_table:{$mst_table}-event_unit_border:{$unit_type}";
                            $res = cache_remember_mutexed($cache_key, $GLOBAL_CACHE_TIME, null, function () use ($unit_type, $res, $func_get_event_ranking_summary, $func_get_all_events) {
                                $events = $func_get_all_events()->where("unit", $unit_type);
                                $gameCharacters = ProjectSekai::getMasterData('gameCharacters')->where("unit", $unit_type);
                                $unit_events = collect();
                                foreach ($gameCharacters as $gameCharacter) {
                                    $unit_events[$gameCharacter['id']] = $events->pluck("id");
                                }
                                $res = $func_get_event_ranking_summary($events, $gameCharacters, $unit_events);
                                return $res;
                            });
                        }
                        break;
                    case "world_bloom_ranking_summary":
                        $res = [
                            "tops" => collect(),
                            "summarys" => collect(),
                        ];
                        if (str_starts_with($master_page, $p_event_unit_border)) {
                            $unit_type = mb_split($p_event_unit_border, $master_page, 2)[1];
                            $cache_key = "sekai-api:fetch_mst_table:{$mst_table}-event_unit_border:{$unit_type}";
                            $res = cache_remember_mutexed($cache_key, $GLOBAL_CACHE_TIME, null, function () use ($unit_type, $res) {
                                $RK_TARGET = array_merge(range(1, 100), [200, 300, 400, 500, 1000, 2000, 3000, 4000, 5000, 10000, 20000, 30000, 40000, 50000]);
                                $events = ProjectSekai::getMasterData('events')->filter(function ($item) {
                                    $start = Carbon::createFromTimestamp($item['startAt'] / 1000, "Asia/Taipei");
                                    $end = Carbon::createFromTimestamp($item['closedAt'] / 1000, "Asia/Taipei");
                                    $now = Carbon::now("Asia/Taipei");
                                    $is_world_bloom = $item['eventType'] == 'world_bloom';
                                    return $now >= $start && $now >= $end && $is_world_bloom;
                                })->where("unit", $unit_type);
                                $event_rankings = UserWorldBloomChapterRanking::whereIn('eventId', $events->pluck("id"))
                                    ->whereIn('rank', $RK_TARGET)
                                    ->get()
                                    ->groupBy("eventId");
                                $events = $events->map(function ($item) use ($event_rankings) {
                                    $item["rankings"] = $event_rankings[$item['id']];
                                    $start = Carbon::createFromTimestamp($item['startAt'] / 1000, "Asia/Taipei");
                                    $end = Carbon::createFromTimestamp($item['closedAt'] / 1000, "Asia/Taipei");
                                    $diffTime = $end->diff($start);
                                    $daysDifference = $diffTime->days;
                                    if ($diffTime->h >= 12) {
                                        $daysDifference += 1;
                                    }
                                    $item["days"] = $daysDifference;
                                    return $item;
                                });
                                foreach ($events as $event) {
                                    $res['tops'] = $res['tops']->merge($event["rankings"]->whereIn("rank", [1, 2, 3, 10, 100, 1000, 10000])->map(function ($item) use ($event) {
                                        return [
                                            'event_record_id' => $event["id"],
                                            'rk' => $item['rank'],
                                            'pt' => $item["score"],
                                            'character_id' => $item["gameCharacterId"],
                                        ];
                                    }));

                                    $totalRanks = $event['rankings']->where("rank", "<=", 100)->collect()->groupBy("gameCharacterId");
                                    foreach ($totalRanks as $gameCharacterId => $range) {
                                        $res['summarys']->push([
                                            "event_record_id" => $event["id"],
                                            "pt_max" => $range->sum("score"),
                                            "days" => $event["days"],
                                            'c' => $range->count(),
                                            'character_id' => $gameCharacterId,
                                        ]);
                                    }
                                }
                                return $res;
                            });
                        }
                        break;
                    case "character":
                        $res = collect();
                        if (str_starts_with($master_page, $p_event_unit_border)) {
                            $unit_type = mb_split($p_event_unit_border, $master_page, 2)[1];
                            $gameCharacters = ProjectSekai::getMasterData('gameCharacters')->where("unit", $unit_type);
                            foreach ($gameCharacters as $gc) {
                                $res->push([
                                    "id" => $gc["id"],
                                    "name" => $gc["_displayName"],
                                    "birthday" => $gc["_birthday"],
                                    "image" => $gc["_image"],
                                ]);
                            }
                        }
                        break;
                    case "today_brioche_for_kagamine_11":
                        # 自定義補丁
                        $res = collect();
                        $res['fate'] = collect([
                            "door" => "church",
                            "sign" => "一分為二的運命",
                            "key" => null,
                        ]);
                        $res["next-fate"] = "";
                        $res["is_oyatsu_ji"] = true;
                        $nextFate = $req_data->get("next-fate");
                        $is_oyatsu_ji = $req_data->get("is_oyatsu_ji") == true;
                        Log::channel("stderr")->debug("[today_brioche_for_kagamine_11] : " . json_encode($req_data->all()));
                        $func_get_events_by_unit = function ($unit_type) use ($func_get_all_events) {
                            return $func_get_all_events()->where("unit", $unit_type);
                        };
                        $func_get_game_characters_by_unit = function ($unit_type, $inc_support = false) {
                            $gameCharacters = ProjectSekai::getMasterData('gameCharacters');
                            return $gameCharacters->filter(function ($item) use ($unit_type, $inc_support) {
                                return $item['unit'] == $unit_type || ($inc_support && $item['supportUnitType'] === 'unit');
                            });
                        };
                        $func_get_all_event_ids_for_game_characters_by_unit = function ($unit_type) use ($func_get_events_by_unit, $func_get_game_characters_by_unit, $func_get_all_events) {
                            $res = collect();
                            $verifyEventIds = $func_get_all_events()->pluck("id");
                            $events = $func_get_events_by_unit($unit_type);
                            $baseEventIds = $events->pluck("id");
                            $targetGameCharacterIds = $func_get_game_characters_by_unit($unit_type, $unit_type == "piapro")->pluck("id");
                            $gameCharacterUnits = ProjectSekai::getMasterData('gameCharacterUnits')->whereIn("gameCharacterId", $targetGameCharacterIds);
                            $eventDeckBonuses = ProjectSekai::getMasterData('eventDeckBonuses');
                            $gameCharacterUnits->each(function ($item) use ($res, $eventDeckBonuses, $baseEventIds, $verifyEventIds) {
                                if (!isset($res[$item['gameCharacterId']])) {
                                    $res[$item['gameCharacterId']] = collect();
                                }
                                $evs = $eventDeckBonuses->where("gameCharacterUnitId", $item['id'])->pluck("eventId")->filter(function ($item) use ($baseEventIds, $verifyEventIds) {
                                    return !$baseEventIds->contains($item) && $verifyEventIds->contains($item);
                                })->all();
                                $res[$item['gameCharacterId']] = $res[$item['gameCharacterId']]->merge($evs)->unique()->values();
                            });
                            if ($unit_type !== "piapro") {
                                $results = $res->map(function ($array) {
                                    return collect($array);
                                });
                                $commonValues = $results->reduce(function ($carry, $item) {
                                    if ($carry === null) {
                                        return $item;
                                    }
                                    return $carry->intersect($item);
                                });
                                $res = $res->map(function ($array) use ($commonValues) {
                                    return $commonValues->values();
                                });
                                $targetGameCharacterIds = $func_get_game_characters_by_unit($unit_type, true)->pluck("id");
                                foreach ($targetGameCharacterIds as $cid) {
                                    if (!isset($res[$cid])) {
                                        $res[$cid] = $commonValues->values();
                                    }
                                }
                            }
                            return $res;
                        };
                        $request_fate_key = function ($fate) use ($master_page, $p_event_unit_border, $func_get_all_event_ids_for_game_characters_by_unit, $func_dump_table_data, $func_get_event_ranking_summary, $GLOBAL_CACHE_TIME, $mst_table) {

                            $cache_key = "sekai-api:fetch_mst_table:{$mst_table}-{$fate}:{$master_page}";
                            return cache_remember_mutexed($cache_key, $GLOBAL_CACHE_TIME, null, function () use ($master_page, $p_event_unit_border, $fate, $func_get_all_event_ids_for_game_characters_by_unit, $func_dump_table_data, $func_get_event_ranking_summary) {
                                switch ($fate) {
                                    case 'ringoku':
                                        $res = collect();
                                        if (str_starts_with($master_page, $p_event_unit_border)) {
                                            $unit_type = mb_split($p_event_unit_border, $master_page, 2)[1];
                                            $gameCharacters = ProjectSekai::getMasterData('gameCharacters');
                                            $res = $func_get_all_event_ids_for_game_characters_by_unit($unit_type);
                                            $res = $res->map(function ($item, $gameCharacterId) use ($gameCharacters) {
                                                $gameCharacter = $gameCharacters->firstWhere('id', $gameCharacterId);
                                                return [
                                                    "id" => $gameCharacter["id"],
                                                    'display_name' => $gameCharacter["_displayName"] ?? "NONAMED",
                                                    '要ii要ii志峰我要你der愛' => $gameCharacter["_image"],
                                                    'event_record_ids' => $item,
                                                    'birthday' => $gameCharacter["_birthday"],
                                                ];
                                            });
                                        }
                                        return $res;
                                        break;
                                    case 'oyatsu-ji':
                                        $res = collect([
                                            'events' => collect(),
                                        ]);
                                        if (str_starts_with($master_page, $p_event_unit_border)) {
                                            $unit_type = mb_split($p_event_unit_border, $master_page, 2)[1];
                                            $event_ids = $func_get_all_event_ids_for_game_characters_by_unit($unit_type)->flatten();
                                            $events = ProjectSekai::getMasterData('events')->whereIn("id", $event_ids);
                                            foreach ($events as $event) {
                                                $res["events"][] = $func_dump_table_data("event", $event);
                                            }
                                        }
                                        return $res;
                                        break;
                                    case 'shokei':
                                        $res = collect();
                                        if (str_starts_with($master_page, $p_event_unit_border)) {
                                            $unit_type = mb_split($p_event_unit_border, $master_page, 2)[1];
                                            $unit_events = $func_get_all_event_ids_for_game_characters_by_unit($unit_type);
                                            $game_character_ids = $unit_events->keys();
                                            $event_ids = $unit_events->flatten();
                                            $events = ProjectSekai::getMasterData('events')->whereIn("id", $event_ids);
                                            $gameCharacters = ProjectSekai::getMasterData('gameCharacters')->whereIn("id", $game_character_ids);
                                            Log::channel("stderr")->debug("[game_character_ids]  : " . json_encode($game_character_ids));
                                            $res = $func_get_event_ranking_summary($events, $gameCharacters, $unit_events);
                                        }
                                        return $res;
                                        break;
                                    case 'ringoku':
                                        return [
                                            "message" => "-I'LL BE HERE-",
                                        ];
                                        break;
                                    default:
                                        break;
                                }
                                return null;
                            });
                        };
                        if (!empty($nextFate)) {
                            $res['fate']['door'] = $nextFate;
                            if ($nextFate == "ringoku" && $is_oyatsu_ji) {
                                $res["next-fate"] = "oyatsu-ji";
                                $res['fate']['sign'] = "即便一見鍾情";
                                $res['fate']['key'] = $request_fate_key($nextFate);
                            } else if ($nextFate == "oyatsu-ji" && $is_oyatsu_ji) {
                                $res["next-fate"] = "shokei";
                                $res['fate']['sign'] = "仍為惡之化身";
                                $res['fate']['key'] = $request_fate_key($nextFate);
                            } else if ($nextFate == "shokei" && $is_oyatsu_ji) {
                                $res["next-fate"] = "";
                                $res['fate']['sign'] = "";
                                $res['fate']['key'] = $request_fate_key($nextFate);
                            } else if ($nextFate == "shokei" && !$is_oyatsu_ji) {
                                $res["next-fate"] = "Regret Message";
                                $res['fate']['sign'] = "遠離鎮上的小港口";
                            } else {
                                $res = null;
                                $error['code'] = (RespCodeTable::INVALID_STATE)->value;
                                $error['reason'] = "微小的願望在地平線的彼端流逝而去";
                            }
                        } else {
                            $res["next-fate"] = "ringoku";
                        }
                        break;
                    default:
                        $error['code'] = (RespCodeTable::NOT_FOUND)->value;
                        $error['reason'] = "無法獲取Mst資料: {$mst_table}";
                        break;
                }
            } catch (\Throwable$th) {
                $trace = collect($th->getTrace())->map(function ($item) {
                    return Arr::only($item, ['file', 'line']);
                })->toArray();
                Telescope::recordException(IncomingExceptionEntry::make($th, [
                    'class' => get_class($th),
                    'file' => $th->getFile(),
                    'line' => $th->getLine(),
                    'message' => $th->getMessage(),
                    'context' => transform($req_data, function ($context) {
                        return !empty($context) ? $context : null;
                    }),
                    'trace' => $trace,
                    'line_preview' => ExceptionContext::get($th),
                ]));
                $res = null;
                $error['code'] = (RespCodeTable::INTERNAL_ERROR)->value;
                $error['reason'] = "內部錯誤";
                $exceptionString = $th->getTraceAsString();
                $exceptionLines = mb_strcut($exceptionString, 0, 1000);
                PushDC::dispatchSync("[PJSK][API] error on {$master_page}: $mst_table\n```php\n{$exceptionLines}\n```");
            }
            if ($res !== null) {
                $res = StruckPacker::build_structs($res);
                return $this->RESP->LegyV2Response(200, "success", $res);
            }
        }
        return $this->RESP->LegyV2Response(200, "success", null, [$error]);
    }

    public function storeCmt(Request $request, $postId)
    {
        $user = auth()->user();

        $params = get_params(request()->all(), 'comment', [
            'commentable_id:int',
            'commentable_type',
            'message',
            'parent_id:int',
        ]);
        $params['accountId'] = optional($user)->getKey();
        if ($user->prskUser == null) {
            abort(403, '你尚未完成實名驗證, 請完成後再進行');
        }

        $comment = new SekaiComments($params);
        $comment->setCommentable();

        if ($comment->commentable_id != $postId && $comment->parent_id == null) {
            if ($comment->commentable_id == -1) {
                throw new ApiException(404, '此玩家未經實名驗證, 你無法在此留言', null);
            }
            abort(400, 'invalid commentable id:'. $comment->commentable_id);
        }

        if ($comment->commentable_type === null) {
            abort(400, 'invalid commentable type');
        }

        if ($comment->commentable === null) {
            abort(404, '此玩家未經實名驗證, 你無法在此留言');
        }

        try {
            $comment->saveOrExplode();
        } catch (ModelNotSavedException $e) {
            abort(400, 'invalid request');
        }
        return CommentBundle::forComment($comment)->toArray();
    }

    public function destroyCmt(Request $request, $comment)
    {

        $comment = SekaiComments::findOrFail($comment);

        $user = user();

        if ($user->prskUser == null) {
            abort(403, '你尚未完成實名驗證, 請完成後再進行');
        }

        if ($comment->accountId === user()->getKey()) {
            $comment->softDelete(auth()->user());
        } else {
            abort(403, '你無法刪除別人的留言');
        }

        return CommentBundle::forComment($comment)->toArray();
    }

    public function updateCmt(Request $request, $comment)
    {

        $comment = SekaiComments::findOrFail($comment);

        $user = user();

        if ($user->prskUser == null) {
            abort(403, '你尚未完成實名驗證, 請完成後再進行');
        }

        if ($comment->accountId === user()->getKey()) {
            $params = get_params(request()->all(), 'comment', ['message']);
            //$params['edited_by_id'] = auth()->user()->getKey();
            $params['editedTime'] = Carbon::now();
            $comment->update($params);
        } else {
            abort(403, '你無法編輯別人的留言');
        }

        return CommentBundle::forComment($comment)->toArray();
    }
}
