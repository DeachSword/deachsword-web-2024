<?php

namespace App\Http\Controllers\Web\DB\pjsk;

use App\Exceptions\ApiException;
use App\Exceptions\ModelNotSavedException;
use App\Jobs\PushDC;
use App\Libraries\CommentBundle;
use App\Models\pjsk\EventRanking;
use App\Models\pjsk\ProjectSekai;
use App\Models\pjsk\SekaiComments;
use App\Models\pjsk\SekaiHelper;
use App\Models\pjsk\UserWorldBloomChapterRanking;
use Carbon\Carbon;
use Illuminate\Http\Request;

class EventController extends BaseController
{
    public function __construct()
    {
        parent::__construct();
    }

    function list() {
        $title = "活動列表";
        $event = ProjectSekai::getTriagedDatas("events");
        $eventOverTable = collect();

        foreach (collect($event['over']) as $item) {
            $start = Carbon::createFromTimestamp($item['startAt'] / 1000, "Asia/Taipei");
            $end = Carbon::createFromTimestamp($item['closedAt'] / 1000, "Asia/Taipei");

            while ($start->format('ym') <= $end->format('ym')) {
                $year = $start->format('y');
                $month = $start->format('m');

                if (!isset($eventOverTable[$year])) {
                    $eventOverTable[$year] = collect();
                }
                if (!isset($eventOverTable[$year][$month])) {
                    $eventOverTable[$year][$month] = collect();
                }

                $eventOverTable[$year][$month]->push($item);
                $start->startOfMonth()->addMonth();
            }
        }
        $config = [
            "event.over.v2" => true,
        ];
        return view('pjsk.pages.event.list')->with([
            'title' => $title,
            'event' => $event,
            'config' => $config,
            'eventOverTable' => $eventOverTable,
        ]);
    }

    public function ranking(Request $request, int $eventId)
    {
        $title = "未知的活動";
        $subTitle = "活動排名";
        $status = -1;
        // $event = ProjectSekai::getTriagedEvents();
        $eventsDB = ProjectSekai::getMasterData('events');
        foreach ($eventsDB as $event) {
            if ($event['id'] == $eventId) {
                $title = "{$event['name']}";
                $status = 2;
                if (time() >= $event['startAt'] / 1000) {
                    if (time() < $event['closedAt'] / 1000) {
                        $status = 1;
                    }
                }
            }
        }
        $rankings = [];
        if ($status != -1) {
            $rankings = ProjectSekai::getEventRankings($eventId, $status == 1 ? true : false);
            AddGlobalViewCount('www', request()->path(), $title . " | PJSK 活動排名");
        }
        $jsonData4Js = SekaiHelper::GenerateJsonData4Js('event-rankings', $eventId);
        return view('pjsk.pages.event.ranking')->with([
            'title' => $title,
            'subTitle' => $subTitle,
            'rankings' => $rankings,
            'jsonData4Js' => $jsonData4Js,
        ]);
    }

    public function rankingV2(Request $request, int $eventId)
    {
        return $this->rankingV3($request, $eventId);
        if (auth()->check()) {
            $user = auth()->user();
            return $this->rankingV3($request, $eventId);
        }
        $title = "未知的活動";
        $subTitle = "活動排名";
        $status = -1;
        $eventsDB = ProjectSekai::getMasterData('events');
        $event = null;
        $teamCount = [];
        $event_status = ProjectSekai::getEventStatusForCampaignId($eventId);
        $afterCampaignId = isset($event_status['afterCampaignId']) ? $event_status['afterCampaignId'] : null;
        $beforeCampaignId = isset($event_status['beforeCampaignId']) ? $event_status['beforeCampaignId'] : null;
        foreach ($eventsDB as $_event) {
            if ($_event['id'] == $eventId) {
                $event = $_event;
                $title = "{$_event['name']}";
                $status = 2;
                $isCheerful = $_event['eventType'] == 'cheerful_carnival';
                if (time() >= $_event['startAt'] / 1000) {
                    if (time() < $_event['closedAt'] / 1000) {
                        $status = 1;
                    }
                }
                if ($isCheerful) {
                    $teamCount = ProjectSekai::GetCheerfulCarnivalTeamCount($eventId);
                }
            }
        }
        $Rankings = [];
        $SelfRankings = null;
        $SearchRankings = null;
        $CanSearch = false;
        if ($status != -1) {
            $Rankings = ProjectSekai::getEventRankings($eventId, $status == 1 ? true : false);
            AddGlobalViewCount('www', request()->path(), $title . " | PJSK 活動排名");

            if (auth()->check()) {
                $user = auth()->user();
                $prskUser = $user->prskUser;
                $CanSearch = true;
                if ($prskUser) {
                    $SelfRankings = $prskUser->eventRankings()->where('eventId', $eventId)->first();

                    $CanSearch = true;

                    if ($user->accountId == 4) {
                    }
                }

                if (request('username')) {
                    $s_name = request('username');
                    $s_name = substr($s_name, 0, 8);
                    $SearchRankings = EventRanking::where([
                        'eventId' => $eventId,
                    ])->where('name', 'like', "%" . $s_name . "%")->limit(50)->get();
                }
            }
        }
        $jsonData4Js = SekaiHelper::GenerateJsonData4Js('event-rankings', $eventId);
        $viewErrorBag = new \Illuminate\Support\MessageBag();
        if ($event && $event['eventType'] == 'world_bloom') {
            $viewErrorBag->add('error', 'World Link又稱World Bloom...');
        }
        return view('pjsk.pages.event.rankingV2')->with([
            'title' => $title,
            'subTitle' => $subTitle,
            'event' => $event,
            'rankings' => $SearchRankings ?? $Rankings,
            'selfRk' => $SelfRankings,
            'teamCount' => $teamCount,
            'afterCampaignId' => $afterCampaignId,
            'beforeCampaignId' => $beforeCampaignId,
            'CanSearch' => $CanSearch,
            'jsonData4Js' => $jsonData4Js,
            'errors' => $viewErrorBag,
        ]);
    }

