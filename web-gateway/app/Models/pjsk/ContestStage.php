<?php

namespace App\Models\pjsk;

use App\Models\Model;

class ContestStage extends Model
{
    protected $connection = 'pjsk';

    public $timestamps = false;

    protected $casts = [
        'start_time' => 'datetime',
        'end_time' => 'datetime',
    ];

    protected $with = [];

    public function contest()
    {
        return $this->belongsTo(Contest::class);
    }

    /**
     * 獲取所有投票階段
     */
    public function waves()
    {
        return $this->hasMany('App\Models\pjsk\ContestWave');
    }

    public function getIsAvailableAttribute(){
        return now() >= $this->start_time && ($this->end_time == null || now() < $this->end_time);
    }

    public function getImageUrlAttribute(){
        if(empty($this->cover)){
            return null;
        }
        return base_url() . $this->cover;
    }

    public function getUrlAttribute(){
        return route('db.pjsk.contests.show', ['ssid' => $this->id]);
    }
}
