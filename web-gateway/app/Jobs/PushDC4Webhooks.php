<?php

namespace App\Jobs;

use App\Models\GlobalModel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;

class PushDC4Webhooks implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    private $globalModel;
    private $url;
    private $content;
    private $username;
    private $embeds;
    private $fileContent;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct(string $url, $content, $username = null, $embeds = null, $fileContent = null)
    {
        $this->globalModel = new GlobalModel();
        $this->url = $url;
        $this->content = $content;
        $this->username = $username;
        $this->embeds = $embeds;
        $this->fileContent = $fileContent;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $SLEEP_TIME = 60 * 60;
        $hash = md5("{$this->url}_{$this->content}_{$this->username}_" . json_encode($this->embeds));
        $cache = $this->globalModel->GetGlobalSettingVal('PUSH_DC_WEBHOOKS_CACHE');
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
        $this->globalModel->SaveGlobalSettingVal('PUSH_DC_WEBHOOKS_CACHE', $cache);

        $timestamp = date("c", strtotime("now"));
        $json_data = [
            "content" => $this->content,
            "username" => $this->username,
        ];

        if ($this->embeds != null) {
            $json_data['embeds'] = $this->embeds;
        }

        $json_data_str = json_encode($json_data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        if ($this->fileContent != null) {
            $resp = Http::attach(
                'file',
                $this->fileContent,
                'file.txt'
            )->post($this->url, $json_data);
        } else {
            $resp = Http::post($this->url, $json_data);
        }

        if ($resp->failed()) {
            PushDC::dispatchSync("[PushDC4Webhooks] push failed!\n{$json_data_str}\n{$resp->body()}");
        }
    }
}
