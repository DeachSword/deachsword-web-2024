<?php

namespace App\Http\Controllers\Web\DB\SOA;

use App\Http\Controllers\Controller;
use App\Models\SINoALICE\AliceModel;
use Illuminate\Http\Request;

class AliceQuestController extends Controller
{
    public function __construct()
    {
        parent::__construct();
    }

    public function areas(Request $request, $region)
    {
        $title = "Areas";

        [$alice_quest_map_mst, $alice_quest_area_group_mst] = AliceModel::GetMstByIds([45, 48]);

        return view('sinoalice.pages.alice_quest.areas')->with([
            'title' => $title,
            'subtitle' => "Alice Quest",
            'alice_quest_map_mst' => $alice_quest_map_mst,
            'alice_quest_area_group_mst' => $alice_quest_area_group_mst,
        ]);
    }

    public function area(Request $request, $region, $questMapMstId)
    {
        $title = "Area";

        [$alice_quest_map_mst, $alice_quest_area_group_mst] = AliceModel::GetMstByIds([45, 48]);

        $alice_quest_map_data = null;
        $alice_quest_area_groups = [];
        if ($alice_quest_map_mst) {
            foreach ($alice_quest_map_mst->data as $alice_quest_map) {
                if ($alice_quest_map['questMapMstId'] == $questMapMstId) {
                    $title = $alice_quest_map['name'];
                    if ($alice_quest_area_group_mst) {
                        foreach ($alice_quest_area_group_mst->data as $alice_quest_area_group) {
                            if ($alice_quest_area_group['questMapMstId'] == $questMapMstId) {
                                if ($alice_quest_area_group['questAreaType'] != 1) {
                                    //continue;
                                }

                                $alice_quest_area_groups[] = $alice_quest_area_group;
                            }
                        }
                    }
                    break;
                }
            }
        }

        return view('sinoalice.pages.alice_quest.area_v2')->with([
            'title' => $title,
            'subtitle' => "Alice Quest Map",
            'alice_quest_map_mst' => $alice_quest_map_mst,
            'alice_quest_area_group_mst' => $alice_quest_area_group_mst,
            'alice_quest_area_groups' => $alice_quest_area_groups,
            'questMapMstId' => $questMapMstId,
        ]);
    }
}
