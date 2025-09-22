<?php

namespace App\Jobs\d4dj;

use App\Models\D4DJ\D4Helpers;
use App\Models\D4DJ\D4Model;
use App\Models\D4DJ\EventRanking;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;

class SyncEventRankings implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 1;
    public $maxTries = 1;
    public $timeout = 300;

    private $eventId;
    private $region;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($region)
    {
        $this->region = $region;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $dir_patch = '';
        if($this->region != 'tw'){
            $dir_patch = "_{$this->region}";
        }
        $directory = "d4dj{$dir_patch}/data/event_ranking";
        $files = Storage::files($directory);
        foreach ($files as $file) {
            $rankings = json_decode(Storage::get($file), true);
            $info = pathinfo($file);
            $event_id = (int) $info['filename'];

            foreach ($rankings as $_EventAggregationBaseKeyId => $_EventRankingData){
                if($_EventAggregationBaseKeyId == "_keys"){
                    continue;
                }
                $FixedEventAggregationBaseKeyId = $_EventAggregationBaseKeyId;
                $FixedEventAggregationBaseKeyVal = 0;
                if (strstr($FixedEventAggregationBaseKeyId, '_')) {
                    $event_split = explode('_', $FixedEventAggregationBaseKeyId);
                    $FixedEventAggregationBaseKeyId = (int) $event_split[0];
                    $FixedEventAggregationBaseKeyVal = (int) $event_split[1];
                }else{
                    $FixedEventAggregationBaseKeyId = (int) $_EventAggregationBaseKeyId;
                }
                foreach ($_EventRankingData[1] as $_EventRank){
                    $EventRank = D4Helpers::GetSerializationData('event_rank', $_EventRank);
            
                    // id, eventId, aggregation_id, number, region, point, rank, user_id, user_profile, created_at, updated_at
                    $ranking = new EventRanking;
                    $ranking->eventId = $event_id;
                    $ranking->aggregation_id = $FixedEventAggregationBaseKeyId;
                    $ranking->number = $FixedEventAggregationBaseKeyVal;
                    $ranking->region = D4Helpers::GetRegionType($this->region);
                    $ranking->point = $EventRank['point'];
                    $ranking->rank = $EventRank['rank'];
                    $ranking->user_id = $EventRank['user_profile']['id'];
                    $ranking->user_profile = $EventRank['user_profile'];
                    $ranking->save();
                }
            }
        }
    }
}
