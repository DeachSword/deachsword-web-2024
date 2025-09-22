<?php

namespace App\Models\pjsk;

use App\Models\Model;

class MstVersionCompare extends Model
{
    protected $casts = [
        'data' => 'array',
    ];
    protected $connection = 'pjsk';

}
