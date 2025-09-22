<?php

namespace App\Jobs\SINoALICE;

use App\Jobs\PushDC;
use App\Models\SINoALICE\AliceModel;
use App\Models\SINoALICE\MstTable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class CheckMstV2 implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    private $region;
    private $mstTables;
    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct(string $region)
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
        $check_mst_version = AliceModel::reqApi($this->region, "mst/check_mst_version");
        if ($check_mst_version) {
            $check_mst_version = json_decode($check_mst_version, true);
            foreach ($check_mst_version['mstVersionSummaryList'] as $mstVersionSummary) {
                $state = MstTable::where([
                    'mstTableId' => $mstVersionSummary['mstTableId'],
                    'version' => $mstVersionSummary['version'],
                ]);
                $state = $state->exists();
                if (!$state) {
                    $table_data = AliceModel::reqApi($this->region, "mst_v2/{$mstVersionSummary['mstTableId']}");
                    if ($table_data) {
                        $table_data = json_decode($table_data, true);
                        if (isset($table_data['mstList'])) {
                            $table = new MstTable;
                            $table->mstTableId = $mstVersionSummary['mstTableId'];
                            $table->version = $mstVersionSummary['version'];
                            $table->data = $table_data['mstList'];
                            $table->save();
                        } else {
                            PushDC::dispatchSync("[CheckMstV2] 沒有 mstList 資料: {$mstVersionSummary['mstTableId']}! \n\n```{$table_data}```");
                        }
                    } else {
                        // PushDC::dispatchSync("[CheckMstV2] 無法獲取 Mst: {$mstVersionSummary['mstTableId']}! \n\n```{$table_data}```");
                    }
                }
            }
        } else {
            PushDC::dispatchSync("[CheckMstV2] 無法獲取 Mst Version!");
        }
    }
}
