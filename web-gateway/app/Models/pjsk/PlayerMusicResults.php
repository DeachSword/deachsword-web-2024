<?php

namespace App\Models\pjsk;

use App\Models\Model;

class PlayerMusicResults extends Model
{
    protected $table = 'player_music_results';
    protected $casts = [
    ];
    const CREATED_AT = 'createdAt';
    const UPDATED_AT = 'updatedAt';
    protected $connection = 'pjsk';

    protected $visible = ['id', 'musicId', 'diff', 'playType', 'playResult', 'highScore'];
    protected $appends = ['diff'];

    public function getPlayerNameAttribute()
    {
        $profile = ProjectSekai::getPlayerInfo($this->userId, false);
        if ($profile) {
            if (isset($profile['user']['userGamedata']['name'])) {
                return $profile['user']['userGamedata']['name'];
            } else if (isset($profile['user']['name'])) {
                return  $profile['user']['name'];
            }else {
                return '(NONAME)';
            }
        }
        return "不明";
    }

    public function jsonSerialize(): array
    {
        $ret = [
            'id' => $this->id,
            'musicId' => $this->musicId,
            'diffType' => SekaiHelper::GetMusicDiffType($this->musicDifficulty),
            'diffLevel' => SekaiHelper::getMusicPlayLevel($this->musicId, $this->musicDifficulty),
            'rank' => SekaiHelper::GetMusicPlayResultType($this->playResult),
            'score' => $this->highScore,
            'lastUpdated' => $this->updatedAt,
            'pp' => number_format($this->pp, 3),
        ];

        return $ret;
    }

    public function user()
    {
        return $this->belongsTo('App\Models\pjsk\PjskUser', 'userId', 'userId');
    }

    public function userPp()
    {
        return $this->belongsTo('App\Models\pjsk\PlayerPps', 'userId', 'userId');
    }

    public function getPpAttribute()
    {
        $musicDiff = SekaiHelper::getMusicPlayLvAndNoteCount($this->musicId);
        $musicDifficulty = $this->musicDifficulty;
        $PP = 0;
        $diff_pp = [
            'master' => 1,
            'expert' => 0.8,
            'hard' => 0.5,
            'easy' => 0.2,
        ];
        $res_pp = [
            'ap' => 1,
            'fc' => 0.7,
            'nc' => 0.3,
        ];
        if (isset($musicDiff[$musicDifficulty])) {
            $musicDiffInfo = $musicDiff[$musicDifficulty];
            $playLevel = $musicDiffInfo['playLevel'] / 42;
            $noteCount = $musicDiffInfo['noteCount'];
            $clearFlg = $this->fullPerfectFlg ? 'ap' : ($this->fullComboFlg ? 'fc' : 'nc');
            $DP = (isset($diff_pp[$musicDifficulty]) ? $diff_pp[$musicDifficulty] : 0.1) * $playLevel;
            $NP = (isset($res_pp[$clearFlg]) ? $res_pp[$clearFlg] : 0.1);
            if ($noteCount > 3939) {
                $NP *= 2;
            } else if ($noteCount >= 3339) {
                $NP *= 1.6;
            } else if ($noteCount >= 2339) {
                $NP *= 1.3;
            } else if ($noteCount >= 1339) {
                $NP *= 1.2;
            } else if ($noteCount >= 939) {
                $NP *= 1.1;
            } else {
                $NP *= 0.8;
            }
            $PP = $DP * $NP;
            if ($PP <= 0) {
                $PP = 0.001;
            }
        }
        return $PP;
    }
}
