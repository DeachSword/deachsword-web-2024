<?php

namespace App\Models\DearSakura;

use App\Models\Model;
use App\Libraries\MorphMap;
use App\Models\Blog\Post;
use App\Models\LegyAccount;
use App\Models\pjsk\EventRanking;
use App\Models\pjsk\PjskUser;
use Carbon\Carbon;

class Comment extends Model
{
    
    protected $table = 'deachsword.dearsakura_comments';
    protected $primaryKey = 'id';

    // FIXME: decide on good number.
    // some people seem to put song lyrics in comment which inflated the size.
    const MESSAGE_LIMIT = 200;

    protected $dates = ['deletedTime', 'editedTime'];

    const CREATED_AT = 'createdTime';
    const UPDATED_AT = 'editedTime';
    const DELETED_AT = 'deletedTime';

    const COMMENTABLES = [
        MorphMap::MAP[PjskUser::class],
        MorphMap::MAP[EventRanking::class],
    ];

    const SORTS = [
        'new' => [
            ['column' => 'createdTime', 'order' => 'DESC', 'type' => 'time'],
            ['column' => 'id', 'order' => 'DESC'],
        ],
        'old' => [
            ['column' => 'createdTime', 'order' => 'ASC', 'type' => 'time'],
            ['column' => 'id', 'order' => 'ASC'],
        ],
        'top' => [
            // ['column' => 'votes_count_cache', 'columnInput' => 'votes_count', 'order' => 'DESC'],
            ['column' => 'createdTime', 'order' => 'DESC', 'type' => 'time'],
            ['column' => 'id', 'order' => 'DESC'],
        ],
    ];

    const DEFAULT_SORT = 'new';
    protected $casts = [
        'disqus_user_data' => 'array',
        'pinned' => 'boolean',
    ];

    //public $allowEmptyCommentable = false;

    public static function isValidType($type)
    {
        return in_array($type, static::COMMENTABLES, true);
    }

    public function scopeWithoutTrashed($query)
    {
        return $query->whereNull('deletedTime');
    }

    public function commentable()
    {
        return $this->morphTo();
    }

    public function editor()
    {
        return null;
        return $this->belongsTo(LegyAccount::class, 'edited_by_id');
    }

    public function user()
    {
        return $this->belongsTo(LegyAccount::class, 'accountId');
    }

    public function parent()
    {
        return $this->belongsTo(static::class, 'parent_id');
    }

    public function replies()
    {
        return $this->hasMany(static::class, 'parent_id');
    }

    public function setMessageAttribute($value)
    {
        return $this->attributes['message'] = unzalgo($value);
    }

    public function votes()
    {
        return [];
        //return $this->hasMany(CommentVote::class);
    }

    public function setCommentableTypeAttribute($value)
    {
        if (!static::isValidType($value)) {
            $value = null;
        }
        $this->attributes['commentable_type'] = $value;
    }

    public function isValid()
    {
        $this->validationErrors()->reset();

        $messageLength = mb_strlen(trim($this->message));

        if ($this->isDirty('pinned') && $this->pinned && $this->parent_id !== null) {
            $this->validationErrors()->add('pinned', '.top_only');
        }

        if ($messageLength === 0) {
            $this->validationErrors()->add('message', 'required');
        }

        if ($messageLength > static::MESSAGE_LIMIT) {
            $this->validationErrors()->add('message', 'too_long', ['limit' => static::MESSAGE_LIMIT]);
        }

        if ($this->isDirty('parent_id') && $this->parent_id !== null) {
            if ($this->parent === null) {
                $this->validationErrors()->add('parent_id', 'invalid');
            } elseif ($this->parent->trashed()) {
                $this->validationErrors()->add('parent_id', '.deleted_parent');
            }
        }

        if (
            !$this->allowEmptyCommentable && (
                $this->commentable_type === null ||
                $this->commentable_id === null ||
                !$this->commentable()->exists()
            ) && !$this->isDirty('deletedTime')
        ) {
            $this->validationErrors()->add('commentable', 'required');
        }

        return $this->validationErrors()->isEmpty();
    }

    public function url()
    {
        return 'test.url';
        //return route('comments.show', ['comment' => $this->getKey()]);
    }

    public function validationErrorsTranslationPrefix()
    {
        return 'comment';
    }

    public function save(array $options = [])
    {
        if ($this->parent_id !== null && $this->parent !== null) {
            $this->commentable_id = $this->parent->commentable_id;
            $this->commentable_type = $this->parent->commentable_type;
        }

        if (!$this->isValid()) {
            return false;
        }

        return $this->getConnection()->transaction(function () use ($options) {
            if (!$this->exists && $this->parent_id !== null && $this->parent !== null) {
                // skips validation and everything
                //$this->parent->increment('replies_count_cache');
            }

            if ($this->isDirty('deletedTime')) {
                if (isset($this->deletedTime)) {
                    // $this->votes_count_cache = 0;
                } else {
                    // $this->votes_count_cache = $this->votes()->count();
                }
            }

            return parent::save($options);
        });
    }

    public function legacyName()
    {
        return null;
        return presence($this->disqus_user_data['name'] ?? null);
    }

    public function trashed()
    {
        return $this->deletedTime !== null;
    }

    public function softDelete($deletedBy)
    {
        return $this->update([
            //'deleted_by_id' => $deletedBy->getKey(),
            'deletedTime' => Carbon::now(),
        ]);
    }

    public function restore()
    {
        return $this->update(['deletedTime' => null]);
    }

    protected function newReportableExtraParams(): array
    {
        return [
            'reason' => 'Spam',
            'user_id' => $this->user_id,
        ];
    }

    public function jsonSerialize(): array
    {
        if (in_array($this->commentable_type, ["prsk-event", "prsk-profile"])) {
            $ret = [
                'id' => $this->id,
                'cid' => $this->commentable_id,
                'uid' => $this->user->prskUser->userId,
                'pid' => $this->parent_id,
                'ms' => $this->message,
                'ct' => $this->createdTime,
                'et' => $this->editedTime,
                'dt' => $this->deletedTime,
                'un' => $this->user->prskUser->display_name,
                'pinned' => $this->pinned,
            ];
        }else{
            $ret = [
                'id' => $this->id,
                'parent_id' => $this->parent_id,
                'user_id' => $this->user->accountId,
                'commentable_type' => $this->commentable_type,
                'commentable_id' => $this->commentable_id,
                'message' => $this->message,
                'created_date' => $this->createdTime,
                'edited_date' => $this->editedTime,
                'pinned' => $this->pinned,
                'replies_count' => $this->replies->count(),
            ];
        }

        return $ret;
    }
}