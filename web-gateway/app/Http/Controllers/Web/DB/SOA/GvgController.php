<?php

namespace App\Http\Controllers\Web\DB\SOA;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Models\SINoALICE\AliceModel;
use App\Models\SINoALICE\AliceHelper;
use App\Models\SINoALICE\Guild;

class GvgController extends Controller
{
    public function __construct()
    {
        parent::__construct();
    }

    function Ranking(Request $request, $region) {
        $title = __("soa.gvg-page--title");
        $currEventData = Guild::getNowGuildEvent($region);
        $status = Guild::getGuildEventStatus($region);
        $currentCampaignId = isset($status['currentCampaignId']) ? $status['currentCampaignId'] : null;
        $beforeCampaignId = isset($status['beforeCampaignId']) ? $status['beforeCampaignId'] : null;
        if (isset($currEventData['nowEventId'])) {
            $title = __("soa.gvg-page--title-th", [
                'eventId' => $currEventData['nowEventId'],
                'type' => $currEventData['type'] === 1 ? 'Finals' : 'Preliminaries'
            ]);
        }
        $countdown = null;
        if(isset($status['gvgEventScheduleData']['dispRankingStartDate'])){
            if($status['gvgEventScheduleData']['dispRankingStartDate'] > time()){
                $countdown = date(DATE_ATOM, $status['gvgEventScheduleData']['dispRankingStartDate']);
            }
        }
        $jsonData4Js = AliceHelper::GenerateJsonData4Js('gvg-ranking', $status);
        AddGlobalViewCount('www', "db/sinoalice/".$region."/guildeventranking.php", $title." | SINoALICE GvG [".strtoupper($region)."]");
        return view('sinoalice.pages.gvg.ranking')->with([
            'title' => $title,
            'status' => $status,
            'currentCampaignId' => $currentCampaignId,
            'beforeCampaignId' => $beforeCampaignId,
            'countdown' => $countdown,
            'jsonData4Js' => $jsonData4Js
        ]);
    }

    function RankingWithId(Request $request, $region, $eventId) {
        $title = __("soa.gvg-page--title");
        $status = Guild::getGuildEventStatusForCampaignId($region, $eventId);
        $currentCampaignId = isset($status['currentCampaignId']) ? $status['currentCampaignId'] : null;
        $beforeCampaignId = isset($status['beforeCampaignId']) ? $status['beforeCampaignId'] : null;
        $afterCampaignId = isset($status['afterCampaignId']) ? $status['afterCampaignId'] : null;
        if (isset($status['status'])) {
            if($status['status'] === -1){
                return response()
                ->view('sinoalice.pages.gvg.ranking', [
                    'title' => __("soa.gvg-rankings--guild--no-data"),
                    'status' => $status,
                ], 404);
            }
            $title = __("soa.gvg-page--title-th", [
                'eventId' => $currentCampaignId,
                'type' => $status['status'] === 1 ? 'Finals' : 'Preliminaries'
            ]);
            AddGlobalViewCount('www', request()->path(), $title." | SINoALICE GvG [".strtoupper($region)."]");
        }
        $jsonData4Js = AliceHelper::GenerateJsonData4Js('gvg-ranking', $status);
        return view('sinoalice.pages.gvg.ranking')->with([
            'title' => $title,
            'status' => $status,
            'currentCampaignId' => $currentCampaignId,
            'beforeCampaignId' => $beforeCampaignId,
            'jsonData4Js' => $jsonData4Js
        ]);
    }
}
