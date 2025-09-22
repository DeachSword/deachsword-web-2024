<?php

namespace App\Models;

use Illuminate\Support\Collection;

class StruckPacker
{
    public static function build_struct($array, $is_key = false)
    {
        if ($array instanceof Collection) {
            $array = $array->toArray();
        }
        return implode("\x01", array_map(function ($item) use ($is_key) {
            if ($is_key) {
                return $item;
            }

            if (is_string($item)) {
                return 's' . str_replace("\x01", "\\\x01", $item);
            } elseif (is_integer($item)) {
                return 'i' . $item;
            } elseif (is_bool($item)) {
                return 'b' . ($item ? 'T' : 'F');
            } elseif (is_array($item)) {
                if (count($item) == 0 || (array_is_list($item) && !is_array($item[0]))) {
                    foreach ($item as &$item2) {
                        $item2 = str_replace(",", "\,", self::build_struct([$item2]));
                    }
                    return 'l' . implode(',', $item);
                }
                $lc = 0;
                if (array_is_list($item)) {
                    $lc = count($item);
                }
                $ldata = self::build_structs($item, true);
                $item2 = collect([$lc])->merge($ldata)->map(function ($item2) {
                    return str_replace(",", "\,", $item2);
                })->all();
                return 'ls' . implode(',', $item2);
            } elseif ($item == null) {
                return 'vNil';
            } else {
                return 'v' . $item;
            }
        }, $array));
    }

    public static function build_structs($datas, $patch_slice = false)
    {
        $res = [];
        $cdata = collect($datas);
        if ($cdata->has(0)) {
            $struct_keys = $cdata->map(function ($item) {
                if ($item instanceof Collection) {
                    return $item->keys();
                }
                return array_keys($item);
            })->flatten()->unique()->shuffle();

            $cdata->each(function ($item, $key) use ($struct_keys, &$res) {
                $body = [];
                foreach ($struct_keys as $struct_key) {
                    $body[] = isset($item[$struct_key]) ? $item[$struct_key] : null;
                }
                $res[] = self::build_struct($body);
            });
        } else {
            $struct_keys = $cdata->keys()->unique()->shuffle();
            $res = self::build_struct($struct_keys->map(function ($item) use ($cdata) {
                return $cdata[$item];
            }));
        }
        $sk = self::build_struct($struct_keys, true);
        if ($patch_slice) {
            return collect([$sk])->merge($res)->map(function ($item) {
                return str_replace("\x01", "\\\x01", $item);
            });
        }
        return [
            "sk" => $sk,
            "sv" => $res,
        ];
    }
}
