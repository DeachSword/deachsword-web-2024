<?php

namespace App\Jobs\ensemble;

use App\Models\ensemble\ArtistList;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Symfony\Component\Process\Process;

class UpdateRankingJob implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 1;
    public $maxTries = 1;
    public $timeout = 300;

    /**
     * Get the unique ID for the job.
     */
    public function uniqueId(): string
    {
        return "ensemble:UpdateRankingJobV2";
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
        $song_ids = ArtistList::pluck('id')->toArray();
        $currentHour = date('G');
        $currentHour2 = $currentHour >= 12 ? $currentHour - 12 : $currentHour + 12;
        print("當前時間{$currentHour}, {$currentHour2}");
        foreach ($song_ids as $song_id) {
            $_song_id = $song_id % 24;
            $_song_id2 = $_song_id % 12;
            if ($_song_id2 == 0) {
                $_song_id2 = 12;
            }
            if ($_song_id == $currentHour || $_song_id2 == $currentHour2) {
                $song = ArtistList::find($song_id);
                foreach ([0, 1, 2, 3] as $diff_type) {
                    print('處理:' . $song->song_eng_name . ':' . $diff_type);
                    $process = new Process(['psexec', '-i', '1', '-accepteula', '-u', 'dsgw', '-p', '', 'pythonw.exe', '/ensemble/main_api.py', $song->song_eng_name, "{$song_id}", "{$diff_type}"], 'c:/', ['SteamAppId' => '2581050']);
                    print($process->getCommandLine());
                    $process->setTimeout(300);
                    $process->run(null, ['SteamAppId' => '2581050']);
                    if ($process->isSuccessful()) {
                        print($process->getOutput());
                    } else {
                        print($process->getErrorOutput());
                        break;
                    }
                }
            }
        }
    }
}
