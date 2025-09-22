<?php

namespace App\Http\Controllers\Web\DB\D4DJ;

use App\Exceptions\ApiException;
use App\Models\D4DJ\D4Helpers;
use App\Models\D4DJ\D4Model;
use Illuminate\Support\Facades\DB;

class CharactersController extends BaseController
{
    public function __construct()
    {
        parent::__construct();
    }

    function list() {
        $title = "人物列表";
        [$characters, $charactermaster_table] = D4Model::GetMstV2("character_master");
        $db = D4Helpers::GetData4MySQL('character_likes');
        $characters_fav_json_data = [
            'favcount' => [],
            'favourited' => [],
            'canFavorite' => false,
        ];
        $user = auth()->user();
        if (auth()->check()) {
            $characters_fav_json_data['canFavorite'] = true;
            $query_data = [
                'account_id' => $user->accountId,
            ];
            $_favs = $db->where($query_data)->pluck('character_id');
            $favs = [];
            foreach ($_favs as $fav) {
                $favs[] = (string) $fav;
            }
            $characters_fav_json_data['favourited'] = $favs;
        }
        $total_favs = D4Helpers::GetData4MySQL('character_likes')
            ->select('character_id', DB::raw('count(character_id) as total'))
            ->groupBy('character_id')
            ->get();
        foreach ($total_favs as $_val) {
            $characters_fav_json_data['favcount'][$_val->character_id] = $_val->total;
        }
        $jsonData4Js = D4Helpers::GenerateJsonData4Js('characters-list', null);
        D4Helpers::AddViewCount(__('d4dj.chara-list_title'));
        return view('d4dj.pages.characters.list')->with([
            'title' => __('d4dj.chara-list_title'),
            'characters' => $characters,
            'characters_fav_json_data' => $characters_fav_json_data,
            'jsonData4Js' => $jsonData4Js,
        ]);
    }

    public function favourite($region, $character_id)
    {
        if (!auth()->check()) {
            throw new ApiException(401, "Login Required", []);
        }

        [$characters, $charactermaster_table] = D4Model::GetMstV2("character_master");
        if (isset($characters[$character_id])) {
            $user = auth()->user();
            $db = D4Helpers::GetData4MySQL('character_likes');
            $query_data = [
                'character_id' => $character_id,
                'account_id' => $user->accountId,
            ];
            $have_record = $db->where($query_data)->exists();
            switch (request('action')) {
                case 'favourite':
                    if (!$have_record) {
                        $db->insert($query_data);
                    }
                    $db = D4Helpers::GetData4MySQL('character_likes');
                    $favouriteCount = $db->where('character_id', [$character_id])->count();
                    throw new ApiException(200, 'ok', [
                        'favouriteCount' => $favouriteCount,
                    ]);
                case 'unfavourite':
                    if ($have_record) {
                        $db->where($query_data)->delete();
                    }
                    $db = D4Helpers::GetData4MySQL('character_likes');
                    $favouriteCount = $db->where('character_id', [$character_id])->count();
                    throw new ApiException(200, 'ok', [
                        'favouriteCount' => $favouriteCount,
                    ]);
                default:
                    throw new ApiException(400, 'Invalid action', null);
            }
            throw new ApiException(400, "Not yet.", []);
        }
        throw new ApiException(404, "Invalid CharacterId: {$character_id}", []);
    }
}
