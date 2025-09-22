<?php

namespace App\Models\Gamer;

use Illuminate\Support\Facades\Http;

class GamerHelper
{
    public static function getForumBV3($bsn, $order = 'post', $page = 1, $type = 1)
    {
        return Http::get('https://api.gamer.com.tw/mobile_app/forum/v3/B.php', [
            'bsn' => $bsn,
            'order' => $order,
            'page' => $page,
            'type' => $type,
        ])->throw()->json();
    }
    public static function getForumCV3($bsn, $snA, $tunm = 1, $type = 1)
    {
        $page = ceil($tunm / 20);
        return Http::get('https://api.gamer.com.tw/mobile_app/forum/v3/C.php', [
            'bsn' => $bsn,
            'snA' => $snA,
            'page' => $page,
            'type' => $type,
        ])->throw()->json();
    }
}
