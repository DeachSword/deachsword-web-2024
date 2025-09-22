<?php

namespace App\Http\Controllers\Web\DB\ensemble;

use App\Http\Controllers\Controller;
use App\Models\ensemble\ArtistList;
use App\Models\ensemble\EnsembleHelper;
use Illuminate\Http\Request;
use App\Http\Controllers\QueryRespStatus;
use App\Models\ensemble\SongRanking;
use App\Models\ensemble\SongRankingUpdateLog;
use App\Models\ensemble\SteamBannedId;
use App\Models\ensemble\SteamUserName;

class ApiController extends Controller {

    public function StoreSongRanking(Request $request)
    {
        $params = collect(get_params(request()->all(), null, [
            'song_key:string',
            'song_id:int',
            'song_diff:int',
            'ranks:any',
        ]));

        $resp_status = QueryRespStatus::Failed;
        $banned_ids = SteamBannedId::pluck('steam_id');
        if (!empty($params->get('song_id'))) {
            $song_id = $params->get('song_id');
            $song = ArtistList::findOrFail($song_id);
            $ranks = $params->get('ranks');
            
            if (is_array($ranks) || $ranks instanceof \Traversable) {
                foreach ($ranks as $rank) {
                    if($banned_ids->contains($rank['user_id'])){
                        continue;
                    }
                    $query = [
                        'song_id' => $song->id,
                        'song_diff' => $params->get('song_diff'),
                        'user_id' => $rank['user_id'],
                    ];
                    $sub = SongRanking::where($query)->first();
                    if($sub == null){
                        $sub = new SongRanking;
                        $sub->song_id = $song->id;
                        $sub->song_diff = $params->get('song_diff');
                        $sub->user_id = $rank['user_id'];
                    }
                    if($rank['rank'] != $sub->ranking || $rank['score'] != $sub->score || $rank['acc'] != $sub->acc){
                        $sub->score = $rank['score'];
                        $sub->acc = $rank['acc'];
                        $sub->ranking = $rank['rank'];
                        $sub->save();
                    }
                    $log = SongRankingUpdateLog::where('song_ranking_id', $sub->id)->exists();
                    $need_log = !$log || $sub->wasChanged();
                    if($need_log){
                        $log = new SongRankingUpdateLog;
                        $log->song_ranking_id = $sub->id;
                        $log->score = $sub->score;
                        $log->acc = $sub->acc;
                        $log->ranking = $sub->ranking;
                        $log->save();
                    }

                    // 更新名稱
                    $s_name = SteamUserName::where('steam_id', $sub->user_id)->first();
                    if($s_name == null){
                        $s_name = new SteamUserName;
                        $s_name->steam_id = $sub->user_id;
                    }
                    if($rank['name'] != $s_name->name){
                        $s_name->name = $rank['name'];
                        $s_name->save();
                    }
                }
                $resp_status = QueryRespStatus::Success;
            }else{
                $resp_status = QueryRespStatus::ILLEGAL_ARGUMENT;
            }
        }

        $respData = [
            'status' => $resp_status,
        ];
        return $this->RESP->jsonResponseData(200, 'success', $respData);
    }
}
