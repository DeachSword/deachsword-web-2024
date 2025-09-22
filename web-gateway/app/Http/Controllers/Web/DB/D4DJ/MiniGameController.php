<?php

namespace App\Http\Controllers\Web\DB\D4DJ;

use App\Models\D4DJ\D4Helpers;
use App\Models\D4DJ\D4Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

class MiniGameController extends BaseController
{
    public function __construct()
    {
        parent::__construct();
    }

    function GuessD4(Request $request, $region) {
        $all = D4Helpers::GetAllMusicAndChart();
        $mid = array_rand($all['musicIds']);
        $cri = url('db/d4dj/images/4' . $region . '/cri/preview/' . $mid . '.wav');
        $url = "nil";
        return view('d4dj.pages.minigame.guess-d4')->with([
            'title' => "MiniGame",
            'all_music' => $all,
            'mid' => $mid,
            'url' => $url
        ]);
    }

}