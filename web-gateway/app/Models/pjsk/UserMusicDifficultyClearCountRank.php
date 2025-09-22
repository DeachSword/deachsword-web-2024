<?php

namespace App\Models\pjsk;

use App\Models\Model;

class UserMusicDifficultyClearCountRank extends Model
{
    protected $connection = 'pjsk';

    public function getPlayerNameAttribute()
    {
        if(!empty($this->name)){
            return $this->name;
        }
        return "不明";
    }
}
