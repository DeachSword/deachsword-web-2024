<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Models\EncResponse;

use App\Models\SINoALICE\Guild;

class SOAController extends Controller
{

    public $serverType = [
        'tw' => 0,
        'jp' => 1,
        'en' => 2
    ];

    public $notifyType = [
        'gvg_entry' => 1
    ];
    
    
    public function __construct()
    {
        parent::__construct();
    }

    public function test(Request $request)
    {
        global $DS_ACCOUNT;
        return $this->RESP->encResponseData(200, 'success', ["isLogin" => $DS_ACCOUNT->isLogin, "id" => $DS_ACCOUNT->accountId]);
    }

    public function GuildEventRanking(Request $request){
        return $this->RESP->jsonResponseData(200, 'success', ["test"]);
    }

    public function checkGuildEventStatus(Request $request, $region){
        $status = Guild::getGuildEventStatus($region);
        $canNotify = false;
        $gvgEventScheduleData = $status['gvgEventScheduleData'];
        if(time() < $gvgEventScheduleData['noticeEndDate']){
            $canNotify = true;
            Guild::notifyGvgEntry($this->serverType[$region], $status['currentCampaignId'], $gvgEventScheduleData['noticeStartDate'], $gvgEventScheduleData['noticeEndDate']);
        }
        return $this->RESP->jsonResponseData(200, 'success', [
            "region" => $region,
            "data" => $status,
            "canNotify" => $canNotify
        ]);
    }

    public function notifyGvgEntry(Request $request, $region){
        return $this->RESP->jsonResponseData(200, 'success', [
            "region" => $region,
            "data" => Guild::notifyGvgEntry($this->serverType[$region], 0, 0, 0)
        ]);
    }
}