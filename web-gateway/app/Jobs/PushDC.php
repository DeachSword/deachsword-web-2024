<?php

namespace App\Jobs;

use App\Models\GlobalModel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class PushDC implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    private $globalModel;
    private $msg;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct(string $msg)
    {
        $this->globalModel = new GlobalModel();
        $this->msg = $msg;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $SLEEP_TIME = 60 * 60;
        $hash = md5($this->msg);
        $cache = $this->globalModel->GetGlobalSettingVal('PUSH_DC_CACHE');
        if ($cache != null) {
            if (array_key_exists($hash, $cache)) {
                if ($cache[$hash] + $SLEEP_TIME > time()) {
                    return;
                }
            }
            $cache[$hash] = time();
        } else {
            $cache = [
                $hash => time(),
            ];
        }
        $this->globalModel->SaveGlobalSettingVal('PUSH_DC_CACHE', $cache);

        global $account;
        $this->pushDC(null, "GW Notify", [
            [
                "title" => "GW Notify\nTime: <t:" . time() . ">",
                "description" => mb_strcut($this->msg, 0, 1800),
                "type" => "rich",
                "timestamp" => date("c", strtotime("now")),
                "color" => hexdec("ff66ab"),
            ],
        ]);
    }
    
    public function pushDC($content, $username="DearSakura Post Admin", $embeds=null, $webhookurl=''){
        if(empty($webhookurl)) $webhookurl = getenv("DISCORD_WEBHOOK_URL");
        $timestamp = date("c", strtotime("now"));
        $json_data = [
            "content" => $content,
            "username" => $username
        ];
        
        if($embeds != null) $json_data['embeds'] = $embeds;

        $json_data = json_encode($json_data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $ch = curl_init($webhookurl);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-type: application/json'));
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $json_data);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
        curl_setopt($ch, CURLOPT_HEADER, 0);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        
        $response = curl_exec($ch);
        curl_close($ch);
    }

}
