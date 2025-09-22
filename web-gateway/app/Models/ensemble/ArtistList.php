<?php

namespace App\Models\ensemble;

use App\Models\Model;

class ArtistList extends Model
{
    protected $connection = 'ensemble';

    protected $casts = [
    ];

    public function rankings()
    {
        return $this->hasMany(SongRanking::class, 'song_id', 'id');
    }
}
