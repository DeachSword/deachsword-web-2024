<?php

namespace App\Models\pjsk;

use App\Models\Model;

class PlayerPps extends Model
{
    protected $table = 'player_pps';
    const CREATED_AT = 'createdAt';
    const UPDATED_AT = 'updatedAt';
    protected $connection = 'pjsk';

}