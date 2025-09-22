<?php

namespace App\Models\D4DJ;

use App\Models\Model;

class EventRanking extends Model
{
    protected $connection = 'd4dj';

    protected $casts = [
        'user_profile' => 'array',
    ];
}