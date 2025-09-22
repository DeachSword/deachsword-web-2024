<?php

namespace App\Http\Controllers\Web\DB\D4DJ;

use App\Models\D4DJ\D4Helpers;
use App\Models\D4DJ\D4Model;
use App\Models\D4DJ\PlayerCharts;
use App\Models\D4DJ\PlayerIds;
use App\Models\EncResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class MusicController extends BaseController
{
    public function __construct()
    {
        parent::__construct();
    }

    function list() {
        $title = __('d4dj.music-list_title');
        [$musics, $musics_table] = D4Model::GetMstV2("music_master");
        $now = [];
        $over = [];
        $coming = [];
        $hidden = [];
        $_unused = [];
        foreach ($musics as $music) {
            $ser = D4Helpers::GetSerializationData('music_master', $music);
            if (D4Helpers::GetNowTime() >= $ser['startDate']) {
                if (!$ser['_unused']) {
                    if (D4Helpers::GetNowTime() < $ser['endDate']) {
                        $now[] = $music;
                    } else {
                        $over[] = $music;
                    }
                }
            } else {
                if ($ser['startDate'] - D4Helpers::GetNowTime() > 60 * 60 * 24 * 365) {
                    continue;
                }

                $coming[] = $music;
            }
            if ($ser['_unused']) {
                $_unused[] = $music;
            } else {
                if (D4Helpers::GetNowTime() >= $ser['startDate'] && D4Helpers::GetNowTime() < $ser['endDate']) {
                    if ($ser['isHidden']) {
                        $hidden[] = $music;
                    }
                }
            }
        }
        usort($now, function ($a, $b) {
            $ser_a = D4Helpers::GetSerializationData('music_master', $a);
            $ser_b = D4Helpers::GetSerializationData('music_master', $b);
            return $ser_a['startDate'] - $ser_b['startDate'];
        });
        usort($coming, function ($a, $b) {
            $ser_a = D4Helpers::GetSerializationData('music_master', $a);
            $ser_b = D4Helpers::GetSerializationData('music_master', $b);
            return $ser_a['startDate'] - $ser_b['startDate'];
        });
        D4Helpers::AddViewCount($title);
        return view('d4dj.pages.music.list')->with([
            'title' => $title,
            'musics' => $musics,
            'now' => $now,
            'over' => $over,
            'coming' => $coming,
            'hidden' => $hidden,
            '_unused' => $_unused,
        ]);
    }

    public function listV2()
    {
        $title = __('d4dj.music-list_title');
        $jsonData4Js = D4Helpers::GenerateJsonData4Js('music-list-v2');

        return view('d4dj.pages.music.list-v2')->with([
            'title' => $title,
            'jsonData4Js' => $jsonData4Js,
        ]);
    }

    public function detail(Request $request, $region, $musicId)
    {
        $title = __('d4dj.music-detail_title-not-found');
        [$music_master, $music_master_table] = D4Model::GetMstV2("music_master");
        $music = null;
        $jsonData4Js = null;
        foreach ($music_master as $_music) {
            $ser = D4Helpers::GetSerializationData('music_master', $_music);
            if ($ser['id'] == $musicId) {
                $music = $ser;
                $title = $ser['name'];
                break;
            }
        }
        if ($music === null) {
            return response()
                ->view('d4dj.pages.music.detail', [
                    'title' => $title,
                    'subtitle' => __('d4dj.music-detail_subTitle'),
                ], 404);
        }
        $jsonData4Js = D4Helpers::GenerateJsonData4Js('music-detail', $music);
        $messageBag = new \Illuminate\Support\MessageBag(
            [
                'error' => 'Score Rankings維護中, 暫不顯示譜面成績排名',
            ]
        );
        $viewErrorBag = new \Illuminate\Support\ViewErrorBag();
        $viewErrorBag = $viewErrorBag->put('default', $messageBag);
        D4Helpers::AddViewCount($title);
        return view('d4dj.pages.music.detail')->with([
            'title' => $title,
            'subtitle' => __('d4dj.music-detail_subTitle'),
            'music' => $music,
            'jsonData4Js' => $jsonData4Js,

            // 'errors' => $viewErrorBag,
        ]);
    }

    public function ClearRanking(Request $request, $region)
    {
        $PAGE_SIZE = 50;

        $title = __('d4dj.music-detail_title-not-found');
        $messageBag = new \Illuminate\Support\MessageBag(
            [
                'error' => '測試中的內容',
            ]
        );

        // 快取表
        $fetch_page = get_int(request('page'));
        $data = PlayerCharts::getLeaderboard((int) $fetch_page, $PAGE_SIZE, D4Helpers::GetRegionType());
        $total = PlayerCharts::getLeaderboardTotalCount(D4Helpers::GetRegionType());
        
        $maxResults = min($total, 10000);
        $maxPages = ceil($maxResults / $PAGE_SIZE);
        $page = clamp($fetch_page, 1, $maxPages);
        if($fetch_page != $page){
            // 重載
            $data = PlayerCharts::getLeaderboard((int) $page, $PAGE_SIZE, D4Helpers::GetRegionType());
        }

        // self ranking 
        $SelfRank = null;
        if (auth()->check()) {
            $user = auth()->user();
            $selfPlayerId = PlayerIds::where([
                "accountId" => $user->accountId,
                "region" => D4Helpers::GetRegionType($region),
            ])->first();
            if ($user->accountId == 4) {
               // $selfPlayerId = 71938;
            }
            
            $SelfRank = PlayerCharts::getLeaderboardByUserId($selfPlayerId, D4Helpers::GetRegionType());
        }

        $viewErrorBag = new \Illuminate\Support\ViewErrorBag();
        $viewErrorBag = $viewErrorBag->put('default', $messageBag);
        $baseVars = [
            'title' => __('d4dj.music-clear--title'),
            'view_count' => D4Helpers::AddViewCount(__('d4dj.music-clear--title')),
            // 'errors' => $viewErrorBag,
        ];
        $scores = new LengthAwarePaginator(
            $data,
            $maxPages * $PAGE_SIZE,
            $PAGE_SIZE,
            $page,
            ['path' => route("db.d4dj.web.music.clear", [
                'region' => $region,
            ])]
        );

        return ext_view("d4dj.pages.music.clear", array_merge($baseVars, compact('scores'), compact('SelfRank')));
    }

    private function maxResults($stats, $region)
    {
        $maxResults = 10000;
        $cacheKey = "d4dj:music_clear:{$region}";

        return cache_remember_mutexed($cacheKey, 300, $maxResults, function () use ($maxResults, $stats) {
            return min($stats->count(), $maxResults);
        });
        return $maxResults;
    }

    public function fetch_music_ap_count(Request $request, $region)
    {
        $all_musics = D4Helpers::GetAllMusicAndChart();
        $clear_counts = [];
        $clear_count_struct = ['clear_rank', 'chart_id', 'diff_type', 'count'];
        shuffle($clear_count_struct);

        // AP COUNT
        $stats = PlayerCharts::useIndex('idx_chartId_clearRank_region')->selectRaw('SUBSTRING(chartId, 1, LENGTH(chartId) - 1) AS chart, SUBSTRING(chartId, LENGTH(chartId)) AS diff, clearRank, COUNT(*) AS ap_count')->where([
            'clearRank' => 5,
            'region' => D4Helpers::GetRegionType($region),
        ]);
        $stats->groupByRaw('chartId');
        // $stats->orderBy('ap_count');
        $ap_count = $stats->get()->sortBy('ap_count')->groupBy('diff');
        $hardestAP = [];
        $ap_count->each(function ($item, $diff) use (&$hardestAP, $all_musics) {

            if (!isset($hardestAP[$diff])) {
                $hardestAP[$diff] = [];
                $diff_mids = collect($all_musics['musicIds'])->reverse()->diff($item->pluck('chart'))->take(8);
                foreach ($diff_mids->all() as $diff_mid) {
                    $hardestAP[$diff][] = new PlayerCharts([
                        'clearRank' => 0,
                        'chart' => $diff_mid,
                        'diff' => $diff,
                        'ap_count' => 0,
                    ]);
                }
            }
            $item->each(function ($item2) use (&$hardestAP) {
                if (count($hardestAP[$item2->diff]) >= 8) {
                    return;
                }
                $hardestAP[$item2->diff][] = $item2;
            });
        });
        foreach ($hardestAP as $ap_diff => $ap_musics) {
            foreach ($ap_musics as $ap_stats) {
                $clear_count = [];
                foreach ($clear_count_struct as $struct_key) {
                    switch ($struct_key) {
                        case 'clear_rank':
                            $clear_count[] = (int) $ap_stats->clearRank;
                            break;
                        case 'chart_id':
                            $clear_count[] = (int) $ap_stats->chart;
                            break;
                        case 'diff_type':
                            $clear_count[] = (int) $ap_stats->diff;
                            break;
                        case 'count':
                            $clear_count[] = (int) $ap_stats->ap_count;
                            break;
                    }
                }
                $clear_counts[] = EncResponse::build_struct($clear_count);
            }
        }
        return EncResponse::jsonResponseData(200, 'success', [
            'clear_counts' => [
                "sk" => EncResponse::build_struct($clear_count_struct, true),
                "sv" => $clear_counts,
            ],
        ]);
    }
}
