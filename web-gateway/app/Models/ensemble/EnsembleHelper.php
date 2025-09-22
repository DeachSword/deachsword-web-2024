<?php

namespace App\Models\ensemble;

use App\Models\Model;
use Illuminate\Support\Facades\DB;
use App\Models\EncV4;

class EnsembleHelper extends Model
{
    public static function GenerateJsonData4Js($data_name, $params = null)
    {
        $data = [];
        $build_struct = fn($array, $is_key = false) => implode("\x01", array_map(function ($item) use ($is_key) {
            if ($is_key) {
                return $item;
            }

            if (is_string($item)) {
                return 's' . str_replace("\x01", "\\x01", $item);
            } elseif (is_integer($item)) {
                return 'i' . $item;
            } elseif (is_bool($item)) {
                return 'b' . ($item ? 'T' : 'F');
            } elseif (is_array($item)) {
                return 'l' . implode(',', $item);
            } elseif ($item == null) {
                return 'vNil';
            } else {
                return 'v' . $item;
            }
        }, $array));
        switch ($data_name) {
            case 'song-detail':
                $song_data = [];
                $song_data_struct = ['song_name', 'artist_name', 'song_hiragana_name', 'sakushi', 'sakukyoku', 'syuukyoku', 'open_condition', 'open_dlc'];
                shuffle($song_data_struct);

                foreach ($song_data_struct as $struct_key) {
                    switch ($struct_key) {
                        default:
                            $song_data[] = isset($params[$struct_key]) ? $params[$struct_key] : null;
                            break;
                    }
                }
                $song_data = $build_struct($song_data);

                $encData = [
                    "song_data" => [
                        "sk" => $build_struct($song_data_struct, true),
                        "sv" => $song_data,
                    ],
                ];
                $encV4 = new EncV4();
                $data = [
                    'ev4' => $encV4->enc($encData),
                ];
                break;

            default:
                # code...
                break;
        }
        if ($data) {
            if (isset($data['i18n'])) {
            }
            $data['i18n'] = [];
            $data['common'] = [
                'account_id' => auth()->check() ? auth()->user()->accountId : -1,
            ];
        }
        return json_encode($data);
    }
}