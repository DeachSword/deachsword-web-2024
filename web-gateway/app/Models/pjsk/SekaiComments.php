<?php
namespace App\Models\pjsk;

use App\Libraries\Commentable;
use App\Models\Model;
use App\Traits\CommentableDefaults;
use App\Traits\Validatable;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommentType
{
    const EVENT = "prsk-event";
    const PROFILE = "prsk-profile";
    const AREA_TALK = "prsk-area-talk";
}

class SekaiCommonComments extends BelongsTo
{
    public function __construct($query, $parent)
    {
        parent::__construct($query, $parent, 'id', 'id', 'commentable');
    }

    public function getResults()
    {
        return new SekaiComments;
    }

    public function exists()
    {
        return false;
    }
}

class SekaiComments extends Model implements Commentable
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

    public $allowEmptyCommentable = false;

    public function setCommentableIdAttribute($value)
    {
        // 如果值為空，直接設置為 null
        if (empty($value)) {
            $this->attributes['commentable_id'] = null;
            return;
        }

        // 如果已經是數字，直接使用
        if (is_numeric($value)) {
            $this->attributes['commentable_id'] = (int) $value;
            return;
        }

        // 如果是字串，轉換為數字
        if (is_string($value)) {
            $numericId = $this->convertStringToNumericId($value);
            $this->attributes['commentable_id'] = $numericId;
            return;
        }

        // 如果無法轉換，設為 null 或拋出異常
        $this->attributes['commentable_id'] = null;
    }

    private function convertStringToNumericId(string $value): int
    {
        return is_numeric($value) ? (int) $value : crc32($this->commentable_type . ":" . $value);
    }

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
        $validTypes = [
            CommentType::EVENT,
            CommentType::PROFILE,
            CommentType::AREA_TALK,
        ];

        if (!in_array($value, $validTypes)) {
            $value = null;
        }

        $this->attributes['commentable_type'] = $value;

        // 對於 AREA_TALK 類型，自動允許空的 commentable
        if ($value === CommentType::AREA_TALK) {
            $this->allowEmptyCommentable = true;
        }
    }

    public function commentable()
    {
        if ($this->commentable_type == CommentType::EVENT) {
            return $this->morphTo(__FUNCTION__, 'commentable_type', "commentable_id", "eventId");
        } elseif ($this->commentable_type == CommentType::PROFILE) {
            return $this->morphTo(__FUNCTION__, 'commentable_type', "commentable_id", "userId");
        }
        return new SekaiCommonComments($this->newQuery(), $this);

    }

    public function comments()
    {
        return $this->hasMany(static::class, 'commentable_id', 'commentable_id')
            ->where('commentable_type', $this->commentable_type);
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

        if (!$this->allowEmptyCommentable && !$this->isDirty('deletedTime')) {
            if ($this->commentable_type === null || $this->commentable_id === null) {
                $this->validationErrors()->add('commentable', 'required');
            } elseif ($this->commentable_type === CommentType::AREA_TALK) {
                // AREA_TALK 類型不需要檢查 exists()，因為它沒有實際的模型
                // 只要有 type 和 id 就算有效
            } else {
                // 只對其他類型檢查關聯是否存在
                if (!$this->commentable()->exists()) {
                    $this->validationErrors()->add('commentable', 'required');
                }
            }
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
                    //$this->votes_count_cache = 0;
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
            'replies_count' => $this->replies->count(),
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

    public function commentableId()
    {
        return $this->commentable_id;
    }

    public function url()
    {
        if ($this->commentable_type == "prsk-event") {
            return route('db.pjsk.event.ranking', ['eventId' => $this->commentable_id]);
        } elseif ($this->commentable_type == "prsk-profile") {
            return route('db.pjsk.player.info', ['playerId' => $this->commentable_id]);
        }

        return "UrlNotDefine(Type={$this->commentable_type}, Sub={$this->commentable_id})";
    }

    public static function GetCommentTable($tableName, $table_id)
    {
        $cmt = new static();
        $cmt->commentable_type = $tableName;
        $cmt->title = $tableName;
        $cmt->commentable_id = $table_id;
        return $cmt;
    }
}
