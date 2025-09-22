<?php

declare (strict_types = 1);

namespace App\Libraries\Sekai;

use App\Models\pjsk\PackFormatters\SekaiPackHelper;
use App\Models\pjsk\PjskMstCache;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class MstStoreV2
{
    private const PREFIX = 'sekai-mst-store-v2:';
    private const CACHE_VERSION = '1';

    const TABLE_DATA_SELECT_KEYS = [
        "gachas" => ['id', 'name', 'assetbundleName', 'startAt', 'endAt', 'gachaBehaviors'],
    ];

    private static $checkedTables = [];

    public static function batchDelete(string $table_name, $mst_ver = null): void
    {
        $query = [
            'name' => $table_name,
            'version' => $mst_ver,
        ];
        PjskMstCache::where($query)->delete();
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
            if (app('env') !== 'local' && ($master_ver === null || $master_ver != $onlineVer)) {
                $fetch_data();
                Cache::put(static::masterKey($table_name), $onlineVer);
            } else {
                $ids = PjskMstCache::where([
                    'name' => $table_name,
                    'version' => $mst_ver,
                    'cache_version' => SekaiPackHelper::VERSION,
                ])->pluck('id')->toArray();
                if (!$ids) {
                    $fetch_data();
                }
            }
        } else {
            $ids = PjskMstCache::where([
                'name' => $table_name,
                'version' => $mst_ver,
                'cache_version' => SekaiPackHelper::VERSION,
            ])->pluck('id')->toArray();
            if (!$ids) {
                $fetch_data();
            }
        }
    }

    /**
     * Fetch the data for a given table name and version.
     *
     * The data is fetched from the cache if it exists, otherwise it is fetched from the Sekai API.
     *
     * @param string $table_name The name of the table.
     * @param int|null $mst_ver The version of the table.
     * @param bool $skip_map Whether to skip the map step.
     *
     * @return Collection|null The fetched data, or null if no data is found.
     */
    public static function fetch(string $table_name, $mst_ver = null, $skip_map = false, $dataQuery = null, $fieldSelect = null): ?Collection
    {
        $cacheKey = $table_name . ':' . ($mst_ver ?? 'null');
        if (!isset(self::$checkedTables[$cacheKey])) {
            self::pre_fetch($table_name, $mst_ver);
            self::$checkedTables[$cacheKey] = true;
        }

        $buildJsonObjectSelect = function (array $keys, $jsonColumn = 'data', $alias = 'data') {
            $fields = [];
            foreach ($keys as $key) {
                $fields[] = "'{$key}', JSON_EXTRACT({$jsonColumn}, '$.{$key}')";
            }
            $fieldsStr = implode(",\n    ", $fields);
            return "JSON_OBJECT(\n    {$fieldsStr}\n) AS {$alias}";
        };

        test_run_time("[SekaiMstStoreV2] fetch : {$table_name}", function () use ($table_name, $mst_ver, &$datas, $dataQuery, $fieldSelect, $buildJsonObjectSelect) {
            $datas = PjskMstCache::master($table_name, $mst_ver);
            if ($dataQuery !== null) {
                $datas = $datas->where($dataQuery);
            }
            if ($fieldSelect !== null) {
                $datas = $datas->selectRaw($buildJsonObjectSelect($fieldSelect));
            }
            $datas = $datas->get();
        });
        if ($datas->isNotEmpty()) {
            return $datas->pluck('data');
        } else {
            Log::channel("stderr")->info("[SekaiMstStore] fetch : no data for {$table_name}:{$mst_ver}...");
        }
        return collect();
    }

    public static function get(string $table_name, $id, $mst_ver = null): ?Collection
    {
        $cacheKey = $table_name . ':' . ($mst_ver ?? 'null');
        if (!isset(self::$checkedTables[$cacheKey])) {
            self::pre_fetch($table_name, $mst_ver);
            self::$checkedTables[$cacheKey] = true;
        }

        return test_run_time("[SekaiMstStore] get : {$table_name}", function () use ($table_name, $mst_ver, $id) {
            $r = PjskMstCache::firstWhere([
                'name' => $table_name,
                'version' => $mst_ver,
                'data->id' => $id,
            ]);
            if ($r === null) {
                return null;
            }
            return collect($r->data);
        });
    }

    public static function save(string $table_name, Collection $data, $mst_ver = null)
    {
        Log::channel("stderr")->debug("[SekaiMstStoreV2] save : clear data for {$table_name}...");
        self::batchDelete($table_name, $mst_ver);

        $base_attributes = [
            'name' => $table_name,
            'version' => $mst_ver,
            'cache_version' => SekaiPackHelper::VERSION,
        ];
        foreach ($data as $key => $value) {
            $record = $base_attributes;
            $record['data'] = json_encode($value);
            if (isset($value["id"])) {
                // $record['data_id'] = $value["id"];
            }
            $record['key_id'] = $key;
            $records_to_insert[] = $record;
        }
        if (!empty($records_to_insert)) {
            Log::channel("stderr")->debug("[SekaiMstStoreV2] save: Inserting " . count($records_to_insert) . " records for {$table_name}...");
            foreach (array_chunk($records_to_insert, 250) as $chunk) {
                PjskMstCache::insert($chunk);
            }
            Log::channel("stderr")->debug("[SekaiMstStoreV2] save: Insert completed for {$table_name}.");
        }
    }

    /**
     * 清除已檢查表的快取（可在需要時手動調用）
     */
    public static function clearCheckedTablesCache(): void
    {
        self::$checkedTables = [];
    }
}
