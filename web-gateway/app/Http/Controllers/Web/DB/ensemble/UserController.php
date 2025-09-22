<?php

namespace App\Http\Controllers\Web\DB\ensemble;

use App\Http\Controllers\Controller;
use App\Models\ensemble\SongRanking;
use App\Models\ensemble\SteamBannedId;
use App\Models\ensemble\SteamUserName;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class UserController extends Controller
{

    public function detail(Request $request, $uid)
    {
        $PAGE_SIZE = 20;
        $cache_key = "db:ensemble:user:detail";

        if (SteamBannedId::where('steam_id', $uid)->exists()) {
            abort(403);
        }

        [$maxPages, $page, $rankings, $user_name, $recents] = cache_remember_mutexed($cache_key, 60 * 60 * 24 * 30, null, function () use ($uid, $PAGE_SIZE) {

            $user_name = SteamUserName::where('steam_id', $uid)->firstOrFail();

            $query = [
                'user_id' => $uid,
            ];
            $rankings = SongRanking::where($query)->get();

            $recents = collect();
            $limit = 5;

            foreach ($rankings as $_ranking) {
                $records = collect();
                $_i = 0;
                while ($_i < 10) {
                    $newRecords = $_ranking->ranking_update_logs()
                        ->orderBy('created_at', 'desc')
                        ->offset($_i * $limit)
                        ->take($limit)
                        ->get();

                    if ($newRecords->count() != $limit) {
                        break;
                    }

                    $newRecords = $newRecords
                        ->unique(function ($item) {
                            return $item->score . '-' . $item->acc;
                        });

                    $records = $records
                        ->merge($newRecords)
                        ->unique(function ($item) {
                            return $item->score . '-' . $item->acc;
                        });

                    if ($records->count() >= 2) {
                        break;
                    }
                    $_i++;
                }
                $records = $records->values();
                if ($records->count() == 2) {
                    $firstRecord = $records[0];
                    $secondRecord = $records[1];
                    $firstRecord->old_record = $secondRecord;
                    $recents->push($firstRecord);
                } else if ($records->count() == 1) {
                    $firstRecord = $records[0];
                    // $firstRecord->old_record = $firstRecord;
                    $recents->push($firstRecord);
                }
            }
            $recents = $recents->sortByDesc("updated_at")->take(10);

            $rank_type = request('sort_type', 0);
            $RANK_TYPES = [
                0 => "score",
                2 => "acc",
            ];
            $maxResults = $rankings->count();
            $maxPages = ceil($maxResults / $PAGE_SIZE);
            $page = clamp(get_int(request('page')), 1, $maxPages);

            // 全體排名分頁
            $rankings = $rankings->sortByDesc(isset($RANK_TYPES[$rank_type]) ? $RANK_TYPES[$rank_type] : "score")
                ->slice($PAGE_SIZE * ($page - 1), $PAGE_SIZE);
            return [$maxPages, $page, $rankings, $user_name, $recents];
        });

        $ranks = new LengthAwarePaginator(
            $rankings,
            $maxPages * $PAGE_SIZE,
            $PAGE_SIZE,
            $page,
            [
                'path' => url()->current(),
                'query' => $request->query(),
            ]
        );
        return view('ensemble.pages.user.detail')->with([
            'title' => $user_name->name,
            'subTitle' => "User Status",
            'rankings' => $ranks,
            'recents' => $recents,
        ]);
    }
}
