<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Models\EncResponse;

class PjskController extends Controller
{
    public function __construct()
    {
        parent::__construct();
    }

    public function test() {
        global $DS_ACCOUNT;
        return $this->RESP->encResponseData(200, 'success', ["isLogin" => $DS_ACCOUNT->isLogin, "id" => $DS_ACCOUNT->accountId]);
    }

    public function EventRanking(Request $request, int $eventId){
        $event_ranking_unitname = "event/event_{$eventId}_rankings.json";
        $respData = null;
        if(file_exists($event_ranking_unitname)){
            $respData = json_decode(file_get_contents($event_ranking_unitname), true);
        }
        return $this->RESP->encResponseData(200, 'success', $respData);
    }
}