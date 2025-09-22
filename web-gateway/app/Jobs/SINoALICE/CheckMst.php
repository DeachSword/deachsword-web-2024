<?php

namespace App\Jobs\SINoALICE;

use App\Jobs\PushDC;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;

class CheckMst implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    private $region;
    private $mstTables;
    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct(string $region, array $mstTables)
    {
        $this->region = $region;
        $this->mstTables = $mstTables;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $checks = [];
        $updated = [];
        $failed = [];
        $missing = [];
        $ex_msg = null;
        $checker_unitname = "soa/{$this->region}/mst/checker.json";
        $checker = [];
        if (Storage::exists($checker_unitname)) {
            $checker = json_decode(Storage::get($checker_unitname), true);
        }
        foreach ($this->mstTables as $tableName) {
            $unitname = "soa/{$this->region}/mst/{$tableName}.json";
            if (Storage::exists($unitname)) {
                $lastmodified = 0;
                if (isset($checker[$tableName])) {
                    $lastmodified = $checker[$tableName];
                }
                if (time() > ($lastmodified + 60 * 60 * 1)) {
                    $checks[] = $tableName;
                }
            } else {
                $checks[] = $tableName;
            }
            $checker[$tableName] = time();
        }
        Storage::put($checker_unitname, json_encode($checker));
        $header = [];
        $context = stream_context_create(array(
            "http" => array(
                "method" => "GET",
                "header" => implode("\r\n", $header),
                // 'timeout' => 30,
            ),
        ));
        if ($checks) {
            foreach ($checks as $tableName) {
                $unitname = "soa/{$this->region}/mst/{$tableName}.json";
                $api_path = "soa_{$this->region}/mst/{$tableName}";
                try {
                    $data_json = file_get_contents("http://python:5000/serverbot/line/nds/{$api_path}", false, $context);
                    $data = json_decode($data_json, true);
                    if (isset($data[0])) {
                        Storage::put($unitname, json_encode($data));
                        $updated[] = $tableName;
                    } else {
                        $missing[] = $tableName;
                    }
                } catch (\Exception$ex) {
                    $failed[] = $tableName;
                    $ex_msg = $ex->getMessage();
                }
            }
            if ($missing) {
                PushDC::dispatchSync("檢查mst...{$this->region}" . json_encode($checks) . "\n缺失:" . json_encode($missing) . "\n更新:" . json_encode($updated) . "\n失敗:" . json_encode($failed) . "\n失敗原因:" . $ex_msg);
            }
        }
    }
}
