<?php

namespace App\Models\pjsk;

use App\Models\Model;

class PlayerData extends Model
{
    const CREATED_AT = 'createdAt';
    const UPDATED_AT = 'updatedAt';
    protected $connection = 'pjsk';

    protected $casts = [
        'user' => 'array',
        'userProfile' => 'array',
        'userDeck' => 'array',
        'userCards' => 'array',
        'userCharacters' => 'array',
        'userChallengeLiveSoloResult' => 'array',
        'userChallengeLiveSoloStages' => 'array',
        'userMusicDifficultyClearCount' => 'array',
        'userProfileHonors' => 'array',
        'userHonors' => 'array',
        'userBondsHonors' => 'array',
        'userStoryFavorites' => 'array',
        'userMultiLiveTopScoreCount' => 'array',
        'totalPower' => 'array',
        'userHonorMissions' => 'array',
    ];

}
