<?php

namespace App\Models\SINoALICE;

use App\Models\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletes;

class GvgRanking extends Model
{
    use SoftDeletes;

    protected $connection = 'sinoalice';
    protected $table = 'gvg_rankings';
    const CREATED_AT = 'createdTime';
    const UPDATED_AT = 'updatedTime';

    public function mainBattleLog()
    {
        return GvgUltimateBattle::where('server', $this->server)
            ->where('gvgEventId', $this->gvgEventId)
            ->where(function (Builder $query) {
                return $query->where('guildDataIdA', $this->guildDataId)
                             ->orWhere('guildDataIdB', $this->guildDataId);
            })
            ->first();
    }
}