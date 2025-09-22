<?php

namespace App\Models\pjsk;

use App\Models\Model;
use App\Traits\CommentableDefaults;
use App\Libraries\Commentable;
use App\Models\DearSakura\Comment;

class EventRanking extends Model implements Commentable
{
    const CREATED_AT = 'createdAt';
    const UPDATED_AT = 'updatedAt';
    protected $connection = 'pjsk';

    protected $casts = [
        'userCard' => 'array',
        'userProfile' => 'array',
        'userProfileHonors' => 'array',
        'userCheerfulCarnival' => 'array',
        'userHonorMissions' => 'array',
    ];

    public function commentableTitle()
    {
        return "prsk-event";
    }

    public function commentableId()
    {
        return $this->eventId;
    }

    public function url()
    {
        return route('db.pjsk.event.ranking', ['eventId' => $this->eventId]);
    }
    
    public function comments()
    {
        return $this->morphMany(Comment::class, 'commentable', 'commentable_type', 'commentable_id', 'eventId');
    }
}