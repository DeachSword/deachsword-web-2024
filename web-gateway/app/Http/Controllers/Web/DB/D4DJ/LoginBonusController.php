<?php

namespace App\Http\Controllers\Web\DB\D4DJ;

use App\Models\D4DJ\D4Helpers;
use App\Models\D4DJ\D4Model;
use Illuminate\Http\Request;

class LoginBonusController extends BaseController
{
    public function __construct()
    {
        parent::__construct();
    }

    function list() {
        $title = "登入獎勵一覽";
        [$loginBonus, $loginBonus_table] = D4Model::GetMstV2("login_bonus_master");
        $now = [];
        $over = [];
        $coming = [];
        foreach ($loginBonus as $bonus) {
            if(in_array($bonus[1], [2, 3, 4, 5, 6])) continue;
            if (D4Helpers::GetNowTime() >= $bonus[5]){
                if (D4Helpers::GetNowTime() < $bonus[6]){
                    $now[] = $bonus[0];
                }else{
                    $over[] = $bonus[0];
                }
            }else{
                $coming[] = $bonus[0];
            }
        }
        usort($now, function($a, $b) {
            return $a[6] - $b[6]; //以結束時間排序
        });
        D4Helpers::AddViewCount();
        return view('d4dj.pages.loginbonus.list')->with([
            'title' => $title,
            'loginBonus' => $loginBonus,
            'now' => $now,
            'over' => $over,
            'coming' => $coming,
        ]);
    }

    function detail(Request $request, $region, $loginBonusId) {
        $title = "未知的登入獎勵";
        [$loginBonus, $loginBonus_table] = D4Model::GetMstV2("login_bonus_master");
        [$loginBonusItems, $loginBonusItems_table] = D4Model::GetMstV2("login_bonus_item_master");
        $loginBonusData = null;
        foreach($loginBonus as $_bonus){
            if($_bonus[0] == $loginBonusId){
                $loginBonusData = $_bonus;
                $title = $_bonus[2];

                foreach($loginBonusItems as $_item){
                    if($_item[0] == $loginBonusId){
                        $gacha = $_item;
                        $title = $_item[1];
                    }
                }
            }
        }
        if($gacha === null){
            return response()
                    ->view('d4dj.pages.gacha.detail', [
                        'title' => $title,
                        'subtitle' => "登入獎勵詳細"
                    ], 404);
        }
        D4Helpers::AddViewCount();
        return view('d4dj.pages.gacha.detail')->with([
            'title' => $title,
            'loginBonusData' => $loginBonusData,
            'subtitle' => "登入獎勵詳細"
        ]);
    }
}