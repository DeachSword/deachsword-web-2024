<?php

namespace App\Http\Controllers;

use App\Http\Controllers\QueryRespStatus;
use App\Models\pjsk\DiscordUser;
use App\Models\pjsk\ProjectSekai;
use App\Models\pjsk\SekaiHelper;
use App\Models\Subscription;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class PjskApiController extends Controller
{
    public function __construct()
    {
        parent::__construct();
    }

    public function test()
    {
        global $DS_ACCOUNT;
        return $this->RESP->encResponseData(200, 'success', ["isLogin" => $DS_ACCOUNT->isLogin, "id" => $DS_ACCOUNT->accountId]);
    }

    public function EventRanking(Request $request, int $eventId)
    {
        $event_ranking_unitname = "event/event_{$eventId}_rankings.json";
        $respData = null;
        if (file_exists($event_ranking_unitname)) {
            $respData = json_decode(file_get_contents($event_ranking_unitname), true);
        }
        return $this->RESP->encResponseData(200, 'success', $respData);
    }

    public function GetVersionMst(Request $request)
    {
        $respData = null;
        $system_version_unitname = "pjsk/setting/system_version.json";
        if (Storage::exists($system_version_unitname)) {
            $respData = json_decode(Storage::get($system_version_unitname), true);
            $dataVersion = $respData['dataVersion'];
            $directories = Storage::directories("pjsk/data");
            $idx = array_search("pjsk/data/{$dataVersion}", $directories);
            if ($idx) {
                unset($directories[$idx]);
            }
            rsort($directories, SORT_NATURAL);
            $respData['oldDataVersion'] = basename($directories[0]);
        }
        return $this->RESP->jsonResponseData(200, 'success', $respData);
    }

    public function GetDataCompareMst(Request $request)
    {
        $compareVersion = request()->query("cv", "-1");
        $respData = null;
        $system_version_unitname = "pjsk/setting/system_version.json";
        $compareVersionPath = "pjsk/data/{$compareVersion}";
        if (Storage::exists($system_version_unitname)) {
            $respData = json_decode(Storage::get($system_version_unitname), true);
            $dataVersion = $respData['dataVersion'];
            $respData = ProjectSekai::GetMstVersionCompareData($dataVersion, $compareVersion);
        }
        return $this->RESP->jsonResponseData(200, 'success', $respData);
    }

    public function GetUserProfile(Request $request)
    {
        $uid = request()->query("uid", "-1");
        $discord_user_id = request()->query('discord_user_id');
        $respData = [];

        $player_info = null;
        if ($uid && $uid != "-1") {
            $player_info = collect(ProjectSekai::getPlayerInfo($uid));
        } else {
            if ($discord_user_id != null) {
                $user = DiscordUser::where([
                    'discord_user_id' => $discord_user_id,
                ])->first();
                if ($user) {
                    $uid = $user->user_id;
                    $player_info = collect(ProjectSekai::getPlayerInfo($uid));
                }
            }
        }
        if ($player_info != null && !$player_info->isEmpty()) {
            $clear_info = SekaiHelper::GetUserMusicDifficultyClearCount($uid);
            $respData['info_user'] = [
                'userId' => data_get($player_info, 'user.userId', -1),
                'name' => data_get($player_info, 'user.name', 'NONAME'),
                'rank' => data_get($player_info, 'user.rank', -1),
            ];
            $respData['info_clear'] = [
                'rank' => (string) $clear_info['rank'],
            ];
            foreach (['ap', 'fc', 'cl'] as $dk) {
                $dk2 = "{$dk}p";
                $respData['info_clear'][$dk] = [
                    'total' => $clear_info[$dk2],
                    'ez' => $clear_info['ez'][$dk2],
                    'nm' => $clear_info['nm'][$dk2],
                    'hr' => $clear_info['hr'][$dk2],
                    'ex' => $clear_info['ex'][$dk2],
                    'ma' => $clear_info['ma'][$dk2],
                    'apd' => $clear_info['apd'][$dk2],
                ];
            }
            $respData['event_record'] = ProjectSekai::GetUserSimpleEventRecord($uid);
            $respData['image_url'] = SekaiHelper::GetUserProflieImage($player_info, $clear_info);
        } else {
            $respData['info_user'] = [
                'userId' => 0,
            ];
        }
        return $this->RESP->jsonResponseData(200, 'success', $respData);
    }

    public function SetUserIdForDiscordUserId(Request $request)
    {
        $params = collect(get_params(request()->all(), null, [
            'player_id:string',
            'discord_user_id:string',
        ]));

        $resp_status = QueryRespStatus::Failed;
        if (!empty($params->get('player_id')) && !empty($params->get('discord_user_id'))) {
            $userInfo = ProjectSekai::getPlayerInfo($params->get('player_id'));
            if ($userInfo != null) {
                $user = DiscordUser::where([
                    'discord_user_id' => $params->get('discord_user_id'),
                ])->first();
                if (!$user) {
                    $user = new DiscordUser;
                    $user->discord_user_id = $params->get('discord_user_id');
                }
                $user->user_id = $params->get('player_id');
                $user->save();
                $resp_status = QueryRespStatus::Success;
            } else {
                $resp_status = QueryRespStatus::PlayerNotFound;
            }
        }

        $respData = [
            'status' => $resp_status,
        ];
        return $this->RESP->jsonResponseData(200, 'success', $respData);
    }

    public function AddTrackForDiscordUserId(Request $request)
    {
        $params = collect(get_params(request()->all(), null, [
            'track_type:string',
            'track_target:string',
            'player_id:string',
            'discord_user_id:string',
            'discord_channel_id:string',
        ]));

        $resp_status = QueryRespStatus::Failed;
        if (!empty($params->get('discord_channel_id'))) {
            $discord_channel_id = $params->get('discord_channel_id');
            $otarget = $params->get('track_target');
            switch ($params->get('track_type')) {
                case 'player-chart':
                case 'event-ranking':
                    $target_player_id = $params->get('player_id');
                    if (empty($target_player_id)) {
                        if (!empty($params->get('discord_user_id'))) {
                            $user = DiscordUser::where([
                                'discord_user_id' => $params->get('discord_user_id'),
                            ])->first();
                            if ($user) {
                                $target_player_id = $user->user_id;
                            }
                        }
                    }
                    if (!empty($target_player_id)) {
                        $userId = $target_player_id;
                        $userInfo = ProjectSekai::getPlayerInfo($userId);
                        if ($userInfo != null) {
                            $sub = Subscription::withTrashed()->firstOrCreate([
                                'otype' => [
                                    'player-chart' => 3,
                                    'event-ranking' => 4,
                                ][$params->get('track_type')],
                                'otarget' => "{$userId}",
                                'ofrom' => $discord_channel_id,
                            ]);
                            $resp_status = QueryRespStatus::Success;
                            if (!$sub->wasRecentlyCreated) {
                                if ($sub->trashed()) {
                                    $sub->restore();
                                } else {
                                    $resp_status = QueryRespStatus::DUPLICATED;
                                }
                            }
                        } else {
                            $resp_status = QueryRespStatus::PlayerNotFound;
                        }
                    } else {
                        $resp_status = QueryRespStatus::PlayerIdNotFound;
                    }
                    break;
                case 'mst':
                    $sub = Subscription::withTrashed()->firstOrCreate([
                        'otype' => 5,
                        'otarget' => "0",
                        'ofrom' => $discord_channel_id,
                    ]);
                    $resp_status = QueryRespStatus::Success;
                    if (!$sub->wasRecentlyCreated) {
                        if ($sub->trashed()) {
                            $sub->restore();
                        } else {
                            $resp_status = QueryRespStatus::DUPLICATED;
                        }
                    }
                    break;

                default:
                    # code...
                    break;
            }

        } else {
            $resp_status = QueryRespStatus::DiscordChannelIdMissing;
        }
        $respData = [
            'status' => $resp_status,
        ];
        return $this->RESP->jsonResponseData(200, 'success', $respData);
    }

    public function GetRecentEvents()
    {

        $resp_status = QueryRespStatus::Success;
        $events = [];
        $gachas = [];
        $musics = [];
        try {
            $now = Carbon::now("Asia/Taipei");
            $dayEnd = $now->addDays(7)->timestamp * 1000;
            $dayStart = $now->subDays(7)->timestamp * 1000;
            $events = ProjectSekai::getMasterData('events', null, false, [
                ['data->closedAt', ">=", $dayStart],
                ['data->startAt', "<=", $dayEnd],
            ])->filter(function ($item) use ($now) {
                $start = Carbon::createFromTimestamp($item['startAt'] / 1000, "Asia/Taipei");
                $end = Carbon::createFromTimestamp($item['closedAt'] / 1000, "Asia/Taipei");
                $is_actived = $now >= $start && $now < $end;
                return $is_actived && $now->diffInDays($end) <= 7 || !$is_actived && $now->diffInDays($start) <= 7;
            })->map(function ($item) {
                $start = Carbon::createFromTimestamp($item['startAt'] / 1000, "Asia/Taipei");
                $end = Carbon::createFromTimestamp($item['closedAt'] / 1000, "Asia/Taipei");
                $now = Carbon::now("Asia/Taipei");
                $is_actived = $now >= $start && $now < $end;
                return [
                    "name" => $item->get("name"),
                    "is_actived" => $is_actived,
                    "time_out" => $is_actived ? $end->timestamp : $start->timestamp,
                ];
            })
                ->sortBy(function ($item) {
                    return [
                        // var_a: true 在前（DESC），用數字排序，較大的在前
                        $item['is_actived'] ? 0 : 1,
                        // var_b: 小的在前
                        $item['time_out'],
                    ];
                })
                ->values();

            $gachas = ProjectSekai::getMasterData('gachas', null, false, [
                ['data->endAt', ">=", $dayStart],
                ['data->startAt', "<=", $dayEnd],
            ])->filter(function ($item) {
                $start = Carbon::createFromTimestamp($item['startAt'] / 1000, "Asia/Taipei");
                $end = Carbon::createFromTimestamp($item['endAt'] / 1000, "Asia/Taipei");
                $now = Carbon::now("Asia/Taipei");
                $is_actived = $now >= $start && $now < $end;
                return $is_actived && $now->diffInDays($end) <= 7 || !$is_actived && $now->diffInDays($start) <= 7;
            })->map(function ($item) {
                $start = Carbon::createFromTimestamp($item['startAt'] / 1000, "Asia/Taipei");
                $end = Carbon::createFromTimestamp($item['endAt'] / 1000, "Asia/Taipei");
                $now = Carbon::now("Asia/Taipei");
                $is_actived = $now >= $start && $now < $end;
                return [
                    "name" => $item->get("name"),
                    "is_actived" => $is_actived,
                    "time_out" => $is_actived ? $end->timestamp : $start->timestamp,
                ];
            })
                ->sortBy(function ($item) {
                    return [
                        // var_a: true 在前（DESC），用數字排序，較大的在前
                        $item['is_actived'] ? 0 : 1,
                        // var_b: 小的在前
                        $item['time_out'],
                    ];
                })
                ->values();

            $musics = ProjectSekai::getMasterData('musics', null, false, [
                ['data->releasedAt', ">=", $dayStart],
                ['data->releasedAt', "<=", $dayEnd],
            ])->filter(function ($item) {
                $start = Carbon::createFromTimestamp($item['releasedAt'] / 1000, "Asia/Taipei");
                $now = Carbon::now("Asia/Taipei");
                return $now->diffInDays($start) <= 7;
            })->map(function ($item) {
                $start = Carbon::createFromTimestamp($item['releasedAt'] / 1000, "Asia/Taipei");
                $now = Carbon::now("Asia/Taipei");
                $is_actived = $now >= $start;
                return [
                    "name" => $item->get("title"),
                    "is_actived" => $is_actived,
                    "time_out" => $start->timestamp,
                ];
            })
                ->sortBy(function ($item) {
                    return [
                        $item['is_actived'] ? 0 : 1,
                        $item['time_out'],
                    ];
                })
                ->values();
        } catch (\Throwable$th) {
            $resp_status = QueryRespStatus::Failed;
            log_error($th);
        }
        $respData = [
            'status' => $resp_status,

            'events' => $events,
            'gachas' => $gachas,
            'musics' => $musics,
        ];
        Log::channel("stderr")->debug("[API]" . json_encode($respData));
        return $this->RESP->jsonResponseData(200, 'success', $respData);
    }
}
