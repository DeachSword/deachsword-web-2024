<?php
namespace App\Models\pjsk;

use App\Libraries\Commentable;
use App\Models\Model;
use App\Traits\CommentableDefaults;
use App\Traits\Validatable;
use Carbon\Carbon;

class ProfileComments extends Model implements Commentable
{
    use Validatable, CommentableDefaults;

    protected $table = 'deachsword.dearsakura_comments';
    protected $primaryKey = 'id';

    // FIXME: decide on good number.
    // some people seem to put song lyrics in comment which inflated the size.
    const MESSAGE_LIMIT = 200;

    protected $dates = ['deletedTime', 'editedTime'];

    const CREATED_AT = 'createdTime';
    const UPDATED_AT = 'editedTime';
    const DELETED_AT = 'deletedTime';

    protected $casts = [
        'disqus_user_data' => 'array',
        'pinned' => 'boolean',
    ];

    //public $allowEmptyCommentable = false;

    public function scopeWithoutTrashed($query)
    {
        return $query->whereNull('deletedTime');
    }

    public function setCommentable()
    {
        if ($this->parent_id === null || $this->parent === null) {
            if ($this->commentable_type !== null) {
                return;
            }
            // Reset the id if type is null otherwise Laravel will try to
            // "eager load" the commentable (whatever tha means in this context).
            // Note that setting type to random string doesn't work because
            // Laravel will happily try to create the random string class.
            //
            // Reference: https://github.com/laravel/framework/blob/53b02b3c1d926c095cccca06883a35a5c6729773/src/Illuminate/Database/Eloquent/Concerns/HasRelationships.php#L279-L281
            $this->commentable_id = null;
        } else {
            $this->commentable_id = $this->parent->commentable_id;
            $this->commentable_type = $this->parent->commentable_type;
        }

        $this->unsetRelation('commentable');
    }

    public function setCommentableTypeAttribute($value)
    {
        if ($value !== "prsk-profile") {
            $value = null;
        }

        $this->attributes['commentable_type'] = $value;
    }

    public function commentable()
    {
        return $this->morphTo(__FUNCTION__, 'commentable_type', "commentable_id", "id"); // userId
    }

    public function editor()
    {
        return null;
        return $this->belongsTo(User::class, 'edited_by_id');
    }

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class, 'accountId');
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
                    $this->votes_count_cache = 0;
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

        return $ret;
    }

    public function validationErrorsTranslationPrefix(): string
    {
        return 'prsk.profile-comment';
    }

    public function commentBundle()
    {
        $result = [];
        return $result;
    }

    public function commentableTitle()
    {
        return $this->title;
    }

    public function url()
    {
        return null;
    }
}
