<?php

namespace App\Http\Controllers\Web\DB\pjsk;

use App\Models\pjsk\ProjectSekai;
use Illuminate\Http\Request;

class CardController extends BaseController
{
    public function __construct()
    {
        parent::__construct();
    }

    function list() {
        $title = "成員列表";
        $cardDB = ProjectSekai::getMasterData('cards');
        $gameCharactersDB = ProjectSekai::getMasterData('gameCharacters');
        $gameCharacters = [];
        $characters = [];
        $unitTypes = [];
        $attrTypes = [];
        foreach ($gameCharactersDB as $gameCharacter) {
            $gameCharacters[$gameCharacter['id']] = $gameCharacter;
        }
        foreach ($cardDB as $card) {
            $characterId = $card['characterId'];
            $unitType = $gameCharacters[$characterId]['unit'];
            $attrType = $card['attr'];

            if (!in_array($characterId, $characters)) {
                $characters[$characterId] = [];
            }
            if (!in_array($unitType, $unitTypes)) {
                $unitTypes[$unitType] = [];
            }
            if (!in_array($attrType, $attrTypes)) {
                $attrTypes[] = $attrType;
            }

            $characters[$characterId][] = $card;
            $unitTypes[$unitType][] = $card;
        }

        return view('pjsk.pages.card.list')->with([
            'title' => $title,
            'cards' => $cardDB,
            'characters' => $characters,
            'unitTypes' => $unitTypes,
            'attrTypes' => $attrTypes,
            'gameCharacters' => $gameCharacters,
        ]);
    }

    public function detail(Request $request, int $cardId)
    {
        $title = "未知的成員";
        $subTitle = "招募";
        $imageUrl = url('db/pjsk/images/ab/character/member_cutout/res017_no005/normal.png');
        $cardDB = ProjectSekai::getMasterData('cards');
        $gameCharactersDB = ProjectSekai::getMasterData('gameCharacters');
        $levelsDB = ProjectSekai::getMasterData('levels');
        $gameCharacters = [];
        $gameCharacter = null;
        $card = null;
        $levels = [];
        foreach ($gameCharactersDB as $gameCharacter) {
            $gameCharacters[$gameCharacter['id']] = $gameCharacter;
        }
        foreach ($levelsDB as $level) {
            if ($level['levelType'] == 'card') {
                $levels[$level['level']] = $level;
            }

        }
        foreach ($cardDB as $_card) {
            if ($_card['id'] == $cardId) {
                $card = $_card;
                $characterName = '';
                $gameCharacter = $gameCharacters[$_card['characterId']];
                if (isset($gameCharacter['firstName'])) {
                    $characterName .= $gameCharacter['firstName'];
                }

                if (isset($gameCharacter['givenName'])) {
                    $characterName .= $gameCharacter['givenName'];
                }

                $title = $characterName . '/' . $_card['prefix'];
                $imageUrl = url("db/pjsk/images/ab/character/member_cutout/{$_card['assetbundleName']}/normal.png");
            }
        }
        return view('pjsk.pages.card.detail')->with([
            'title' => $title,
            'APP_NAME' => '成員資訊',
            'imageUrl' => $imageUrl,
            'card' => $card,
            'characterName' => $characterName,
            'gameCharacter' => $gameCharacter,
            'levels' => $levels,
        ]);
    }
}
