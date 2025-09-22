<?php

namespace App\Models\pjsk;

use App\Models\Model;

class ContestEnemy extends Model
{
    protected $connection = 'pjsk';

    public $timestamps = false;

    protected $casts = [
    ];

    public function wave()
    {
        return $this->belongsTo(ContestWave::class, 'contest_wave_id', 'id');
    }

    /**
     * 獲取所有投票階段
     */
    public function deaths()
    {
        return $this->hasMany(ContestEnemyDeath::class);
    }

    public function jsonSerialize(): array
    {
        $data = parent::jsonSerialize();
        $ret = [
            'sseid' => $this->id,
            'sswid' => $this->contest_wave_id,
            'name' => $this->name,
            'pic' => $this->pic,
            'desc' => $this->desc,
            'refs' => $this->refs,
            //'ssedeaths' => isset($data['deaths']) ? $this->deaths : null,
        ];
        if (isset($data['deaths'])) {
            $ret["sse_killed_total"] = $this->deaths->count();
        }

        return $ret;
    }
}
