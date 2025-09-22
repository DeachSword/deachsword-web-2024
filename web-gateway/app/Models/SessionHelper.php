<?php

namespace App\Models;

use App\Jobs\PushDC;
use Google_Client;
use Google_Service_Oauth2;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class SessionHelper
{
    public static function StateAction($state)
    {
        $urls = explode(':', $state, 2);
        switch ($urls[0]) {
            case 'url':
                if (isset($urls[1])) {
                    return redirect($urls[1]);
                } else {
                    return redirect("/");
                }
                break;
            default:
                PushDC::dispatch("未知State url[0]: {$urls[0]}");
                break;
        }
        return $state;
    }

    public static function GetClientIp()
    {
        if (isset($_SERVER["HTTP_CF_CONNECTING_IP"])) {
            return $_SERVER["HTTP_CF_CONNECTING_IP"];
        } else {
            return request()->ip();
        }
    }

    public static function SaveUserDataByIp(string $loginFrom, string $userId, string $displayName, string $pictureUrl)
    {
        $ipAddress = self::GetClientIp();

        return "OK";
    }

    public static function GetLineAccessToken($code)
    {
        $url = "https://api.line.me/oauth2/v2.1/token";
        $response = Http::asForm()->post($url, [
            'grant_type' => "authorization_code",
            'code' => $code,
            'redirect_uri' => getenv("LINE_REDIRECT_URI"),
            'client_id' => getenv("LINE_CLIENT_ID"),
            'client_secret' => getenv("LINE_CLIENT_SECRET"),
        ]);
        return $response->json();
    }

    public static function GetLineProfile($access_token)
    {
        $url = "https://api.line.me/v2/profile";
        $response = Http::withHeaders([
            'Authorization' => "Bearer {$access_token}",
        ])->get($url);
        return $response->json();
    }

    public static function GetGoogleAccessToken($code)
    {
        $client = new Google_Client();
        $client->setAuthConfig(json_decode(Storage::get('client_secret.json'), true));
        $client->setRedirectUri("https://yinmo.deachsword.com/sso/oauth2/google");
        return $client->fetchAccessTokenWithAuthCode($code);
    }

    public static function GetGoogleProfile($access_token)
    {
        $client = new Google_Client();
        $client->setAccessToken($access_token);

        // get profile info
        $google_oauth = new Google_Service_Oauth2($client);
        $google_account_info = $google_oauth->userinfo->get();
        return $google_account_info;
    }
}
