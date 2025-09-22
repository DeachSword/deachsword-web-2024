<?php

namespace App\Jobs\Gamer;

use App\Jobs\PushDC4Webhooks;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class FetchSteam implements ShouldQueue, ShouldBeUnique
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
        return "FetchGamerQueue:FetchSteam";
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
            'bsn' => '60599',
            // 'order' => 'post',
            'page' => '1',
            'type' => '1',
            'subbsn' => '10', // 免費抽獎
        ])->throw()->json();

        foreach ($response['data']['list'] as $postInfo) {
            $unitKey = "{$postInfo['bsn']}_{$postInfo['snA']}";

            if (isset($caches[$unitKey])) {
                continue;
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
            $basetimer = 1704311063;
            if (true) { // 所有文章都push
                if ($postInfo['reply_timestamp'] <= $basetimer) {
                    continue; // 初始init時間, 過濾時間前的文章不檢索
                }

                $randomR = mt_rand(0, 255);
                $randomG = mt_rand(0, 255);
                $randomB = mt_rand(0, 255);

                $randomColor = sprintf("%02X%02X%02X", $randomR, $randomG, $randomB);
                PushDC4Webhooks::dispatchSync(getenv("TEST_DC_WEBHOOK_URL_34"), null, "蒸氣客家人", [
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
                ]);
            }
        }

        if ($caches) {
            Storage::disk("local")->put($caches_file_unitname, json_encode($caches));
        }
    }
}
