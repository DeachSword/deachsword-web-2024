<?php

namespace App\Http\Controllers;

use App\Models\EncResponse;
use Auth;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;

class Controller extends BaseController
{
    use DispatchesJobs, ValidatesRequests;

    private $DEBUG_DISCORD_CHANNEL_ID = "";
    private $ENC_KEY = "chenLoveBaoAndME";
    public $RESP;

    public function __construct()
    {
        $this->RESP = new EncResponse($this->ENC_KEY);
    }

    protected function login($user, $remember = false)
    {
        // cleanup_cookies();

        $session = session();
        $session->flush();
        $session->regenerateToken();
        Auth::login($user, $remember);
        $session->migrate(true, $user->getKey());
    }

    protected function logout()
    {
        logout();
    }
}

enum QueryRespStatus:int {
case Success = 0;
case PlayerNotFound = 1;
case PlayerIdNotFound = 2;

case DiscordUserIdMissing = 10;
case DiscordGuildIdMissing = 11;
case DiscordChannelIdMissing = 12;

case Failed = 20;
case ILLEGAL_ARGUMENT = 21;
case DUPLICATED = 22;
case WEBHOOKS_URL_REQUIRED = 23;
}
