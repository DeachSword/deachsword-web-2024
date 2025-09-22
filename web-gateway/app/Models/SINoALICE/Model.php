<?php

namespace App\Models\SINoALICE;

use App\Models\Model as BaseModel;
use Illuminate\Support\Facades\Storage;
abstract class Model extends BaseModel
{
    
    public static function getData($region, $apiPath, $coolingtime=3600, bool $getResponse = true, bool $puchDC = false, $timeout = 60){
        if($region == 'en') return false;
        $api_coolingtime_unitname = "setting/{$region}_api_coolingtime.json";
        $cooling = [];
        if (Storage::exists($api_coolingtime_unitname)) {
            $cooling = json_decode(Storage::get($api_coolingtime_unitname), true);
        }
        if($coolingtime > 0 && isset($cooling[$apiPath])){
            $targetTime = $cooling[$apiPath];
            if(time() <= $targetTime){
                return false;
            }
        }
        $header = [];
        if(!$getResponse){
            $header = array(
                "Content-Type: application/json",
                "Connection-Timeout: 1",
            );
        }
        $context = stream_context_create(array(
            "http" => array(
                "method" => "GET",
                "header" => implode("\r\n", $header),
                'timeout' => $getResponse ? $timeout : 1
            )
        ));
        $regionApiPath = 'soa';
        if($region != 'tw'){
            $regionApiPath = "soa_{$region}";
        }
        $req_api_path = "http://python:5000/serverbot/line/nds/{$regionApiPath}/{$apiPath}";
        $data_json = @file_get_contents($req_api_path, false, $context);
        $cooling[$apiPath] = time() + $coolingtime;
        Storage::put($api_coolingtime_unitname, json_encode($cooling));
        if($puchDC){
            global $account;
            $account->pushDC("API Requset", "SOA {$region} DB", [
                [
                    "title" => "request to `{$regionApiPath}/{$apiPath}`",
                    "type" => "rich",
                    "timestamp" => date("c", strtotime("now")),
                    "color" => hexdec("ff66ab"),
                ]
            ]);
        }
        if($getResponse){
            return $data_json;
        }
        return true;

    }
}
