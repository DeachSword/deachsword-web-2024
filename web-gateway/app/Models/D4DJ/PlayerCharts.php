<?php

namespace App\Models\D4DJ;

use App\Models\Model;
use Illuminate\Support\Facades\DB;

class PlayerCharts extends Model
{
    protected $connection = 'd4dj';
    const CREATED_AT = 'createdDete';
    const UPDATED_AT = 'updatedDete';
    
    public static function getLeaderboard(int $page = 1, int $pageSize = 50, int $region = 1)
    {
        $results = DB::connection('d4dj')->select('CALL d4dj.sp_get_chart_leaderboard(?, ?, ?)', [$page, $pageSize, $region]);
    
        return $results; // 這是陣列物件，裡面是每筆紀錄
    }
    
    public static function getLeaderboardTotalCount(int $region = 1)
    {
        $results = DB::connection('d4dj')->table('chart_leaderboard_cache')->where("region", $region)->count();
    
        return $results;
    }
    
    public static function getLeaderboardByUserId($userId, int $region = 1)
    {
        $results = DB::connection('d4dj')->selectOne("
            SELECT * FROM (
            SELECT *, 
                    RANK() OVER (ORDER BY chartCount DESC) AS 'rank'
            FROM chart_leaderboard_cache
            WHERE region = ?
            ) AS ranked
            WHERE userId = ?
    ", [$region, $userId]);
    
        return $results ?? null;
    }
}