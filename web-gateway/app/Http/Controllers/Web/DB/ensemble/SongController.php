<?php

namespace App\Http\Controllers\Web\DB\ensemble;

use App\Http\Controllers\Controller;
use App\Models\ensemble\ArtistList;
use App\Models\ensemble\EnsembleHelper;
use App\Models\ensemble\SongRanking;
use App\Models\ensemble\SteamBannedId;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class SongController extends Controller
{

    public function artist(Request $request)
    {
        $cache_key = "db:ensemble:song:artist";
        $artist_stats = cache_remember_mutexed($cache_key, 60 * 60 * 24 * 30, null, function () {
            return ArtistList::get()
                ->sortBy('id')
                ->groupBy('artist_id');
        });
        return view('ensemble.pages.song.artists')->with([
            'title' => "Artists",
            'artist_stats' => $artist_stats,
        ]);
    }

    public function detail(Request $request, $song_id, $song_diff = 0)
    {
        $title = "找不到紀錄";
        $subTitle = "版本更新";
        $cache_key = "db:ensemble:song:detail";

        [$title, $jsonData4Js, $song, $rank_stats, $ranks] = cache_remember_mutexed($cache_key, 60 * 60 * 24 * 30, null, function () use ($song_id, $song_diff, $request) {
            $PAGE_SIZE = 50;
            $quary = [];
            $song = ArtistList::findOrFail($song_id);
            $title = $song->song_name;
            $jsonData4Js = EnsembleHelper::GenerateJsonData4Js('song-detail', $song);
            $rank_stats = SongRanking::select('song_id', 'song_diff', DB::raw('count(*) as count'))
                ->where('song_id', $song_id)
                ->groupBy('song_id', 'song_diff')
                ->get()
                ->sortBy('song_diff');

            $_stats = SongRanking::where([
                'song_id' => $song_id,
                'song_diff' => $song_diff,
            ]);
            $maxResults = min($_stats->count(), 10000);
            $maxPages = min(ceil($maxResults / $PAGE_SIZE), 50);
            $rank_type = request('type', 0);
            $RANK_TYPES = [
                0 => "score",
                2 => "acc",
            ];
            $page = clamp(get_int(request('page')), 1, $maxPages);
            $stats = SongRanking::where([
                'song_id' => $song_id,
                'song_diff' => $song_diff,
            ]);
            $stats->whereNotIn('user_id', function ($query) {
                $query->select('steam_id')->from((new SteamBannedId)->getTable());
            })->get();
            $stats->orderByDesc(isset($RANK_TYPES[$rank_type]) ? $RANK_TYPES[$rank_type] : "score");
            // steam_banned_ids
            // 全體排名分頁
            $stats = $stats->limit($PAGE_SIZE)
                ->offset($PAGE_SIZE * ($page - 1))
                ->get();
            $ranks = new LengthAwarePaginator(
                $stats,
                $maxPages * $PAGE_SIZE,
                $PAGE_SIZE,
                $page,
                [
                    'path' => url()->current(),
                    'query' => $request->query(),
                ]
            );
            return [$title, $jsonData4Js, $song, $rank_stats, $ranks];
        });

        return view('ensemble.pages.song.detail')->with([
            'title' => $title,
            'subTitle' => "Song",
            'jsonData4Js' => $jsonData4Js,
            'song' => $song,
            'rank_stats' => $rank_stats,
            'song_diff' => $song_diff,
            'DIFF_NAMES' => [
                0 => ['簡單'],
                1 => ['普通'],
                2 => ['困難'],
                3 => ['TOP'],
            ],
            'ranks' => $ranks,
        ]);
    }

    public function steam_banned_ids(Request $request)
    {
        $banned = SteamBannedId::get();
        $cache_key = "db:ensemble:song:steam_banned_ids";

        $rank_stats = cache_remember_mutexed($cache_key, 60 * 60 * 24 * 30, null, function () {
            $rank_stats = SongRanking::select('song_id', 'song_diff', DB::raw('MAX(score) as max_score'))
                ->groupBy('song_id', 'song_diff');

            $rank_stats->whereNotIn('user_id', function ($query) {
                $query->select('steam_id')->from((new SteamBannedId)->getTable());
            });

            $rank_stats = SongRanking::select('*')
                ->joinSub($rank_stats, 'max_money', function ($join) {
                    $join->on('song_rankings.song_id', '=', 'max_money.song_id')
                        ->on('song_rankings.song_diff', '=', 'max_money.song_diff')
                        ->on('song_rankings.score', '=', 'max_money.max_score');
                });

            $rank_stats = $rank_stats->get()->sortByDesc('max_score');
            return $rank_stats;
        });
        return view('ensemble.pages.song.steam_ban')->with([
            'title' => "Banned Steam Users",
            'banned' => $banned,
            'rank_stats' => $rank_stats,
        ]);
    }
}
