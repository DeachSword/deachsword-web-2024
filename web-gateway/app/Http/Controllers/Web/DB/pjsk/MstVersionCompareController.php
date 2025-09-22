<?php

namespace App\Http\Controllers\Web\DB\pjsk;

use App\Http\Controllers\Controller;
use App\Models\pjsk\MstVersionCompare;
use Illuminate\Http\Request;

class MstVersionCompareController extends Controller
{
    public function __construct()
    {
        parent::__construct();
    }

    public function detail(Request $request, string $hash)
    {
        $title = "找不到紀錄";
        $subTitle = "版本更新";
        $quary = [
            'hash' => $hash,
        ];
        $mvc = MstVersionCompare::where($quary)->first();
        if ($mvc) {
            $target_version = $mvc->target_version;
            $compare_version = $mvc->compare_version;
            $title = "{$compare_version}至{$target_version}";
            AddGlobalViewCount('www', request()->path(), $title . " | PJSK 版本更新");
        }
        return view('pjsk.pages.mvc.detail')->with([
            'title' => $title,
            'subTitle' => $subTitle,
            'mvc' => $mvc,
        ]);
    }
}
