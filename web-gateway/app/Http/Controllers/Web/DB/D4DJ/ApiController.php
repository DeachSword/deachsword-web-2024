<?php

namespace App\Http\Controllers\Web\DB\D4DJ;

use App\Http\Controllers\Controller;
use App\Http\Controllers\QueryRespStatus;
use App\Models\D4DJ\D4Helpers;
use App\Models\D4DJ\D4Model;
use App\Models\D4DJ\DiscordUser;
use App\Models\Subscription;
use App\Models\SubscriptionType;
use Illuminate\Http\Request;

class ApiController extends Controller
{

    public function QueryByPlayerId(Request $request, $region)
    {
        $playerId = $request->query('player_id', '');
        $respData = [
            'player_id' => $playerId,
            'region' => $region,
            'user_data' => null,
            'user_id' => -1,
        ];
        if (!empty($playerId)) {
            $userId = D4Model::GetUserIdFromPlayerId($playerId, $region);
            $respData['user_id'] = $userId;
            if ($userId > 0) {
                $profile = D4Model::GetProfileDetailByUserId($userId, $region);
                $respData['user_data'] = $profile;
                $respData['chart_data'] = D4Helpers::GetUserMusicDifficultyClearCount($userId, D4Helpers::GetRegionType($region));
            }
        }
        return $this->RESP->jsonResponseData(200, 'success', $respData);
    }

    public function QueryByPlayerIdForDiscordUserId(Request $request, $region)
    {
        $params = collect(get_params(request()->all(), null, [
            'player_id:string',
            'discord_user_id:string',
        ]));

        $resp_status = QueryRespStatus::Failed;
        $resp_user_profle = null;
        $resp_user_chart_data = null;

        $target_player_id = $params->get('player_id');
        if (empty($target_player_id)) {
            if (!empty($params->get('discord_user_id'))) {
                $user = DiscordUser::where([
                    'user_id' => $params->get('discord_user_id'),
                    'server' => D4Helpers::GetRegionType($region),
                ])->first();
                if ($user) {
                    $target_player_id = $user->player_id;
                }
            }
        }
        if (!empty($target_player_id)) {
            $resp_status = QueryRespStatus::PlayerNotFound;
            $userId = D4Model::GetUserIdFromPlayerId($target_player_id, $region);
            if ($userId > 0) {
                $resp_status = QueryRespStatus::Success;
                $user_profile_data = collect(D4Model::GetProfileDetailByUserId($userId, $region));
                $profile = collect($user_profile_data->get('Profile'));
                $resp_user_profle = [
                    'Id' => $profile->get('Id'),
                    'PlayerId' => $profile->get('PlayerId'),
                    'Nickname' => $profile->get('Nickname'),
                    'Level' => $profile->get('Level'),
                    'Comment' => $profile->get('Comment'),
                    'LastLoginAt' => (int) $profile->get('LastLoginAt'),
                    'Url' => route('db.d4dj.web.player.detail', ['userId' => $userId, 'region' => $region]),
                ];
                $resp_user_chart_data = D4Helpers::GetUserMusicDifficultyClearCount($userId, D4Helpers::GetRegionType($region));
            }

        } else {
            $resp_status = QueryRespStatus::PlayerIdNotFound;
        }
        $respData = [
            'status' => $resp_status,
            'user_profle' => $resp_user_profle,
            'user_chart_data' => $resp_user_chart_data,
        ];
        return $this->RESP->jsonResponseData(200, 'success', $respData);
    }

    public function SetUserIdForDiscordUserId(Request $request, $region)
    {
        $params = collect(get_params(request()->all(), null, [
            'player_id:string',
            'discord_user_id:string',
        ]));

        $resp_status = QueryRespStatus::Failed;
        if (!empty($params->get('player_id')) && !empty($params->get('discord_user_id'))) {
            $userId = D4Model::GetUserIdFromPlayerId($params->get('player_id'), $region);
            if ($userId > 0) {
                $user = DiscordUser::where([
                    'user_id' => $params->get('discord_user_id'),
                    'server' => D4Helpers::GetRegionType($region),
                ])->first();
                if (!$user) {
                    $user = new DiscordUser;
                    $user->user_id = $params->get('discord_user_id');
                }
                $user->player_id = $params->get('player_id');
                $user->server = D4Helpers::GetRegionType($region);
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

    public function AddTrackForDiscordUserId(Request $request, $region)
    {
        $params = collect(get_params(request()->all(), null, [
            'track_type:string',
            'track_target:string',
            'player_id:string',
            'discord_user_id:string',
            'discord_channel_id:string',
            'webhook_url:string',
        ]));

        $resp_status = QueryRespStatus::Failed;
        if (!empty($params->get('discord_channel_id'))) {
            $discord_channel_id = $params->get('discord_channel_id');
            $otarget = $params->get('track_target');
            $webhook_url = $params->get('webhook_url');
            switch ($params->get('track_type')) {
                case 'player-chart':
                case 'event-ranking':
                    $target_player_id = $params->get('player_id');
                    if (empty($target_player_id)) {
                        if (!empty($params->get('discord_user_id'))) {
                            $user = DiscordUser::where([
                                'user_id' => $params->get('discord_user_id'),
                                'server' => D4Helpers::GetRegionType($region),
                            ])->first();
                            if ($user) {
                                $target_player_id = $user->player_id;
                            }
                        }
                    }
                    if (!empty($target_player_id)) {
                        $userId = D4Model::GetUserIdFromPlayerId($target_player_id, $region);
                        $server_type = D4Helpers::GetRegionType($region);
                        if ($userId > 0) {
                            $sub = Subscription::withTrashed()->firstOrCreate([
                                'otype' => [
                                    'player-chart' => 6,
                                    'event-ranking' => 7,
                                ][$params->get('track_type')],
                                'otarget' => "{$server_type}-{$userId}",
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

                case "mst-update":
                    if (empty($webhook_url)) {
                        // for check
                        $server_type = D4Helpers::GetRegionType($region);
                        $sub = Subscription::withTrashed()->firstWhere([
                            'otype' => SubscriptionType::D4DJ_Mst_Track->value,
                            'otarget' => "{$server_type}",
                            'ofrom' => $discord_channel_id,
                        ]);
                        $resp_status = QueryRespStatus::WEBHOOKS_URL_REQUIRED;
                        if ($sub != null) {
                            if ($sub->trashed()) {
                                //$sub->restore();
                            } else {
                                $resp_status = QueryRespStatus::DUPLICATED;
                            }
                        }
                    }else{
                        // for register
                    }
                    break;
                default:
                    $resp_status = QueryRespStatus::ILLEGAL_ARGUMENT;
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
}

