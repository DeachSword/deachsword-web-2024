<?php

namespace App\Jobs\Gamer;

use App\Jobs\PushDC4Webhooks;
use App\Models\Gamer\GamerHelper;
use DateTime;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Contracts\Queue\ShouldBeUnique;

class FetchStarRail implements ShouldQueue, ShouldBeUnique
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
        return "FetchGamerQueue:FetchStarRail";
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

        $URL = "https://api.gamer.com.tw/mobile_app/forum/v3/B.php?bsn=60599&order=post&page=1&type=1&subbsn=10";

        $response = Http::get('https://api.gamer.com.tw/mobile_app/forum/v3/B.php', [
            'bsn' => '72822',
            // 'order' => 'post',
            'page' => '1',
            'type' => '1',
            'subbsn' => '8', // 內鬼
        ])->throw()->json();

        foreach ($response['data']['list'] as $postInfo) {
            $unitKey = "{$postInfo['bsn']}_{$postInfo['snA']}";

            if (isset($caches[$unitKey])) {
                if ($caches[$unitKey] + 60 * 60 > $postInfo['reply_timestamp']) {
                    continue;
                }
            }
            $caches[$unitKey] = $postInfo['reply_timestamp'];

            // 判定
            $pattern = "/版本|內鬼|來源|活動/";
            $ban_words = "/妮可少女|閒聊|廢文|實戰|Zenith/";
            $basetimer = 1743616993; 
            if (true) { // 所有文章都push
                if ($postInfo['reply_timestamp'] <= $basetimer) {
                    continue; // 初始init時間, 過濾時間前的文章不檢索
                }
                $randomR = mt_rand(0, 255);
                $randomG = mt_rand(0, 255);
                $randomB = mt_rand(0, 255);
                $randomColor = sprintf("%02X%02X%02X", $randomR, $randomG, $randomB);
                $RICH_DATA = [];

                if ($postInfo['renum'] > 0) {
                    // 內文獲取
                    $c_info = GamerHelper::getForumCV3($postInfo['bsn'], $postInfo['snA']);
                    $tnum = $c_info['otherInfo']['tnum'];
                    if ($tnum > 20) {
                        $c_info = GamerHelper::getForumCV3($postInfo['bsn'], $postInfo['snA'], $tnum);
                    }
                    $c_post_list = $c_info['list'];
                    usort($c_post_list, function ($a, $b) {
                        // 將 'position' 以大至小的順序進行比較
                        return $b['position'] - $a['position'];
                    });
                    foreach ($c_post_list as $replyInfo) {
                        if ($replyInfo['position'] == 1) {
                            continue; // 跳過主樓
                        } elseif (count($RICH_DATA) >= 5) {
                            break;
                        }
                        $reply_content = strip_tags(br2nl($replyInfo['content_html']));
                        if (preg_match($pattern, $reply_content) && !preg_match($ban_words, $reply_content) && !preg_match($ban_words, $replyInfo['title'])) {
                            $unitKey2 = "C:{$replyInfo['sn']}_{$replyInfo['snA']}";
                            if (isset($caches[$unitKey2])) {
                                continue;
                            }
                            $caches[$unitKey2] = time();

                            $img = null;
                            preg_match('/<img\s.*?\bsrc=\\"(.*?)\\".*?>/si', $replyInfo['content_html'], $images);
                            if ($images && isset($images[1])) {
                                $img = [
                                    'url' => $images[1],
                                ];
                            }

                            $RICH_DATA[] = [
                                "title" => $replyInfo['title'],
                                "url" => "https://forum.gamer.com.tw/Co.php?bsn={$postInfo['bsn']}&sn={$replyInfo['sn']}",
                                "description" => $reply_content,
                                "type" => "rich",
                                // "timestamp" => (new DateTime())->format(DateTime::ATOM),
                                "color" => hexdec($randomColor),
                                "footer" => [
                                    "text" => "巴哈姆特電玩資訊站 | forum.gamer.com.tw",
                                ],
                                "image" => $img,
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
                    PushDC4Webhooks::dispatchSync(getenv("TEST_DC_WEBHOOK_URL_22"), null, "崩壞：內鬼鐵道", $RICH_DATA);
                }
            }
        }

        if ($caches) {
            Storage::disk("local")->put($caches_file_unitname, json_encode($caches));
        }
    }
}
