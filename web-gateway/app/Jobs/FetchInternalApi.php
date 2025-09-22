<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;

class FetchInternalApi implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    private $apiPath;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct(string $apiPath)
    {
        $this->apiPath = $apiPath;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $header = [];
        $context = stream_context_create(array(
            "http" => array(
                "method" => "GET",
                "header" => implode("\r\n", $header),
                'timeout' => 60,
            ),
        ));
        $data_json = @file_get_contents("http://python:5000/{$this->apiPath}", false, $context);

        $json_data = [
            "content" => null,
            "username" => "API Callback",
        ];
        $resp = Http::attach(
            'file',
            $data_json,
            'file.txt'
        )->post(getenv("DISCORD_WEBHOOK_URL"), $json_data);

        if ($resp->failed()) {
            PushDC::dispatchSync("[FetchInternalApi] push failed!\n{$resp->body()}");
        }
    }

}
