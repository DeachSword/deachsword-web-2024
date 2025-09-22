<?php

namespace App\Jobs\d4dj;

use App\Models\D4DJ\D4Helpers;
use App\Models\D4DJ\D4Model;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;

class GetRaidActiveBosses implements ShouldQueue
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
    public function __construct($eventId, $region)
    {
        $this->eventId = $eventId;
        $this->region = $region;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $api_path = "get_active_bosses/{$this->eventId}";
        $fixed_region_name = '';
        if($this->region !== 'tw'){
            $fixed_region_name = '_' . $this->region;
        }
        $unitname = "d4dj{$fixed_region_name}/data/raid_bosses/{$this->eventId}.json";

        $new_data = D4Model::CallScApi($this->region, $api_path, 60 * 10);
        if ($new_data !== false) {
            $new_data2 = json_decode($new_data, true);
            if(isset($new_data2['Bosses'])){
                Storage::put($unitname, $new_data);
            }
        }
    }
}
