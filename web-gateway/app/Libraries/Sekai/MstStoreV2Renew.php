<?php

declare (strict_types = 1);

namespace App\Libraries\Sekai;

use App\Jobs\PJSK\DispatchMstCache;
use App\Models\pjsk\PjskMstCacheV2;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class MstStoreV2
{
    private const PREFIX = 'sekai-mst-store-v2-renew_6:';
    public const CACHE_VERSION = '1';

    public static function batchDelete(string $table_name, $mst_ver = null): void
    {
        $query = [
            'name' => $table_name,
            'version' => $mst_ver,
        ];
        PjskMstCacheV2::where($query)->delete();
    }

    public static function masterKey(string $table_name): string
    {
        return static::PREFIX . $table_name . ":master-info";
    }

    public static function onlineVersionKey(): string
    {
        return static::PREFIX . "online-version";
    }

    public static function pre_fetch(string $table_name, $mst_ver = null, $skip_map = false, $force_update = false)
    {
        $fetch_data = function () use ($table_name, $mst_ver, $skip_map) {
            $data = app('sekai-mst')->fetch($table_name, $mst_ver, $skip_map);

            if ($data !== null) {
                self::save($table_name, $data, $mst_ver);
            }
        };
        if ($force_update) {
            return $fetch_data();
        }
        if ($mst_ver === null) {
            $onlineVer = cache_remember_mutexed(static::onlineVersionKey(), 60 * 60, null, function () {
                $nowVersion = null;
                $system_version_unitname = "pjsk/setting/system_version.json";
                if (Storage::exists($system_version_unitname)) {
                    $nowVersion = json_decode(Storage::get($system_version_unitname), true);
                    return $nowVersion['dataVersion'] ?? null;
                }
            });
            $master_ver = Cache::get(static::masterKey($table_name));
            if ($master_ver === null || $master_ver != $onlineVer) {
                $fetch_data();
                Cache::put(static::masterKey($table_name), $onlineVer);
            }
        } else {
            $ids = PjskMstCacheV2::master($table_name, $mst_ver)->pluck('id')->toArray();
            if (!$ids) {
                $fetch_data();
            }
        }
    }

    public static function fetch(string $table_name, $mst_ver = null, $skip_map = false, $dataQuery = null, $fieldSelect = null): ?Collection
    {
        self::pre_fetch($table_name, $mst_ver);

        test_run_time("[SekaiMstStoreV2] fetch : {$table_name}", function () use ($table_name, $mst_ver, &$datas, $dataQuery, $fieldSelect) {
            $datas = PjskMstCacheV2::master($table_name, $mst_ver);
            if ($dataQuery !== null) {
                $datas = $datas->where($dataQuery);
            }
            if ($fieldSelect !== null) {
                $datas = $datas->select($fieldSelect);
            }
            $datas = $datas->get();
        });
        if ($datas->isNotEmpty()) {
            return $datas->pluck('data');
        } else {
            Log::channel("stderr")->error("[SekaiMstStore] fetch : no data for {$table_name}:{$mst_ver}...");
        }
        return collect();
    }

    public static function get(string $table_name, $id, $mst_ver = null): ?Collection
    {
        self::pre_fetch($table_name, $mst_ver);

        return test_run_time("[SekaiMstStore] get : {$table_name}", function () use ($table_name, $mst_ver, $id) {
            $r = PjskMstCacheV2::master($table_name, $mst_ver)->firstWhere([
                'data_id' => $id,
            ]);
            if ($r === null) {
                return null;
            }
            return collect($r->data);
        });
    }

    public static function save(string $table_name, Collection $data, $mst_ver = null)
    {
        DispatchMstCache::dispatchSync($table_name, $mst_ver, $data);
    }

}
