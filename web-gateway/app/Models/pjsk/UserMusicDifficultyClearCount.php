<?php

namespace App\Models\pjsk;

use App\Models\Model;
use Illuminate\Support\Facades\DB;

class UserMusicDifficultyClearCount extends Model
{
    const CREATED_AT = 'createdAt';
    const UPDATED_AT = 'updatedAt';
    protected $connection = 'pjsk';

    public function getPlayerNameAttribute()
    {
        $profile = ProjectSekai::getPlayerInfo($this->userId, false);
        if ($profile) {
            if (isset($profile['user']['userGamedata']['name'])) {
                return $profile['user']['userGamedata']['name'];
            } else if (isset($profile['user']['name'])) {
                return $profile['user']['name'];
            } else {
                return '(NONAME)';
            }
        }
        return "不明";
    }

    /**
     * 取得特定用戶的排名資訊
     *
     * @param int $userId
     * @return \Illuminate\Support\Collection|null
     */
    public static function getUserRankById($userId)
    {
        $results = DB::table(DB::raw('(
            WITH user_totals AS (
                SELECT userId, SUM(allPerfect) AS totalPerfect
                FROM pjsk.user_music_difficulty_clear_counts
                GROUP BY userId
            ),
            ranked AS (
                SELECT
                    userId,
                    totalPerfect,
                    RANK() OVER (ORDER BY totalPerfect DESC) AS `rank`
                FROM user_totals
            )
            SELECT * FROM ranked WHERE userId = ?
        ) AS subquery'))->addBinding([$userId])->first();
        return $results;
    }
}
