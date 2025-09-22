<?php

namespace App\Jobs\d4dj;

use App\Jobs\PushDC;
use App\Models\D4DJ\D4Helpers;
use App\Models\D4DJ\D4Model;
use App\Models\D4DJ\D4MstTable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use PhpMqtt\Client\Facades\MQTT;

class UpdateD4MstTables implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 1;
    public $maxTries = 1;
    public $timeout = 300;

    private $region;
    private $regionType;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($region)
    {
        $this->region = $region;
        $this->regionType = D4Helpers::GetRegionType($region);
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $api_path = "{$this->region}/mst/master_versions";
        $new_data = D4Model::CheckGetApi($api_path, 60 * 10);
        $updated = [];
        $FAILED = [];
        if ($new_data !== false) {
            $master_versions = json_decode($new_data, true);
            foreach ($master_versions as $mst_name => $mst_rev) {
                [$mst_ver, $mst_size] = $mst_rev;
                $query = [
                    'region' => $this->regionType,
                    'name' => $mst_name,
                    'revision' => $mst_ver,
                ];
                if (!D4MstTable::where($query)->exists()) {
                    $api_path = "{$this->region}/mst/{$mst_name}";
                    $mst_data = D4Model::CheckGetApi($api_path, 0);
                    if ($mst_data !== false) {
                        $mst_data = json_decode($mst_data, true);

                        $mst_new = new D4MstTable;
                        $mst_new->region = $this->regionType;
                        $mst_new->name = $mst_name;
                        $mst_new->revision = $mst_ver;
                        $mst_new->data = $mst_data;
                        $mst_new->save();
                        $updated[$mst_name] = $mst_ver;
                    } else {
                        $FAILED[] = $mst_name;
                    }
                }
            }
            if ($FAILED) {
                PushDC::dispatchSync("[UpdateD4MstTables][{$this->region}] 無法獲取 mst: " . json_encode($FAILED));
            }
            if ($updated) {
                $_SUB_NAME = "Mst更新";
                $_SUB_TEXT = "資料庫已更新遊戲Mst: ";
                $i = 1;
                foreach ($updated as $mst_name => $mst_ver) {
                    $_SUB_TEXT .= "\n{$i}. {$mst_name}: {$mst_ver}";
                    $i++;
                }

                $mqtt = MQTT::connection();
                $mqtt->publish("gw-web/DearSakura", json_encode([
                    'text' => $_SUB_TEXT,
                    'name' => $_SUB_NAME,
                    'to' => "530679985795760148",
                    "footer" => [
                        "text" => "[DEVKIT] Mst | D4DJ " . strtoupper($this->region),
                        "icon_url" => base_url() . "/db/d4dj/images/4tw/ab/card_icon/40220012.png",
                    ],
                    "color" => hexdec("DC9D00"),
                ]));
                $mqtt->disconnect();
            }
        } else {
            PushDC::dispatchSync("[UpdateD4MstTables][{$this->region}] 無法獲取 mst versions!");
        }
    }
}
