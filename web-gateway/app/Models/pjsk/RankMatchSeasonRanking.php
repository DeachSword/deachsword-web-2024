<?php

namespace App\Models\pjsk;

use App\Models\Model;

class RankMatchSeasonRanking extends Model
{
    const CREATED_AT = 'createdAt';
    const UPDATED_AT = 'updatedAt';
    protected $connection = 'pjsk';

    protected $casts = [
        'userCard' => 'array',
        'userProfile' => 'array',
        'userProfileHonors' => 'array',
        'userCheerfulCarnival' => 'array',
        'userRankMatchSeason' => 'array',
        'userHonorMissions' => 'array',
    ];
}