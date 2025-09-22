<?php

namespace App\Models\ensemble;

use App\Models\Model;

class SongRankingUpdateLog extends Model
{
    protected $connection = 'ensemble';

    protected $casts = [];
    
    public function songRanking()
    {
        return $this->belongsTo(SongRanking::class, 'song_ranking_id');
    }
}
