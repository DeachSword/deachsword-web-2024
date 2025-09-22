<?php

namespace App\Http\Controllers\Local;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller as BaseController;
use Nelexa\GPlay\GPlayApps;

class LocalController extends BaseController
{
    public function google_version(Request $request)
    {
        $name = $request->input('name');

        return cache_remember_mutexed("google_version:{$name}", 60 * 60, ['name' => $name, 'ver' => "1"], function () use (&$name) {
            $gplay = new GPlayApps($defaultLocale = 'fr_CA', $defaultCountry = 'ca');
            $appInfo = $gplay->getAppInfo($name);
            return json_encode(['name' => $name, 'ver' => $appInfo->getAppVersion()]);
        });
    }
}
