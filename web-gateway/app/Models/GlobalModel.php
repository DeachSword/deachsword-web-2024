<?php

namespace App\Models;

use Illuminate\Support\Facades\Storage;

class GlobalModel
{
    private $GLOBAL_SETTING_FILE_NAME = "global/settings.json";

    public function __construct()
    {

    }

    public function GetGlobalSettingVal($v_name)
    {
        if (Storage::disk("local")->exists($this->GLOBAL_SETTING_FILE_NAME)) {
            $data = json_decode(Storage::disk("local")->get($this->GLOBAL_SETTING_FILE_NAME), true);
            if (isset($data[$v_name])) {
                return $data[$v_name];
            }
        }
        return null;
    }

    public function SaveGlobalSettingVal($v_name, $v)
    {
        $data = [];
        if (Storage::disk("local")->exists($this->GLOBAL_SETTING_FILE_NAME)) {
            $data = json_decode(Storage::disk("local")->get($this->GLOBAL_SETTING_FILE_NAME), true);
        }
        $data[$v_name] = $v;
        Storage::disk("local")->put($this->GLOBAL_SETTING_FILE_NAME, json_encode($data));
    }
}
