<?php

namespace App\Models\ensemble;

use App\Models\Model;

class SongRanking extends Model
{
    protected $connection = 'ensemble';

    protected $casts = [];

    
    /**
     * Get Steam User Name.
     */
    public function steam_user_name()
    {
        return $this->hasOne(SteamUserName::class, 'steam_id', 'user_id');
    }
    
    /**
     * Get artist.
     */
    public function artist()
    {
        return $this->hasOne(ArtistList::class, 'id', 'song_id');
    }

    /**
     * Get Dispaly Name.
     */
    public function getDisplayNameAttribute()
    {
        return $this->steam_user_name? $this->steam_user_name->name : "NONAME";
    }

    /**
     * Get Dispaly Name.
     */
    public function getDisplaySongNameAttribute()
    {
        $diffs = collect([
            "[EASY]", "[NORMAL]", "[HARD]", "[MASTER]" 
        ]);
        return ($this->artist? $this->artist->song_name : "NONAME").' '.$diffs->get($this->song_diff);
    }

    public function ranking_update_logs()
    {
        return $this->hasMany(SongRankingUpdateLog::class);
    }
}
