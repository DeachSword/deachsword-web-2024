<?php

namespace App\Jobs\PJSK;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;

class PlayerRankingUpdate implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 1;
    public $maxTries = 1;
    public $timeout = 60;

    private $userId;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct(int $userId)
    {
        $this->userId = $userId;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        return;
        $directory = "pjsk/event";
        $rankings = [];
        $files = Storage::files($directory);
        $event_ranking_unitname = "/pjsk\/event\/event_(.*?)_rankings\.json/";
        $event_ranking_cache = "pjsk/event/player_cache/{$this->userId}.json";
        foreach ($files as $file) {
            $event = json_decode(Storage::get($file), true);
            foreach ($event as $rank) {
                if ($rank['userId'] == $this->userId) {
                    preg_match($event_ranking_unitname, $file, $matches);
                    $rankings[$matches[1]] = $rank;
                    break;
                }
            }
        }
        ksort($rankings);
        Storage::put($event_ranking_cache, json_encode($rankings));
        app('queue.worker')->shouldQuit = 1;
    }
}
