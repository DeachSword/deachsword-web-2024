<?php

namespace App\Models\pjsk;

use App\Models\Model;

class UserWorldBloomChapterRanking extends Model
{
    const CREATED_AT = 'createdAt';
    const UPDATED_AT = 'updatedAt';
    protected $connection = 'pjsk';

    protected $casts = [
        'userCard' => 'array',
        'userProfile' => 'array',
        'userProfileHonors' => 'array',
        'userCheerfulCarnival' => 'array',
        'userHonorMissions' => 'array',
    ];

    public function url()
    {
        return route('db.pjsk.event.ranking', ['eventId' => $this->eventId]);
    }
}