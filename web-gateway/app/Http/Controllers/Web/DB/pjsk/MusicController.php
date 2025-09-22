<?php

namespace App\Http\Controllers\Web\DB\pjsk;

use App\Models\pjsk\PjskUser;
use App\Models\pjsk\PlayerMusicResults;
use App\Models\pjsk\PlayerPps;
use App\Models\pjsk\ProjectSekai;
use App\Models\pjsk\SekaiHelper;
use App\Models\pjsk\UserMusicDifficultyClearCount;
use App\Models\pjsk\UserMusicDifficultyClearCountRank;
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
        $title = "歌曲一覽";
        $musicsDB = ProjectSekai::getMasterData('musics');

        return view('pjsk.pages.music.list')->with([
            'title' => $title,
            'APP_NAME' => '歌曲一覽',
            'musics' => $musicsDB,
        ]);
    }

    public function listV2()
    {
        return self::listV3();
        
        if (auth()->check()) {
            return self::listV3();
            $uesr = user();
            if($uesr->isAdmin){
                return self::listV3();
            }
        }
        $title = "歌曲一覽";
        $musicsDB = ProjectSekai::getMasterData('musics');
        $musicsDB = collect($musicsDB)->sortBy('publishedAt');
        $allMusics = [];
        foreach ($musicsDB as $md) {
            if ($md['publishedAt'] / 1000 < time()) {
                $allMusics[$md['id']] = $md;
            }
        }
        $allMusicIds = collect(array_keys($allMusics));
        $newlyMusics = [];
        $comeingMusics = [];
        $hardestAP = [];
        // publishedAt
        $musicsDB = collect($musicsDB)->sortBy('publishedAt');
        foreach ($musicsDB as $_m) {
            if ($_m['publishedAt'] / 1000 < time()) {
                if (count($newlyMusics) < 5) {
                    $newlyMusics[] = $_m;
                }

            }
        }
        
        $musicsDB = collect($musicsDB)->sortBy('publishedAt');
        foreach ($musicsDB as $_m) {
            if ($_m['publishedAt'] / 1000 > time()) {
                if (count($comeingMusics) < 3) {
                    $comeingMusics[] = $_m;
                }

            }
        }

        $stats = PlayerMusicResults::selectRaw('musicId, musicDifficulty, count(distinct musicDifficulty, userId) as c')->where([
            'fullPerfectFlg' => 1,
        ])->whereIn('musicDifficulty', ['master', 'expert']);
        $stats->groupByRaw('musicId, musicDifficulty');
        $stats->orderBy('c');
        $ap_count = $stats->get()->groupBy('musicDifficulty');

        $ap_count->each(function ($item, $diff) use (&$hardestAP, $allMusicIds) {
            if (!isset($hardestAP[$diff])) {
                $diff_mids = $allMusicIds->diff($item->pluck('musicId')->all())->take(8);
                $hardestAP[$diff] = $diff_mids->all();
            }
            $item->each(function ($item2) use (&$hardestAP) {
                if (count($hardestAP[$item2->musicDifficulty]) >= 8) {
                    return;
                }
                $hardestAP[$item2->musicDifficulty][] = $item2;
            });
        });

        return view('pjsk.pages.music.listV2')->with([
            'title' => $title,
            'APP_NAME' => '歌曲一覽',
            'musics' => $allMusics,
            'newlyMusics' => $newlyMusics,
            'comeingMusics' => $comeingMusics,
            'hardestAP' => $hardestAP,
            'view_count' => AddGlobalViewCount('www', request()->path(), "歌曲一覽 | PJSK"),
        ]);
    }


    public function listV3()
    {
        $title = "歌曲一覽";
        $musicsDB = ProjectSekai::getMasterData('musics');

        $musicsDB = collect($musicsDB)->sortBy('publishedAt');
        $allMusics = [];
        foreach ($musicsDB as $md) {
            if ($md['publishedAt'] / 1000 < time()) {
                $allMusics[$md['id']] = $md;
            }
        }
        $allMusicIds = collect(array_keys($allMusics));
        $newlyMusics = [];
        $comeingMusics = [];
        $hardestAP = [];
        // publishedAt
        $musicsDB = collect($musicsDB)->sortByDesc('publishedAt');
        foreach ($musicsDB as $_m) {
            if ($_m['publishedAt'] / 1000 < time()) {
                if (count($newlyMusics) < 5) {
                    $newlyMusics[] = $_m;
                }

            }
        }
        
        $musicsDB = collect($musicsDB)->sortBy('publishedAt');
        foreach ($musicsDB as $_m) {
            if ($_m['publishedAt'] / 1000 > time()) {
                if (count($comeingMusics) < 3) {
                    $comeingMusics[] = $_m;
                }

            }
        }

        return view('pjsk.pages.music.listV3')->with([
            'title' => $title,
            'APP_NAME' => '歌曲一覽',
            'musics' => $allMusics,
            'newlyMusics' => $newlyMusics,
            'comeingMusics' => $comeingMusics,
            'limitedTimeMusics' => SekaiHelper::GetLimitedTimeMusics(),
            // 'view_count' => AddGlobalViewCount('www', request()->path(), "歌曲一覽 | PJSK"),
        ]);
    }

    public function ClearRanking(Request $request)
    {
        $PAGE_SIZE = 50;

        $title = __('d4dj.music-detail_title-not-found');
        $messageBag = new \Illuminate\Support\MessageBag(
            [
                'error' => '測試中的內容',
            ]
        );
        $_stats = PlayerMusicResults::where([
            'fullPerfectFlg' => '1',
        ])->distinct('userId');

        $maxResults = $this->maxResults($_stats);
        $maxPages = ceil($maxResults / $PAGE_SIZE);
        $page = clamp(get_int(request('page')), 1, $maxPages);

        $stats = PlayerMusicResults::selectRaw('userId, count(distinct musicId, musicDifficulty) as c')->where('fullPerfectFlg', 1);
        $stats->groupBy('userId');
        $stats->orderBy('c', 'desc');

        // 自身排名
        $selfPlayerId = null;
        $selfStats = null;
        if (auth()->check()) {
            $uesr = auth()->user();
            $selfPlayerId = PjskUser::where([
                "accountId" => $uesr->accountId,
            ])->first();
            if ($selfPlayerId) {
                $stats->get()->each(function ($item, $key) use (&$selfStats, $selfPlayerId) {
                    if ($item->userId == $selfPlayerId->userId) {
                        $selfStats = [
                            'stats' => $item,
                            'seq' => $key + 1,
                        ];
                        return false;
                    }
                });
            }
        }

        // 全體排名分頁
        $stats = $stats->limit($PAGE_SIZE)
            ->offset($PAGE_SIZE * ($page - 1))
            ->get();
        $playerIds = $stats->pluck('userId');
        $playerPps = PlayerPps::whereIn('userId', $playerIds)->get()->keyBy("userId");

        $viewErrorBag = new \Illuminate\Support\ViewErrorBag();
        $baseVars = [
            'title' => __('d4dj.music-clear--title'),
            # 'subtitle' => __('d4dj.music-detail_subTitle'),
            'playerPps' => $playerPps,
            //'selfStats' => $selfStats,
            'view_count' => AddGlobalViewCount('www', request()->path(), __('d4dj.music-clear--title') . " | PJSK"),
            'errors' => $viewErrorBag,
        ];
        $scores = new LengthAwarePaginator(
            $stats,
            $maxPages * $PAGE_SIZE,
            $PAGE_SIZE,
            $page,
            ['path' => route("db.pjsk.music.clear", [
                // 'region' => $region,
            ])]
        );

        return ext_view("pjsk.pages.music.clear", array_merge($baseVars, compact('scores')));
    }

    public function ClearRankingV2(Request $request)
    {
        $PAGE_SIZE = 50;

        $title = __('d4dj.music-detail_title-not-found');

        $_stats = UserMusicDifficultyClearCountRank::count();
        $maxResults = $this->maxResults($_stats);
        $maxPages = min(ceil($maxResults / $PAGE_SIZE), 50);
        $page = clamp(get_int(request('page')), 1, $maxPages);
        
        // 自身排名
        $SelfRank = null;
        if (auth()->check()) {
            $user = auth()->user();
            $prskUser = $user->prskUser;
            if ($prskUser) {
                $SelfRank = UserMusicDifficultyClearCountRank::where("userId", $prskUser->userId)->first();
            }
        }

        // 全體排名分頁
        $stats = UserMusicDifficultyClearCountRank::limit($PAGE_SIZE)
            ->offset($PAGE_SIZE * ($page - 1))
            ->get();

        $messageBag = new \Illuminate\Support\MessageBag(
            [
                'error' => '目前已不支持更新玩家譜面資料',
            ]
        );
        $viewErrorBag = new \Illuminate\Support\ViewErrorBag();
        $viewErrorBag = $viewErrorBag->put('default', $messageBag);
        $baseVars = [
            'title' => __('d4dj.music-clear--title'),
            'view_count' => AddGlobalViewCount('www', request()->path(), __('d4dj.music-clear--title') . " | PJSK"),
            // 'errors' => $viewErrorBag,
        ];

        $scores = new LengthAwarePaginator(
            $stats,
            $maxPages * $PAGE_SIZE,
            $PAGE_SIZE,
            $page,
            ['path' => route("db.pjsk.music.clear", [
                // 'region' => $region,
            ])]
        );

        return ext_view("pjsk.pages.music.clear", array_merge($baseVars, compact('scores', 'SelfRank')));
    }

    private function maxResults($stats)
    {
        $maxResults = 10000;
        $cacheKey = "pjsk:music_clear:tw";

        return cache_remember_mutexed($cacheKey, 300, $maxResults, function () use ($maxResults, $stats) {
            return min($stats, $maxResults);
        });
        return $maxResults;
    }

    public function artists()
    {
        $title = "藝術家一覽";
        
        return view('pjsk.pages.music.artists')->with([
            'title' => $title,
            'APP_NAME' => '藝術家一覽',
        ]);
    }

    public function artist(Request $request, int $creatorArtistId)
    {
        $title = "藝術家";
        $musicArtists = ProjectSekai::getMasterData('musicArtists');

        $musicArtist = collect($musicArtists)->firstWhere('id', $creatorArtistId);
        if($musicArtist == null){
            abort(404);
        }
        $title = $musicArtist['name'];
        
        return view('pjsk.pages.music.artist')->with([
            'title' => $title,
            'subTitle' => '藝術家',
            'APP_NAME' => '藝術家',
            'musicArtist' => $musicArtist,
        ]);
    }
}

