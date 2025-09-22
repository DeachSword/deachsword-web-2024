<?php

namespace App\Http\Controllers\Web\DB\pjsk;

use Illuminate\Http\Request;
use App\Models\pjsk\ProjectSekai;
use App\Models\pjsk\RankMatchSeasonRanking;
use App\Models\pjsk\SekaiHelper;

class RankMatchController extends BaseController
{
    public function __construct(){
        parent::__construct();
    }

    public function ranking(Request $request) {
        $title = "未知的牌位賽";
        $subTitle = "牌位賽";
        $status = [
            'now' => null,
            'prev' => null
        ];
        $SeasonId = ProjectSekai::GetCurrRankMatchSeasonId();
        $Rankings = null;
        if($SeasonId){
            $status['now'] = $SeasonId;
            $rmr = RankMatchSeasonRanking::where([
                'userRankMatchSeason->rankMatchSeasonId' => $SeasonId,
            ]);
            $Count = $rmr->count();
            $OTHERS_RK_TARGET = [200, 300, 500, 1000, 2000, 3000, 5000, 10000, 20000, 30000, 50000, 100000, 150000];
            $Rankings = $rmr->orderBy('rank')->limit(100)->get();
            foreach ($OTHERS_RK_TARGET as $_tc) {
                if($Count >= $_tc){
                    $OtherRankings = $rmr->orderBy('rank')->offset($_tc - 1)->limit(1)->get();
                    $Rankings = $Rankings->concat($OtherRankings);
                }
            }
            $nowData = SekaiHelper::GetRankMatchSeasonDataById($SeasonId);
            if($nowData){
                $title = $nowData['name'];
            }
        }
        
        return view('pjsk.pages.rank-match.ranking')->with([
            'title'=> $title,
            'subTitle'=> $subTitle,
            'SeasonId'=> $SeasonId,
            'Rankings'=> $Rankings,
        ]);
    }
}