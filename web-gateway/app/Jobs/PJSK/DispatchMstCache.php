<?php

namespace App\Jobs\PJSK;

use App\Libraries\Sekai\MstStoreV2;
use App\Models\pjsk\PjskMstCacheV2;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DispatchMstCache implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 1;
    public $maxTries = 1;
    public $timeout = 60 * 30;
    public $failOnTimeout = false;

    private $table_name;
    private $mst_ver;
    private $data;
    public $uniqueFor = 60 * 5;
    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($table_name, $mst_ver, $data)
    {
        $this->table_name = $table_name;
        $this->mst_ver = $mst_ver;
        $this->data = $data;
    }

    public function uniqueId()
    {
        return $this->table_name . ':' . $this->mst_ver;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        Log::channel("stderr")->debug("[SekaiMstStoreV2] save : clear data for {$this->table_name}...");
        MstStoreV2::batchDelete($this->table_name, $this->mst_ver);

        $base_attributes = [
            'name' => $this->table_name,
            'version' => $this->mst_ver,
            'cache_version' => MstStoreV2::CACHE_VERSION,
        ];
        foreach ($this->data as $key => $value) {
            $record = $base_attributes;
            $record['data'] = $value;
            if (isset($value["id"])) {
               // $record['data_id'] = $value["id"];
            }
            $record['key_id'] = $key;

            $records_to_insert[] = $record;
        }
        if (!empty($records_to_insert)) {
            Log::channel("stderr")->debug("[SekaiMstStoreV2] save: Inserting " . count($records_to_insert) . " records for {$this->table_name}...");
            $allRecords = [];
            $hashed_recodes = [];
            foreach ($records_to_insert as $record) {
                $allRecords = array_merge($allRecords, PjskMstCacheV2::flattenForInsertWithUuid($record['data'], $record, null, null, $hashed_recodes));
            }
            unset($hashed_recodes);
            Log::channel("stderr")->debug("[SekaiMstStoreV2] save: allRecords " . count($allRecords) . " records for {$this->table_name}.");
            foreach (array_chunk($allRecords, 2000) as $chunk) {
                DB::connection('pjsk')->table('pjsk_mst_caches_v2')->insert($chunk);
                Log::channel("stderr")->debug("[SekaiMstStoreV2] save: records updated...");
            }
            Log::channel("stderr")->debug("[SekaiMstStoreV2] save: Insert completed for {$this->table_name}.");
        }
    }
}
