<?php

namespace App\Models\pjsk;

use App\Models\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ContestEnemyDeath extends Model
{
    use SoftDeletes;

    protected $connection = 'pjsk';

    protected $casts = [
    ];

    public function enemy()
    {
        return $this->belongsTo(ContestEnemy::class, "contest_enemy_id");
    }

    public function jsonSerialize(): array
    {
        $ret = [
            'sseid' => $this->contest_enemy_id,
        ];

        return $ret;
    }
}
