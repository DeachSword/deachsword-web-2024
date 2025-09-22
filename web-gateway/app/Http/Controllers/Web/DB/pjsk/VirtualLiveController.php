<?php

namespace App\Http\Controllers\Web\DB\pjsk;

use App\Http\Controllers\Controller;
use App\Models\pjsk\ProjectSekai;
use Illuminate\Http\Request;

class VirtualLiveController extends Controller
{
    public function __construct()
    {
        parent::__construct();
    }

    function list() {
        $title = "虛擬LIVE一覽";
        $virtualLives = ProjectSekai::getTriagedDatas('virtualLives', 'startAt', 'endAt', [
            'now' => 'seq',
        ]);

        return view('pjsk.pages.virtualLive.list')->with([
            'title' => $title,
            'virtualLives' => $virtualLives,
        ]);
    }

    public function detail(Request $request, int $gachaId)
    {
        $title = "未知的招募活動";
        $subTitle = "招募";
        $status = -1;
        $eventsDB = ProjectSekai::getMasterData('gachas');
        $info = null;
        foreach ($eventsDB as $event) {
            if ($event['id'] == $gachaId) {
                $info = $event;
                $title = "{$event['name']}";
                $status = 2;
                if (time() >= $event['startAt'] / 1000) {
                    if (time() < $event['endAt'] / 1000) {
                        $status = 1;
                    }
                }
            }
        }
        if ($status != -1) {
            //$rankings = ProjectSekai::getEventRankings($eventId, $status == 1 ? true : false);
        }
        return view('pjsk.pages.card.detail')->with([
            'title' => $title,
            'subTitle' => $subTitle,
            'status' => $status,
            'info' => $info,
        ]);
    }
}
