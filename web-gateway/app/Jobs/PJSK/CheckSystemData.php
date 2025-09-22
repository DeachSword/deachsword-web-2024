<?php

namespace App\Jobs\PJSK;

use App\Jobs\PushDC;
use App\Libraries\Sekai\MstStore;
use App\Libraries\Sekai\MstStoreV2;
use App\Models\pjsk\MstVersionCompare;
use App\Models\pjsk\ProjectSekai;
use App\Models\Subscription;
use App\Singletons\SekaiMst;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use PhpMqtt\Client\Facades\MQTT;

class CheckSystemData implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 1;
    public $maxTries = 1;
    public $timeout = 60 * 30;
    public $failOnTimeout = false;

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
        $nowVersion = null;
        $system_version_unitname = "pjsk/setting/system_version.json";
        if (Storage::exists($system_version_unitname)) {
            $nowVersion = json_decode(Storage::get($system_version_unitname), true);
        }
        $newSystem = ProjectSekai::checkGetApi("version", 60 * 5);
        if ($newSystem == false) {
            return;
        }

        $newSystem = json_decode($newSystem, true);
        $needUpdate = false;
        $nowDataVersion = null;
        if (isset($newSystem['dataVersion'])) {
            if ($nowVersion != null) {
                $nowDataVersion = $nowVersion['dataVersion'];
                $newDataVersion = $newSystem['dataVersion'];
                // if (version_compare($newDataVersion, $nowDataVersion, '>')) {
                if ($newDataVersion != $nowDataVersion) {
                    $needUpdate = true;
                }
            } else {
                $needUpdate = true;
                $newDataVersion = $newSystem['dataVersion'];
                PushDC::dispatchSync("沒有現存版本...");
            }
        }
        if ($needUpdate) {
            PushDC::dispatchSync("CheckSystemData Start update system version....");
            $masterData = ProjectSekai::checkGetApi("master", 0);
            try {
                $masterData = json_decode($masterData, true);
                foreach ($masterData as $m_key => $m_val) {
                    $master_unit_path = "pjsk/data/{$m_key}.json";
                    $master_backup_path = "pjsk/data/{$newDataVersion}/{$m_key}.json";
                    Storage::put($master_unit_path, json_encode($m_val));
                    Storage::put($master_backup_path, json_encode($m_val));

                    // 清除快取
                    foreach ([0, 1] as $skip_map) {
                        $cache_key_v2 = SekaiMst::$SEKAI_CACHE_KEY_PREFIX . "{$m_key}-{$skip_map}";
                        cache_forget_with_fallback($cache_key_v2);
                        $cache_key_v2 = SekaiMst::$SEKAI_CACHE_KEY_PREFIX . "{$newDataVersion}-{$m_key}-{$skip_map}";
                        cache_forget_with_fallback($cache_key_v2);
                    }
                }
                cache_forget_with_fallback(MstStore::onlineVersionKey());
                cache_forget_with_fallback(MstStoreV2::onlineVersionKey());
                app('sekai-mst')->resetMemoized();
                Storage::put($system_version_unitname, json_encode($newSystem));
            } catch (\Throwable$th) {
                PushDC::dispatchSync("CheckSystemData Master Error!\nTraget: " . $th->getTraceAsString());
            }
            PushDC::dispatchSync("CheckSystemData Start update system version done!\nnowDataVersion: {$nowDataVersion}\nnewDataVersion: {$newDataVersion}!");

            // MQTT PUSH
            if ($nowDataVersion != null) {
                $CompareDatas = ProjectSekai::GetMstVersionCompareData($newDataVersion, $nowDataVersion);
                $AC = 0;
                $UC = 0;
                $MC = 0;
                foreach ($CompareDatas as $mstTable => $tt) {
                    foreach ($tt as $tkey => $tvv) {
                        if ($tvv['CHECK_TYPE'] == 'ADDED') {
                            $AC++;
                        } elseif ($tvv['CHECK_TYPE'] == 'UPDATED') {
                            $UC++;
                        } else {
                            $MC++;
                        }
                    }
                }
                $quary = [
                    'target_version' => $newDataVersion,
                    'compare_version' => $nowDataVersion,
                ];
                $mvc = MstVersionCompare::where($quary)->first();
                $SUBS = Subscription::where([
                    'otype' => 5,
                ])->get()->all();
                $_SUB_NAME = "{$newDataVersion} | Mst更新";
                $_SUB_URL = base_url() . "/db/pjsk/mvc/{$mvc->hash}/detail";
                $_SUB_TEXT = "資料庫已更新遊戲Mst: {$nowDataVersion} > {$newDataVersion}\n\n◆ 新增了{$AC}筆資料\n◆ 更新了{$UC}筆資料\n◆ 移除了{$MC}筆資料\n\n你可以在[這裡]({$_SUB_URL})查看詳細資料";
                $_SUB_ICON = base_url() . "/db/pjsk/images/ab/character/member_cutout/res017_no005/normal.png";
                $_SUB_THUMBNAIL = null;
                $_SUB_IMAGE = null;
                $mqtt = MQTT::connection();
                foreach ($SUBS as $_SUB_DATA) {
                    $mqtt->publish("gw-web/DearSakura", json_encode([
                        'name' => $_SUB_NAME,
                        'to' => $_SUB_DATA->ofrom,
                        'text' => $_SUB_TEXT,
                        'icon_url' => $_SUB_ICON,
                        "footer" => [
                            "text" => "Mst Updated | 世界計畫繽紛舞台！feat. 初音未來",
                            "icon_url" => base_url() . "/db/pjsk/images/ab/character/member_cutout/res017_no005/normal.png",
                            "url" => $_SUB_URL,
                        ],
                        "color" => hexdec("719561"),
                        "author_url" => $_SUB_URL,
                        "thumbnail" => ["url" => $_SUB_THUMBNAIL],
                        "image" => ["url" => $_SUB_IMAGE],
                        "sub_id" => $_SUB_DATA->id,
                    ]));
                }
                $mqtt->disconnect();
            }
        }
    }

    public function failed(\Throwable$exception)
    {
        // PushDC::dispatchNow("[ JOB ] CheckSystemData Error!\nTraget: ".$exception->getTraceAsString());
    }
}
