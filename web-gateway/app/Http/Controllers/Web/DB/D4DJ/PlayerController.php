<?php

namespace App\Http\Controllers\Web\DB\D4DJ;

use App\Models\D4DJ\D4Helpers;
use App\Models\D4DJ\D4Model;
use App\Models\D4DJ\PlayerIds;
use Illuminate\Http\Request;

class PlayerController extends BaseController
{
    public function __construct()
    {
        parent::__construct();
    }

    public function search(Request $request, $region)
    {
        $title = __('d4dj.player-detail--search-title');
        $playerId = $request->query('playerId', '');
        $errMsg = '';
        if (!empty($playerId)) {
            $userId = D4Model::GetUserIdFromPlayerId($playerId, $region);
            if ($userId > 0) {
                return redirect()->route('db.d4dj.web.player.detail', [
                    'region' => $region,
                    'userId' => $userId,
                ]);
            }
            $errMsg = __('d4dj.player-detail--verify--result.illegal-args', ['args' => $playerId]);
        }
        D4Helpers::AddViewCount($title);
        return view('d4dj.pages.player.search')->with([
            'title' => $title,
            'playerId' => $playerId,
            'errMsg' => $errMsg,
        ]);
    }

    public function searchByUserId(Request $request, $region)
    {
        $title = __('d4dj.player-detail--search-title');
        $status = -1;
        $userId = $request->query('userId', '');
        return view('d4dj.pages.player.detail')->with([
            'title' => $title,
            'subTitle' => __('d4dj.player-detail--title'),
            'status' => $status,
        ]);
    }

    public function detail(Request $request, $region, $userId = null)
    {
        $selfPlayerId = null;
        $need_verfiy = false;
        if (auth()->check()) {
            $uesr = auth()->user();
            $selfPlayerId = PlayerIds::where([
                "accountId" => $uesr->accountId,
                "region" => D4Helpers::GetRegionType($region),
            ])->first();
            if ($uesr->accountId == 4) {
                $selfPlayerId = $selfPlayerId ? $selfPlayerId : 1;
            }
        } else {
            return response()->view('d4dj.pages.player.detail', [
                'title' => __('d4dj.player-detail--title'),
                'status' => 401,
            ], 401);
        }
        if ($selfPlayerId == null && $need_verfiy) {
            $signCode = null;
            $uv_player_id = $request->input('player_id', "");
            $doAct = $request->query('do');
            $extText = null;
            switch ($doAct) {
                case 'UV1':
                    if (empty($uv_player_id)) {
                        $extText = __('d4dj.player-detail--verify--result.illegal-args', ['args' => $uv_player_id]);
                        break;
                    }
                    $uv_userId = D4Model::GetUserIdFromPlayerId($uv_player_id, $region);
                    if ($uv_userId > 0) {
                        if (!(PlayerIds::where([
                            "userId" => $uv_player_id,
                            "region" => D4Helpers::GetRegionType($region),
                        ])->whereNull('accountId')->exists())) {
                            $signCode = mb_substr(md5('d4dj:' . $region . '_' . $uesr->accountId . ':' . $uv_userId), 4, 12);
                        } else {
                            $extText = __('d4dj.player-detail--verify--result.duplicated');
                        }
                    } else {
                        $extText = __('d4dj.player-detail--verify--result.illegal-args', ['args' => $uv_player_id]);
                    }
                    break;
                case 'UV2':
                    if (empty($uv_player_id)) {
                        $extText = __('d4dj.player-detail--verify--result.illegal-args', ['args' => $uv_player_id]);
                        break;
                    }
                    $uv_userId = D4Model::GetUserIdFromPlayerId($uv_player_id, $region);
                    $uv_profile = D4Model::GetProfileDetailByUserId($uv_userId, $region);
                    $signCode = mb_substr(md5('d4dj:' . $region . '_' . $uesr->accountId . ':' . $uv_userId), 4, 12);
                    if ($uv_profile != null) {
                        if (isset($uv_profile['Profile'])) {
                            $uv_Profile = $uv_profile['Profile'];
                            if (isset($uv_Profile['Comment'])) {
                                $uv_Comment = $uv_Profile['Comment'];
                                if ($uv_Comment == $signCode) {
                                    PlayerIds::where([
                                        "userId" => $uv_userId,
                                        "region" => D4Helpers::GetRegionType($region),
                                    ])->whereNull('accountId')->update([
                                        'accountId' => auth()->user()->accountId,
                                    ]);
                                    return back()->with('success', 'Verify successfully.');
                                } else {
                                    $extText = __('d4dj.player-detail--verify--result.pincode-not-matched', ['exMsg' => $uv_Comment]);
                                }
                            } else {
                                $extText = __('d4dj.player-detail--verify--result.db-failed');
                            }
                        } else {
                            $extText = __('d4dj.player-detail--verify--result.db-failed');
                        }
                    } else {
                        $extText = __('d4dj.player-detail--verify--result.exceed-quota');
                    }
                    break;
                default:
                    # code...
                    break;
            }
            $viewErrorBag = new \Illuminate\Support\ViewErrorBag();
            if (!empty($extText)) {
                $messageBag = new \Illuminate\Support\MessageBag(
                    [
                        'error' => $extText,
                    ]
                );
                $viewErrorBag = $viewErrorBag->put('default', $messageBag);
            }
            return response()->view('d4dj.pages.player.detail', [
                'title' => __('d4dj.player-detail--title'),
                'status' => 403,
                'errors' => $viewErrorBag,
                'uv_player_id' => $uv_player_id,
                'signCode' => $signCode,
            ], 403);
        }
        $title = __('d4dj.player-detail--verify--result.not-available-player');
        $status = 404;
        $profile = null;
        $jsonData4Js = null;
        if (is_numeric($userId)) {
            $userId = (int) $userId;
            $profile = D4Model::GetProfileDetailByUserId($userId, $region);
            if ($profile != null) {
                $status = 200;
                if (isset($profile['Profile'])) {
                    $Profile = $profile['Profile'];
                    $jsonData4Js = D4Helpers::GenerateJsonData4Js('player-detail', $profile);
                    $title = isset($Profile['Nickname']) ? $Profile['Nickname'] : __('d4dj.player-detail--verify--result.unknown-display-name');
                    D4Helpers::AddViewCount($title);
                }
            }
        }
        $messageBag = new \Illuminate\Support\MessageBag(
            [
                'error' => '目前為測試階段, 日後需進行登入並完成玩家驗證方可進行查詢',
            ]
        );
        $viewErrorBag = new \Illuminate\Support\ViewErrorBag();
        $viewErrorBag = $viewErrorBag->put('default', $messageBag);
        return response()->view('d4dj.pages.player.detail', [
            'title' => $title,
            'subtitle' => __('d4dj.player-detail--title'),
            'status' => $status,
            'profile' => $profile,
            // 'errors' => $viewErrorBag,
            'jsonData4Js' => $jsonData4Js,
            'selfPlayerId' => $selfPlayerId,
        ], $status);
    }

}
