<?php

namespace App\Models\pjsk;

use App\Models\Model;

class ContestWave extends Model
{
    protected $connection = 'pjsk';

    public $timestamps = false;

    protected $casts = [
    ];
    
    protected $with = [];

    public function stage()
    {
        return $this->belongsTo(ContestStage::class, "contest_stage_id");
    }

    /**
     * 獲取階段中所有內容
     */
    public function enemys()
    {
        return $this->hasMany('App\Models\pjsk\ContestEnemy');
    }

    public function jsonSerialize(): array
    {
        $data = parent::jsonSerialize();  // 取得模型的基本序列化資料
        $ret = [
            'sswid' => $this->id,
            'ssid' => $this->contest_stage_id,
            'name' => $this->wave_name,
            'desc' => $this->wave_desc,
            'max_kills' => $this->max_kills,
            'ssenemys' => isset($data['enemys']) ? $this->enemys : null,
        ];

        return $ret;
    }
}
