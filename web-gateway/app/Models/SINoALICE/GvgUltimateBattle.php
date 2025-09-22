<?php

namespace App\Models\SINoALICE;

use App\Models\Model;

class GvgUltimateBattle extends Model
{
    protected $connection = 'sinoalice';
    protected $table = 'gvg_ultimate_battle';
    const CREATED_AT = 'createdTime';
    const UPDATED_AT = 'updatedTime';
    
    protected $visible = ['id', 'gvgEventId', 'guildDataIdA', 'guildDataIdB', 'guildNameA', 'guildNameB', 'rankingA', 'rankingB', 'totalGuildPointA', 'totalGuildPointB', 'leagueId'];
}