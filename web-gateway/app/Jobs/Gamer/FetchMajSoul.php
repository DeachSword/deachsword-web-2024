<?php

namespace App\Jobs\Gamer;

use App\Jobs\PushDC4Webhooks;
use App\Models\Gamer\GamerHelper;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Carbon\Carbon;

class FetchMajSoul implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 1;
    public $maxTries = 1;
    public $timeout = 600;

    /**
     * Get the unique ID for the job.
     */
    public function uniqueId(): string
    {
        return "FetchGamerQueue:FetchMajSoul";
    }

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct()
    {

    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $caches = null;
        $caches_file_unitname = "gamer/setting/cache.json";
        if (Storage::disk("local")->exists($caches_file_unitname)) {
            $caches = json_decode(Storage::disk("local")->get($caches_file_unitname), true);
        } else {
            $caches = [];
        }

        $URL = "https://api.gamer.com.tw/mobile_app/forum/v3/B.php?bsn=36476&order=post&page=1&type=1";

        $response = Http::get('https://api.gamer.com.tw/mobile_app/forum/v3/B.php', [
            'bsn' => '36476',
            'order' => 'post',
            'page' => '1',
            'type' => '1',
        ])->throw()->json();

        foreach ($response['data']['list'] as $postInfo) {
            $unitKey = "{$postInfo['bsn']}_{$postInfo['snA']}";
            $isFirst = true;
            if (isset($caches[$unitKey])) {
                $isFirst = false;
                if ($caches[$unitKey] + 60 * 60 > $postInfo['reply_timestamp']) {
                    continue;
                }
            }
            $date = Carbon::createFromTimestamp($postInfo['reply_timestamp']);
            $now = Carbon::now();

            // 判定是否在過去24小時內
            if (!$date->greaterThanOrEqualTo($now->subDay())) {
                continue;
            }
            $caches[$unitKey] = $postInfo['reply_timestamp'];

            // 判定
            $pattern = "/情報|兌換/";
            if (preg_match($pattern, $postInfo['title'])) {
                $randomR = mt_rand(0, 255);
                $randomG = mt_rand(0, 255);
                $randomB = mt_rand(0, 255);
                $randomColor = sprintf("%02X%02X%02X", $randomR, $randomG, $randomB);
                $RICH_DATA = [];

                if (!$isFirst && $postInfo['renum'] > 0) {
                    continue;

                    // 內文獲取
                    $c_info = GamerHelper::getForumCV3($postInfo['bsn'], $postInfo['snA']);
                    $breakPush = false;
                    foreach ($c_info['list'] as $replyInfo) {
                        if ($replyInfo['position'] == 1) {
                            continue; // 跳過主樓
                        }
                        $reply_content = strip_tags(br2nl($replyInfo['content_html']));
                        if (preg_match($pattern, $reply_content)) {
                            $unitKey2 = "C:{$replyInfo['sn']}_{$replyInfo['snA']}";
                            if (isset($caches[$unitKey2])) {
                                continue;
                            }
                            $caches[$unitKey2] = time();
                            $RICH_DATA[] = [
                                "title" => $replyInfo['title'],
                                "url" => "https://forum.gamer.com.tw/Co.php?bsn={$postInfo['bsn']}&sn={$replyInfo['sn']}",
                                "description" => $reply_content,
                                "type" => "rich",
                                "timestamp" => date("c", strtotime($replyInfo['date'])),
                                "color" => hexdec($randomColor),
                                "footer" => [
                                    "text" => "巴哈姆特電玩資訊站 | forum.gamer.com.tw",
                                ],
                            ];
                        }
                    }
                } else {
                    $RICH_DATA = [
                        [
                            "title" => $postInfo['title'],
                            "url" => "https://forum.gamer.com.tw/C.php?bsn={$postInfo['bsn']}&snA={$postInfo['snA']}",
                            "description" => $postInfo['summary'],
                            "type" => "rich",
                            "timestamp" => date("c", $postInfo['reply_timestamp']),
                            "color" => hexdec($randomColor),
                            "footer" => [
                                "text" => "巴哈姆特電玩資訊站 | forum.gamer.com.tw",
                            ],
                            "image" => [
                                'url' => $postInfo['thumbnail'],
                            ],
                        ],
                    ];
                }
                if ($RICH_DATA) {
                    PushDC4Webhooks::dispatchSync(getenv("TEST_DC_WEBHOOK_URL_23"), null, "雀雀小姬姬", $RICH_DATA);
                    PushDC4Webhooks::dispatchSync(getenv("TEST_DC_WEBHOOK_URL_makiyui"), null, null, $RICH_DATA);
                }
            }
        }

        if ($caches) {
            Storage::disk("local")->put($caches_file_unitname, json_encode($caches));
        }
    }
}
