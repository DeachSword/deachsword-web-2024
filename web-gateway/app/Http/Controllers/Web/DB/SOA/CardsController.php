<?php

namespace App\Http\Controllers\Web\DB\SOA;

use App\Http\Controllers\Controller;
use App\Models\SINoALICE\AliceHelper;
use App\Models\SINoALICE\AliceModel;
use Illuminate\Http\Request;

class CardsController extends Controller
{
    public function __construct()
    {
        parent::__construct();
    }

    function list(Request $request, $region) {
        $title = "卡片列表";

        $jsonData4Js = AliceHelper::GenerateJsonData4Js('card-list', []);
        return view('sinoalice.pages.card.list')->with([
            'title' => $title,
            'jsonData4Js' => $jsonData4Js,
        ]);
    }

    public function detail(Request $request, $region, $cardUniqueId)
    {
        $title = "Not Found";

        [$card_mst] = AliceModel::GetMstByIds([9]);
        $cards = [];
        if ($card_mst) {
            foreach ($card_mst->data as $_card) {
                if ($_card["cardUniqueId"] == $cardUniqueId) {
                    $title = $_card["name"];
                    $cards[] = $_card;
                    break;
                }
            }
        }
        if (!$cards) {
            return response()
                ->view('sinoalice.pages.card.detail', [
                    'title' => $title,
                    'subtitle' => '卡片詳情',
                ], 404);
        }

        $jsonData4Js = AliceHelper::GenerateJsonData4Js('card-detail', $cardUniqueId);
        return view('sinoalice.pages.card.detail')->with([
            'title' => $title,
            'subtitle' => '卡片詳情',
            'jsonData4Js' => $jsonData4Js,
        ]);
    }
}
