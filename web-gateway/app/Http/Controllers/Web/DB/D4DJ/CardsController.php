<?php

namespace App\Http\Controllers\Web\DB\D4DJ;

use App\Exceptions\ApiException;
use App\Models\D4DJ\D4Helpers;
use App\Models\D4DJ\D4Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CardsController extends BaseController
{
    public function __construct()
    {
        parent::__construct();
    }

    function list(Request $request, $region) {
        $title = "成員列表";
        [$cards, $cards_table] = D4Model::GetMstV2("card_master");
        $now = [];
        $over = [];
        $coming = [];
        $locked = [];
        $db = D4Helpers::GetData4MySQL('card_likes');
        $cards_fav_json_data = [
            'favcount' => [],
            'favourited' => [],
            'canFavorite' => false,
        ];
        [$CardStartTimeOffset, $CardEndTimeOffset] = [14, 15];
        $user = auth()->user();
        if (auth()->check()) {
            $cards_fav_json_data['canFavorite'] = true;
            $query_data = [
                'account_id' => $user->accountId,
            ];
            $_favs = $db->where($query_data)->pluck('card_id');
            $favs = [];
            foreach ($_favs as $fav) {
                $favs[] = (string) $fav;
            }
            $cards_fav_json_data['favourited'] = $favs;
        }
        $total_favs = D4Helpers::GetData4MySQL('card_likes')
            ->select('card_id', DB::raw('count(card_id) as total'))
            ->groupBy('card_id')
            ->get();
        foreach ($total_favs as $_val) {
            $cards_fav_json_data['favcount'][$_val->card_id] = $_val->total;
        }
        usort($cards, function ($a, $b) use ($CardStartTimeOffset) {
            return $a[$CardStartTimeOffset] - $b[$CardStartTimeOffset];
        });
        foreach ($cards as $card) {
            $sdata = D4Helpers::GetSerializationData("card_master", $card);
            if (D4Helpers::GetNowTime() >= $card[$CardStartTimeOffset]) {
                if (D4Helpers::GetNowTime() < $card[$CardEndTimeOffset]) {
                    $now[] = $card;
                } else {
                    $over[] = $card;
                }
            } else {
                if ($sdata['startDate'] - D4Helpers::GetNowTime() > 60 * 60 * 24 * 365) {
                    $locked[] = $card;
                } else {
                    $coming[] = $card;
                }
            }
        }
        $jsonData4Js = D4Helpers::GenerateJsonData4Js('card-list', $now);
        D4Helpers::AddViewCount(__('d4dj.card-list_title'));
        return view('d4dj.pages.cards.list')->with([
            'title' => __('d4dj.card-list_title'),
            'cards' => $cards,
            'now' => $now,
            'coming' => $coming,
            'locked' => $locked,
            'cards_fav_json_data' => $cards_fav_json_data,
            'jsonData4Js' => $jsonData4Js,
        ]);
    }

    public function listV2(Request $request, $region)
    {
        $title = "成員列表";
        $jsonData4Js = D4Helpers::GenerateJsonData4Js('card-list-v2');
        D4Helpers::AddViewCount(__('d4dj.card-list_title'));
        return view('d4dj.pages.cards.listV2')->with([
            'title' => __('d4dj.card-list_title'),
            'jsonData4Js' => $jsonData4Js,
        ]);
    }

    public function detail(Request $request, $region, $cardId)
    {
        $title = '未知的成員';
        [$card_master, $card_master_table]  = D4Model::GetMstV2("card_master");
        $card = null;
        $jsonData4Js = null;
        if($card_master){
            if(isset($card_master[$cardId])){
                $ser = D4Helpers::GetSerializationData("card_master", $card_master[$cardId]);
    
                if ($ser['id'] == $cardId) {
                    $chara_id = $ser['CharacterPrimaryKey'];
                    $chara_name = D4Helpers::GetCharacterNameById($chara_id);
                    $title = $chara_name . ' [' . $ser['name'] . ']';
                    $card = $card_master[$cardId];
                }
            }
        }
        if ($card === null) {
            return response()
                ->view('d4dj.pages.gacha.detail', [
                    'title' => $title,
                    'subtitle' => "成員資訊",
                ], 404);
        }
        $jsonData4Js = D4Helpers::GenerateJsonData4Js('card-detail', $card);
        D4Helpers::AddViewCount($title);
        return view('d4dj.pages.cards.detail')->with([
            'title' => $title,
            'subtitle' => __('d4dj.card-detail_subTitle'),
            'card' => $card,
            'jsonData4Js' => $jsonData4Js,
        ]);
    }

    public function favourite($region, $card_id)
    {
        if (!auth()->check()) {
            throw new ApiException(401, "Login Required", []);
        }

        [$cards, $cards_table] = D4Model::GetMstV2("card_master");
        if (isset($cards[$card_id])) {
            $card = $cards[$card_id];
            $card_ser = D4Helpers::GetSerializationData("card_master", $card);
            if (D4Helpers::GetNowTime() > $card_ser['startDate']) {

                $user = auth()->user();
                $db = D4Helpers::GetData4MySQL('card_likes');
                $query_data = [
                    'card_id' => $card_id,
                    'account_id' => $user->accountId,
                ];
                $have_record = $db->where($query_data)->exists();
                switch (request('action')) {
                    case 'favourite':
                        if (!$have_record) {
                            $db->insert($query_data);
                        }
                        $db = D4Helpers::GetData4MySQL('card_likes');
                        $favouriteCount = $db->where('card_id', [$card_id])->count();
                        throw new ApiException(200, 'ok', [
                            'favouriteCount' => $favouriteCount,
                        ]);
                    case 'unfavourite':
                        if ($have_record) {
                            $db->where($query_data)->delete();
                        }
                        $db = D4Helpers::GetData4MySQL('card_likes');
                        $favouriteCount = $db->where('card_id', [$card_id])->count();
                        throw new ApiException(200, 'ok', [
                            'favouriteCount' => $favouriteCount,
                        ]);
                    default:
                        throw new ApiException(400, 'Invalid action', null);
                }
                throw new ApiException(400, "Not yet.", []);
            }
            throw new ApiException(400, "Not yet released", []);
        }
        throw new ApiException(404, "Invalid CardId: {$card_id}", []);
    }
}
