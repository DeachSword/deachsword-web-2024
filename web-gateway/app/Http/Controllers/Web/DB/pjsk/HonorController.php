<?php

namespace App\Http\Controllers\Web\DB\pjsk;

use App\Models\pjsk\PjskUser;
use App\Models\pjsk\PlayerMusicResults;
use App\Models\pjsk\PlayerPps;
use App\Models\pjsk\ProjectSekai;
use App\Models\pjsk\SekaiHelper;
use App\Models\pjsk\UserMusicDifficultyClearCount;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class HonorController extends BaseController
{
    public function __construct()
    {
        parent::__construct();
    }


    public function list(Request $request)
    {
        $title = "稱號一覽";

       
        return view('pjsk.pages.honor.list')->with([
            'title' => $title,
            'APP_NAME' => '稱號一覽',
        ]);
    }
}

