<?php

declare (strict_types = 1);

namespace App\Libraries\Sekai;

use Illuminate\Redis\Connections\PhpRedisConnection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Storage;

class MstStore
{
    private const PREFIX = 'sekai-mst-store:';

    public static function batchDelete(string $table_name, $mst_ver = null, ?array $ids = null): void
    {
        $ids??=static::with($table_name, null, $mst_ver);

        if (empty($ids)) {
            return;
        }

        $redis = self::redis();
        $redis->del($ids);

        Log::channel("stderr")->debug("[SekaiMstStore] ids : " . json_encode($ids));
        $redis->srem(self::listKey($table_name, $mst_ver), ...array_values($ids));
    }

    private static function redis(): PhpRedisConnection
    {
        return Redis::connection("cache");
    }

    public static function masterKey(string $table_name): string
    {
        return static::PREFIX . $table_name . ":master-info";
    }

    public static function onlineVersionKey(): string
    {
        return static::PREFIX . "online-version";
    }

    private static function listKey(string $table_name, $mst_ver = null): string
    {
        $unit_key = static::PREFIX . $table_name;
        if ($mst_ver !== null) {
            $unit_key .= ":{$mst_ver}";
        }
        return $unit_key;
    }

    private static function dataKey(string $table_name, $mst_ver = null, $with_id = null, $with_key = null): string
    {
        $unit_key = self::listKey($table_name, $mst_ver);
        if ($with_id !== null) {
            $unit_key .= ":with_id:{$with_id}";
        } else if ($with_key !== null) {
            $unit_key .= ":with_key:{$with_key}";
        }
        return $unit_key;
    }

    public static function with(?string $table_name, ?string $with_type, $mst_ver = null): array
    {
        $unit_key_prefix = self::listKey($table_name, $mst_ver);
        if ($with_type !== null) {
            $unit_key_prefix .= ":with_{$with_type}:";
        }
        $prefix_len = strlen($unit_key_prefix);
        if ($table_name !== null) {
            $ids = self::redis()->smembers(self::listKey($table_name, $mst_ver));
            $r = [];
            foreach ($ids as $_ => $id) {
                if (!str_starts_with($id, $unit_key_prefix)) {
                    continue;
                }
                $r[substr($id, $prefix_len)] = $id;
            }
            return $r;
        }
        return [];
    }

    public static function pre_fetch(string $table_name, $mst_ver = null, $skip_map = false, $force_update = false)
    {
        $fetch_data = function () use ($table_name, $mst_ver, $skip_map) {
            $data = app('sekai-mst')->fetch($table_name, $mst_ver, $skip_map);

            if ($data !== null) {
                self::save($table_name, $data, $mst_ver);
            }
        };
        if($force_update){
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
            $ids = self::with($table_name, "key", $mst_ver);
            if (!$ids) {
                $fetch_data();
            }
        }
    }

    public static function fetch(string $table_name, $mst_ver = null, $skip_map = false): ?Collection
    {
        self::pre_fetch($table_name, $mst_ver);

        $ids = self::with($table_name, "key", $mst_ver);
        if ($ids) {
            $datas = test_run_time("[SekaiMstStore] fetch : {$table_name}", fn() => array_combine(
                array_keys($ids),
                array_map(
                    fn($s) => $s === null ? null : unserialize($s),
                    self::redis()->mget($ids),
                ),
            ));
            return collect($datas);
        }else{
            Log::channel("stderr")->error("[SekaiMstStore] fetch : no data for {$table_name}:{$mst_ver}...");
        }
        return collect();
    }

    public static function get(string $table_name, $id, $mst_ver = null): ?Collection
    {
        self::pre_fetch($table_name, $mst_ver);

        $d_key = self::dataKey($table_name, $mst_ver, $id);
        
        return test_run_time("[SekaiMstStore] get : {$table_name}", fn() => collect(array_map(
            fn($s) => $s === null ? null : unserialize($s),
            self::redis()->mget([$d_key]),
        )[0]) ?? null);
    }

    public static function save(string $table_name, Collection $data, $mst_ver = null)
    {
        Log::channel("stderr")->debug("[SekaiMstStore] save : clear data for {$table_name}...");
        self::batchDelete($table_name, $mst_ver);

        $l_key = self::listKey($table_name, $mst_ver);
        Log::channel("stderr")->debug("[SekaiMstStore] save : " . $l_key);
        foreach ($data as $key => $value) {
            $_val = mb_strcut(json_encode($value), 0, 20);
            $s_data = serialize($value);
            $data_sets = [];
            if (isset($value["id"])) {
                $_id = $value["id"];
                $d_key = self::dataKey($table_name, $mst_ver, $_id);
                $data_sets[$d_key] = $s_data;
            }
            $d_key = self::dataKey($table_name, $mst_ver, null, $key);
            $data_sets[$d_key] = $s_data;
            self::redis()->mset($data_sets);
            foreach ($data_sets as $s_key => $_) {
                self::redis()->sadd($l_key, $s_key);
            }
        }
    }

}
