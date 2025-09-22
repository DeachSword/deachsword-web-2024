<?php

namespace App\Models\pjsk;

use App\Models\Model;

class ActionSetStory extends Model
{

    const CREATED_AT = 'createdAt';
    const UPDATED_AT = 'updatedAt';
    protected $connection = 'pjsk';

    protected $casts = [
        'data' => 'array',
    ];
}
