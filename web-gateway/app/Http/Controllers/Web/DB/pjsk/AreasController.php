<?php

namespace App\Http\Controllers\Web\DB\pjsk;

use App\Libraries\CommentBundle;
use App\Libraries\Sekai\MstStoreV2;
use App\Models\pjsk\CommentType;
use App\Models\pjsk\ProjectSekai;
use App\Models\pjsk\SekaiComments;
use App\Models\pjsk\SekaiHelper;
use App\Models\Rollout;
use Illuminate\Http\Request;

class AreasController extends BaseController
{
    public function __construct()
    {
        parent::__construct();
    }

    function list(Request $request) {

        return view('pjsk.pages.areas.list');
    }

    public function detail(Request $request, $areaId)
    {
        $Area = MstStoreV2::get("areas", $areaId);
        if (empty($Area)) {
            abort(404);
        }

        $title = $Area["name"];
        return view('pjsk.pages.areas.detail')->with(compact("title", "Area"));
    }

    public function talks(Request $request, $areaId, $character2dId)
    {
        $Area = MstStoreV2::get("areas", $areaId);
        if (empty($Area)) {
            abort(404);
        }

        $ActionSets = SekaiHelper::GetAreaActionSetsByAreaId($areaId)->whereNotNull("scenarioId");
        if ($ActionSets->count() == 0) {
            abort(404);
        }

        $ActionSetByCharacterId = collect();
        foreach ($ActionSets as $set) {
            if (!empty($set['characterIds'])) {
                foreach ($set['characterIds'] as $cid) {
                    if ($cid != $character2dId) {
                        continue;
                    }

                    $ActionSetByCharacterId->push($set);
                }
            }
        }
        if ($ActionSetByCharacterId->count() == 0) {
            abort(404);
        }

        $title = SekaiHelper::GetCharacterNameByCharacterId($character2dId) . " #" . $Area["name"];
        $jsonData4Js = SekaiHelper::GenerateJsonData4Js('areatalks', [
            "areaId" => $areaId, "character2dId" => $character2dId, "ActionSetByCharacterId" => $ActionSetByCharacterId,
        ]);
        return view('pjsk.pages.areas.talks')->with(compact("title", "jsonData4Js"));
    }

    public function fetchJson(Request $request, $areaId, $character2dId, $json_name)
    {
        $code = 404;
        $message = '';
        $result = null;
        $get_action_sets = function () use ($areaId, $character2dId) {
            $ActionSets = SekaiHelper::GetAreaActionSetsByAreaId($areaId)->whereNotNull("scenarioId");
            $TargetIds = collect();
            foreach ($ActionSets as $set) {
                if (!empty($set['characterIds'])) {
                    foreach ($set['characterIds'] as $cid) {
                        if ($cid != $character2dId) {
                            continue;
                        }
                        $TargetIds->push($set);
                    }
                }
            }
            return $TargetIds;
        };
        switch ($json_name) {
            case 'init':
                $code = 200;
                $message = 'success';
                $TargetIds = $get_action_sets()->map(function ($item) {
                    return $item['scriptId'];
                });

                $result = [
                    'init_ids' => $TargetIds,
                    'init_datas' => [],
                ];
                break;
            case 'fetch_all':
                $code = 200;
                $message = 'success';
                $ActionSets = $get_action_sets()->keyBy('scenarioId');
                $TargetIds = $ActionSets->keys()->all();
                $result = [
                    'scenario_ids' => $TargetIds,
                    'scenario_datas' => [],
                ];
                break;
            case 'get':
                $fetch_id = $request->input('id');
                $fetch_type = $request->input('type');
                if (empty($fetch_id) || empty($fetch_type) || in_array($fetch_type, ["init", "scenario"]) == false) {
                    $code = 400;
                    break;
                }
                $ActionSets = $get_action_sets();
                $TargetIds = $ActionSets->map(function ($item) use ($fetch_type) {
                    return $fetch_type == "init" ? $item['scriptId'] : $item['scenarioId'];
                });
                if ($TargetIds->contains($fetch_id)) {
                    $fetch_path = "";
                    if ($fetch_type == "init") {
                        $ActionSet = $ActionSets->firstWhere('scriptId', $fetch_id);
                        $fetch_path = ProjectSekai::GetActionSetName($ActionSet['id'], $fetch_id);
                    } else {
                        $ActionSet = $ActionSets->firstWhere('scenarioId', $fetch_id);
                        $fetch_path = ProjectSekai::GetActionSetScenarioName($ActionSet['id'], $fetch_id);
                    }
                    $result = ProjectSekai::GetStoryData($fetch_path);
                    if ($result) {
                        $code = 200;
                        $message = 'success';
                        if ($fetch_type == "init") {
                            $result = SekaiHelper::GenerateMasterData4Js("areatalk-map-data", $result);
                        } else {
                            $result = SekaiHelper::GenerateMasterData4Js("areatalk-scenario-data", $result)->merge([
                                "area_map_id" => $ActionSet['scriptId'],
                            ]);
                            
                            $target_profile = SekaiComments::GetCommentTable(CommentType::AREA_TALK, $ActionSet['scriptId']);
                            $result["cmt"] = CommentBundle::forEmbed($target_profile)->toArray();
                        }
                    }
                }
                break;
        }
        return $this->RESP->jsonResponseData($code, $message, $result);
    }
}
