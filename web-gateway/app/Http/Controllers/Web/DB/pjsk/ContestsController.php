<?php

namespace App\Http\Controllers\Web\DB\pjsk;

use App\Libraries\DSCore\RespCodeTable;
use App\Models\pjsk\ContestEnemy;
use App\Models\pjsk\ContestEnemyDeath;
use App\Models\pjsk\ContestStage;
use App\Models\pjsk\ProjectSekai;
use App\Models\pjsk\SekaiHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

class ContestsController extends BaseController
{
    public function __construct()
    {
        parent::__construct();

        $this->middleware('auth', ['only' => ['encountered_enemy']]);
    }

    public function list(Request $request)
    {

        return view('pjsk.pages.contest.list');
    }

    public function show(Request $request, int $ssid)
    {
        if($ssid == 1){
            // TEST
            if ($request->getHost() != 'localhost') {
                abort(403);
            }
        }
        // 季度投票 10001 up
        // 年度投票 5001  up
        // 活動 -> 角色
        $startDate = Carbon::parse("2023/12/31");
        $endDate = Carbon::parse("2024/12/30");
        $countdown = null;
        $now = Carbon::now();
        $contest = ContestStage::with("waves.enemys")->findOrFail($ssid);
        if($contest->start_time > $now){
            $countdown = $contest->start_time;
            if ($request->getHost() != 'localhost') {
                $contest->load('waves');
            }
        }else{
            if($contest->end_time != null && $contest->end_time > $now){
                $countdown = $contest->end_time;
            }else{
                // 已結束
                $contest->load('waves.enemys.deaths');
            }
        }
        $jsonData4Js = SekaiHelper::GenerateJsonData4Js('contests', $contest);
        return view('pjsk.pages.contest.show')->with([
            'title' => $contest->name,
            'desc' => $contest->desc,
            'cover' => $contest->image_url,
            'ssid' => $ssid,
            //'data' => $data,
            'jsonData4Js' => $jsonData4Js,
            'countdown' => $countdown,
        ]);
    }

    public function encountered_enemy(Request $request, int $sseid){
        $user = user();
        if($user == null){
            return abort(401, "沒有權限");
        }
        $enemy = ContestEnemy::with("wave.stage")->findOrFail($sseid);

        $code = 404;
        $message = null;
        $data = null;
        $wave = $enemy->wave;

        if($wave){
            $max_kills = $wave->max_kills;
            $stage = $wave->stage;

            if($stage){
                $is_available = $stage->is_available;

                if($is_available){
                    $code = 200;
                    $message = "success";

                    $query = [
                        "contest_enemy_id" => $enemy->id,
                        "account_id" => $user->id,
                    ];
                    $enery_death = ContestEnemyDeath::withTrashed()->firstOrNew($query, $query);
                    $method = $request->getMethod();
                    $fetch_ssekilleds = function() use ($wave, $user){
                        $deaths = $wave->get()->map(function($wave) use ($user){
                            return $wave->enemys()->whereHas("deaths", function ($query) use ($user) {
                                $query->where('account_id', $user->id);
                            })->get()->map(function($enemy){
                                return $enemy->id;
                            });
                        })->flatten();
                        return[
                            'ssekilleds' => $deaths,
                        ];
                    };
                    if($method == "PUT"){
                        $killed = $wave->enemys()->whereHas("deaths", function ($query) use ($user) {
                            $query->where('account_id', $user->id);
                        })->count();
                        if($killed < $max_kills){
                            if ($enery_death->trashed()) {
                                $enery_death->restore();
                            }else{
                                $enery_death->save();
                            }
                            $data = $fetch_ssekilleds();
                        }else{
                            $code = 429;
                            $message = "該世界已無殘黨";
                        }
                    }else if($method == "DELETE"){
                        if (!$enery_death->trashed()) {
                            $enery_death->delete();
                        }
                        $data = $fetch_ssekilleds();
                    }else{
                        $code = 400;
                        $message = "無效請求";
                    }
                }else{
                    $code = 408;
                    $message = "The enemy is no longer available in this sekai...";
                    $data = null;
                }
            }
        }
        return $this->RESP->jsonResponseData($code, $message, $data);
    }
}
