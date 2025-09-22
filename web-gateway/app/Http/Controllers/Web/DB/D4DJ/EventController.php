<?php

namespace App\Http\Controllers\Web\DB\D4DJ;

use App\Models\D4DJ\D4Helpers;
use App\Models\D4DJ\D4Model;
use Illuminate\Http\Request;
use App\Jobs\d4dj\UpdateRaidRankingData;
use App\Jobs\PushDC;

class EventController extends BaseController
{
    public function __construct()
    {
        parent::__construct();
    }

    function list(Request $request, $region) {
        $title = "活動列表";
        [$events, $events_table] = D4Model::GetMstV2("event_master");
        $now = [];
        $over = [];
        $coming = [];
        $config = [
            "event.over.v2" => false
        ];
        if($events){
            foreach ($events as $event) {
                if (D4Helpers::GetNowTime() >= $event[3]){
                    if (D4Helpers::GetNowTime() < $event[7]){
                        $now[] = $event;
                    }else{
                        $over[] = $event;
                    }
                }else{
                    if ($event[3] - D4Helpers::GetNowTime() > 60 * 60 * 24 * 365) continue;
                    $coming[] = $event;
                }
            }
        }
        if (auth()->check()) {
            $uesr = user();
            if ($uesr->accountId == 4) {
                $config["event.over.v2"] = true;
            }
        }
        D4Helpers::AddViewCount(__('d4dj.event-list_title'));
        return view('d4dj.pages.event.list')->with([
            'title' => __('d4dj.event-list_title'),
            'now' => $now,
            'over' => $over,
            'coming' => $coming,
            'config' => $config,
        ]);
    }

    function rankings(Request $request, $region, $eventId) {
        $title = __('d4dj.event_unknown');
        [$events, $events_table] = D4Model::GetMstV2("event_master");
        $aggregations = [];
        $curr_raid_bosses = null;
        $RaidBossMaster = [];
        $EventMedleySetlist = [];
        $is_curr = false;
        $event_status = -1;
        $eventData = null;
        $RaidBossTotalDamage = null;

        // RAVE
        $isRave = false;
        $NowShiftMaster = null;
        $NextShiftMaster = null;
        $EventRaveShiftData = null;
        $NextEventRaveShiftData = null;

        foreach ($events as $event) {
            if($event[0] != $eventId) continue;
            $event_status = 0;
            $eventData = $event;
            $title = $event[1] . '';
            if (D4Helpers::GetNowTime() >= $event[3]){
                $aggregations = D4Helpers::GetEventAggregationBase($eventId, $region);
                $RaidBossMaster = D4Helpers::GetSerializationRaidBossMasterByEventId($eventId);
                //$RaidBossTotalDamage = D4Helpers::GetRaidBossTotalDamage($eventId);
                if($event[2] == 2){
                    [$EventMedleySetlist, $EventMedleySetlist_table] = D4Model::GetMstV2("event_medley_setlist_master");
                }
                $event_status = 1;
                if (D4Helpers::GetNowTime() < $event[7]){
                    $is_curr = true;
                }

                if($event[2] == 4){
                    if($is_curr){
                        $canUpdateActiveBosses = $is_curr;
                        if(D4Helpers::GetNowTime() > $event[4]){
                            // $canUpdateActiveBosses = false;
                        }
                        list($curr_raid_bosses, $_updateTime) = D4Model::GetActiveBosses($eventId, true);
    
                        $boss_ids = D4Helpers::GetSerializationRaidBossMasterByEventId($eventId);
                        $last_boss = last($boss_ids);
                        // error_log(json_encode($boss_ids));
                        $is_fin = false;
                        if (D4Helpers::GetNowTime() >= $last_boss['endDate']){
                            $is_fin = true;
                        }
                        UpdateRaidRankingData::dispatch($eventId, $region,  $boss_ids, $curr_raid_bosses, $is_fin);
                    }
                }
                if($event[2] == 7){
                    $isRave = true;
                    $NowShiftMaster = D4Helpers::GetRaveShiftSerializationData(1);
                    $NextShiftMaster = D4Helpers::GetRaveShiftSerializationData(2);
                }
            }
            break;
        }
        list($rankings, $updateTime) = D4Model::GetEventRanking($eventId, $is_curr, $region, $isRave);
        if($event_status != -1){
            D4Helpers::AddViewCount($title);
        }
        $jsonData4Js = null;
        if($eventData != null){
            $jsonData4Js = D4Helpers::GenerateJsonData4Js('event-rankings', $eventData);
        }
        return view('d4dj.pages.event.ranking')->with([
            'title' => $title,
            'rankings' => $rankings,
            'updateTime' => $updateTime,
            'eventStatus' => $event_status,
            'eventData' => $eventData,
            'aggregations' => $aggregations,
            'EventMedleySetlist' => $EventMedleySetlist,
            'RaidBossMaster' => $RaidBossMaster,
            'curr_raid_bosses' => $curr_raid_bosses,
            'RaidBossTotalDamage' => $RaidBossTotalDamage,
            'NowShiftMaster' => $NowShiftMaster,
            'NextShiftMaster' => $NextShiftMaster,
            'EventRaveShiftData' => $EventRaveShiftData,
            'NextEventRaveShiftData' => $NextEventRaveShiftData,
            'subtitle' => __('d4dj.event-ranking_subTitle'),
            'jsonData4Js' => $jsonData4Js,
            'APP_NAME' => 'Event Rankings'
        ]);
    }
}