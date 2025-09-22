<?php

namespace App\Models\pjsk;

use App\Libraries\Commentable;
use App\Models\DearSakura\Comment;
use App\Models\Model;
use App\Traits\CommentableDefaults;

class PjskUser extends Model implements Commentable
{
    use CommentableDefaults;

    const CREATED_AT = 'createdAt';
    const UPDATED_AT = 'updatedAt';
    protected $connection = 'pjsk';

    protected $casts = [
        'privacyMusicResults' => 'bool',
    ];
    public $timestamps = false;

    /**
     * Get all of the post's comments.
     */
    public function musicResults()
    {
        return $this->hasMany('App\Models\pjsk\PlayerMusicResults', 'userId', 'userId');
    }

    /**
     * Get all of the post's comments.
     */
    public function eventRankings()
    {
        return $this->hasMany('App\Models\pjsk\EventRanking', 'userId', 'userId');
    }

    /**
     * 獲取玩家名稱
     */
    public function getDisplayNameAttribute()
    {
        $profile = ProjectSekai::getPlayerInfo($this->userId, false);
        if ($profile) {
            if (isset($profile['user']['userGamedata']['name'])) {
                return $profile['user']['userGamedata']['name'];
            } elseif (isset($profile['user']['name'])) {
                return $profile['user']['name'];
            } else {
                return '(NONAME)';
            }
        }
        return "不明";
    }

    /**
     * 獲取玩家頭貼
     */
    public function getPictureAttribute()
    {
        $src = base_url() . "/web/img/nologinuser.jpg";
        $profile = ProjectSekai::getPlayerInfo($this->userId, false);
        if ($profile) {
            if (isset($profile['userDecks'][0]['leader'])) {
                $lead_id = $profile['userDecks'][0]['leader'];
                foreach ($profile['userCards'] as $userCard) {
                    if ($userCard['cardId'] == $lead_id) {
                        return SekaiHelper::issueCardIconByCardId($lead_id, $userCard);
                    }
                }
            } else if (isset($profile['userDeck']['leader'])) {
                $lead_id = $profile['userDeck']['leader'];
                foreach ($profile['userCards'] as $userCard) {
                    if ($userCard['cardId'] == $lead_id) {
                        return SekaiHelper::issueCardIconByCardId($lead_id, $userCard);
                    }
                }
            }
        }
        return '<img class="lazy" data-src="' . $src . '" style="width: 132px;height: auto; max-width: 100%;background-color: unset;">';
    }

    public function commentableTitle()
    {
        return "prsk-profile";
    }

    public function commentableId()
    {
        return $this->userId;
    }

    public function url()
    {
        return route('db.pjsk.player.info', ['playerId' => $this->userId]);
    }
    
    public function comments()
    {
        return $this->morphMany(Comment::class, 'commentable', 'commentable_type', 'commentable_id', 'userId');
    }
}