    public function rankingV3(Request $request, int $eventId, ?int $chapterNo = null)
    {
        $title = "未知的活動";
        $subTitle = "活動排名";

        $worldBlooms_chapterNos = ProjectSekai::getMasterData('worldBlooms')
            ->where('eventId', $eventId)
            ->keyBy('chapterNo');
        $event = SekaiHelper::GetEventDataById($eventId);
        $teamCount = [];
        $event_status = ProjectSekai::getEventStatusForCampaignId($eventId);
        $afterCampaignId = isset($event_status['afterCampaignId']) ? $event_status['afterCampaignId'] : null;
        $beforeCampaignId = isset($event_status['beforeCampaignId']) ? $event_status['beforeCampaignId'] : null;
        $Rankings = [];
        $SelfRankings = null;
        $SearchRankings = null;
        $CanSearch = false;
        $gameCharacterId = null;
        $gameCharacterName = null;
        $errors = new \Illuminate\Support\MessageBag();
        if ($event !== null) {
            $title = "{$event['name']}";
            $status = 2;
            $isCheerful = $event['eventType'] == 'cheerful_carnival';
            if (time() >= $event['startAt'] / 1000) {
                if (time() < $event['closedAt'] / 1000) {
                    $status = 1;
                }
            } else {
                abort(404);
            }
            if ($isCheerful) {
                $teamCount = ProjectSekai::GetCheerfulCarnivalTeamCount($eventId);
            }

            if ($event['eventType'] == 'world_bloom' && !empty($chapterNo)) {
                if (isset($worldBlooms_chapterNos[$chapterNo])) {
                    $gameCharacterId = $worldBlooms_chapterNos[$chapterNo]['gameCharacterId'];
                    $gameCharacterName = SekaiHelper::getGameCharacterNameById($gameCharacterId);
                    $title .= "[$gameCharacterName]";
                } else {
                    abort(404);
                }
                $Rankings = UserWorldBloomChapterRanking::where([
                    'eventId' => $eventId,
                    'gameCharacterId' => $gameCharacterId,
                ])->get();
            } else {
                $Rankings = ProjectSekai::getEventRankings($eventId, $status == 1 ? true : false);

                if (auth()->check()) {
                    $user = auth()->user();
                    $prskUser = $user->prskUser;
                    $CanSearch = true;
                    if ($prskUser) {
                        $SelfRankings = $prskUser->eventRankings()->where('eventId', $eventId)->first();

                        $CanSearch = true;

                        if ($user->accountId == 4) {
                        }
                    }

                    if (request('username')) {
                        $s_name = request('username');
                        $s_name = substr($s_name, 0, 8);
                        $SearchRankings = EventRanking::where([
                            'eventId' => $eventId,
                        ])->where('name', 'like', "%" . $s_name . "%")->limit(50)->get();
                    }
                }
            }
        }

        $jsonData4Js = SekaiHelper::GenerateJsonData4Js('event-rankings', $eventId);
        $rankings = $SearchRankings ?? $Rankings;
        if ($rankings != null && count($rankings) > 0) {
            $rankings = $rankings->sortBy("rank");
        }
        return view('pjsk.pages.event.rankingV3')->with(compact("title", "subTitle", "event", "afterCampaignId", "beforeCampaignId", 'CanSearch', 'rankings', 'jsonData4Js', 'errors', 'gameCharacterId', 'chapterNo', 'gameCharacterName'));
    }

