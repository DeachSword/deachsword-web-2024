<?php

namespace App\Libraries\Session;

use Illuminate\Session\CacheBasedSessionHandler as SessionHandlerBase;

class CacheBasedSessionHandler extends SessionHandlerBase
{
    public function setMinutes($minutes)
    {
        $this->minutes = $minutes;
    }
}
