<?php

namespace App\Http\Controllers\Web\DB\SOA;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Models\SINoALICE\AliceHelper;
use App\Models\SINoALICE\AliceModel;
use App\Models\SINoALICE\CharacterFavorite;
use Illuminate\Http\Request;

class CharacterController extends Controller
{
    public function __construct()
    {
        parent::__construct();
    }

    function list(Request $request, $region) {
        $title = __('soa.character-list--title');
        $jsonData4Js = AliceHelper::GenerateJsonData4Js('character-list', []);
        return view('sinoalice.pages.character.list')->with([
            'title' => $title,
            'jsonData4Js' => $jsonData4Js,
        ]);
    }

    public function detail(Request $request, $region, $charaId)
    {
        $title = __('soa.character-detail--not-found');
        $subTitle = __('soa.character-detail--title');
        $character = null;
        $characterAbility = [];
        $characterStory = [];
        $characterUniqueId = -1;
        $clearStory = [];
        $has_fav = false;
        $characterSpines = null;

        [$character_mst, $character_ability_mst, $character_story_mst, $cleaning_story_mst] = AliceModel::GetMstByIds([27, 42, 26, 59]);
        if ($character_mst) {
            foreach ($character_mst->data as $_character) {
                if ($_character["characterMstId"] == $charaId) {
                    $character = $_character;
                    $characterUniqueId = $_character['characterUniqueId'];
                    $title = $_character["name"];
                    $characterSpines = AliceHelper::GetCharacterSpines($character);

                    AddGlobalViewCount('www', request()->path(), $title . " | {$subTitle} SINoALICE " . strtoupper($region) . " Database");
                    break;
                }
            }
        }
        if ($character == null) {
            return response()
                ->view('sinoalice.pages.character.detail', [
                    'title' => $title,
                    'subtitle' => $subTitle,
                ], 404);
        }
        if ($character_ability_mst) {
            foreach ($character_ability_mst->data as $_character_ability) {
                if ($_character_ability["characterMstId"] == $charaId) {
                    $characterAbility[] = $_character_ability;
                }
            }
        }
        if ($character_story_mst) {
            foreach ($character_story_mst->data as $_character_story) {
                if ($_character_story['characterMstId'] == $charaId) {
                    $characterStory[] = $_character_story;
                }
            }
        }
        $cacheSheet = [];
        if ($cleaning_story_mst) {
            foreach ($cleaning_story_mst->data as $_cleaning_story) {
                if ($_cleaning_story['characterUniqueId'] == $characterUniqueId) {
                    $sheetUnit = $_cleaning_story['voiceQueueSheet'] . '/' . $_cleaning_story['voiceQueueName'];
                    if (in_array($sheetUnit, $cacheSheet)) {
                        continue;
                    }

                    $cacheSheet[] = $sheetUnit;

                    $_cri = url('db/sinoalice/_data/cri/' . $_cleaning_story['voiceQueueSheet'] . '/' . $_cleaning_story['voiceQueueName']);
                    $clearStory[] = $_cleaning_story;

                }
            }
        }
        if (auth()->check()) {
            $user = auth()->user();
            $has_fav = CharacterFavorite::where([
                'accountId' => $user->accountId,
                'characterMstId' => $charaId,
            ])->exists();
        }

        $jsonData4Js = AliceHelper::GenerateJsonData4Js('character-detail', [
            "characterMstId" => $charaId,
            'characterStory' => $characterStory,
            'clearStory' => $clearStory,
        ]);
        return view('sinoalice.pages.character.detail')->with([
            'title' => $title,
            'subTitle' => $subTitle,
            'character' => $character,
            'characterAbility' => $characterAbility,
            'characterSpines' => $characterSpines,
            'jsonData4Js' => $jsonData4Js,
            'has_fav' => $has_fav,
        ]);
    }

    public function favorite(Request $request, $region, $charaId)
    {
        if (!auth()->check()) {
            throw new ApiException(401, "Login Required", []);
        }
        $user = auth()->user();
        $character = null;
        [$character_mst] = AliceModel::GetMstByIds([27]);
        if ($character_mst) {
            foreach ($character_mst->data as $_character) {
                if ($_character["characterMstId"] == $charaId) {
                    $character = $_character;
                    break;
                }
            }
        }
        if ($character == null) {
            throw new ApiException(404, "Invalid CharaId: {$charaId}", []);
        }

        $hasFavorite = CharacterFavorite::where([
            'accountId' => $user->accountId,
            'characterMstId' => $charaId,
        ])->exists();
        if (!$hasFavorite) {
            CharacterFavorite::insert([
                'accountId' => $user->accountId,
                'characterMstId' => $charaId,
            ]);
        }

        throw new ApiException(200, 'ok', [
            'success' => true,
        ]);
    }
}