    public function unitBorders(Request $request, ?string $unit_type = null)
    {
        $title = "團體精彩時刻";

        $unitProfiles = ProjectSekai::getMasterData('unitProfiles')
            ->keyBy('unit');
        $disqus_config = [
            'page' => [
                'url' => base_url().$request->path(),
                'identifier' => "dsgw:db-sekai:event-unit-border-common",
            ]
        ];
        if (!empty($unit_type)) {
            if($unit_type == "piapro"){
                // abort(404, "施工中");
            }
            if (isset($unitProfiles[$unit_type])) {
                $RK_TARGET = [1, 2, 3, 4, 5, 10, 20, 30, 40, 50, 100, 200, 300, 400, 500, 1000, 2000, 3000, 4000, 5000, 10000, 20000, 30000, 40000, 50000];
                $events = ProjectSekai::getMasterData('events')->filter(function ($item) {
                    $start = Carbon::createFromTimestamp($item['startAt'] / 1000, "Asia/Taipei");
                    $end = Carbon::createFromTimestamp($item['closedAt'] / 1000, "Asia/Taipei");
                    $now = Carbon::now("Asia/Taipei");
                    return $now >= $start && $now >= $end;
                })->where("unit", $unit_type);
                $event_rankings = EventRanking::whereIn('eventId', $events->pluck("id"))
                    ->whereIn('rank', $RK_TARGET)
                    ->get()
                    ->groupBy("eventId");
                $events = $events->map(function ($item) use ($event_rankings) {
                    $item["rankings"] = $event_rankings[$item['id']];
                    $start = Carbon::createFromTimestamp($item['startAt'] / 1000, "Asia/Taipei");
                    $end = Carbon::createFromTimestamp($item['closedAt'] / 1000, "Asia/Taipei");
                    $diffTime = $end->diff($start);
                    $daysDifference = $diffTime->days;
                    if ($diffTime->h >= 12) {
                        $daysDifference += 1;
                    }
                    $item["days"] = $daysDifference;
                    return $item;
                })->map(function ($group) {
                    return $group;
                });
                $jsonData4Js = SekaiHelper::GenerateJsonData4Js('event-unit-border-detail', null);
                $title = $unitProfiles[$unit_type]["unitProfileName"];
                $subTitle = "團體精彩時刻";
                return view('pjsk.pages.event.unit-border-detail')->with(compact("title", "subTitle", "events", "jsonData4Js", "disqus_config"));
            } else {
                abort(404);
            }
        }

        return view('pjsk.pages.event.unit-border-list')->with(compact("title", "unitProfiles"));
    }

    /**
     * Post a new comment
     *
     * Posts a new comment to a comment thread.
     *
     * ---
     *
     * ### Response Format
     *
     * Returns [CommentBundle](#commentbundle)
     *
     * @queryParam comment.commentable_id Resource ID the comment thread is attached to
     * @queryParam comment.commentable_type Resource type the comment thread is attached to
     * @queryParam comment.message Text of the comment
     * @queryParam comment.parent_id The id of the comment to reply to, null if not a reply
     */
    public function storeCmt(Request $request, int $eventId)
    {
        $user = auth()->user();

        $params = get_params(request()->all(), 'comment', [
            'commentable_id:int',
            'commentable_type',
            'message',
            'parent_id:int',
        ]);
        $params['accountId'] = optional($user)->getKey();
        if ($user->prskUser == null) {
            abort(403, '你尚未完成實名驗證, 請完成後再進行');
        }

        $comment = new SekaiComments($params);
        $comment->setCommentable();

        if ($comment->commentable_id != $eventId) {
            if ($comment->commentable_id == -1) {
                throw new ApiException(404, '此玩家未經實名驗證, 你無法在此留言', null);
            }
            abort(400, 'invalid commentable id');
        }

        if ($comment->commentable_type != "prsk-event") {
            abort(400, 'invalid commentable type');
        }

        if ($comment->commentable === null) {
            abort(404, '此玩家未經實名驗證, 你無法在此留言');
        }

        try {
            $comment->saveOrExplode();
        } catch (ModelNotSavedException $e) {
            abort(400, 'invalid request');
        }
        return CommentBundle::forComment($comment)->toArray();
    }
}
