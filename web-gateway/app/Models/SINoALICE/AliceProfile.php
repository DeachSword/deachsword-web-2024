<?php

namespace App\Models\SINoALICE;

use App\Models\Model;

class AliceProfile extends Model
{
    protected $connection = 'sinoalice';

    protected $casts = [
        'userTitleDataList' => 'array',
    ];

}