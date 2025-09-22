<?php

namespace App\Models\D4DJ;

use App\Models\Model;

class RaidEventRanking extends Model
{
    protected $connection = 'd4dj';
    const CREATED_AT = 'createdTime';
    const UPDATED_AT = 'updateTime';
}