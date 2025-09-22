<?php

namespace App\Libraries;

use App\Models\Blog\BlogComment;
use App\Models\Blog\Post;
use App\Models\Comment;
use App\Models\DearSakura\Comment as DearSakuraComment;
use App\Models\LegyAccount;
use App\Models\Model;
use App\Models\pjsk\EventRanking;
use App\Models\pjsk\PjskUser;
use App\Models\pjsk\ProfileComments;
use App\Models\pjsk\SekaiComments;
use App\Models\pjsk\SekaiCommonComments;
use App\Models\User;

class CommentBundle
{
    public $depth;
    public $includeDeleted;
    public $includePinned;
    public $params;

    private $commentable;
    private $comment;
    private $user;

    public static function forComment(Model $comment, bool $includeNested = false)
    {
        $options = ['comment' => $comment];

        if ($includeNested) {
            $options['params'] = ['parent_id' => $comment->getKey()];
        }

        return new static($comment->commentable, $options);
    }

    public static function forEmbed($commentable)
    {
        return new static($commentable, ['params' => ['parent_id' => 0]]);
    }

    public function __construct($commentable, array $options = [])
    {
        $this->commentable = $commentable;

        $this->user = $options['user'] ?? auth()->user();

        $this->params = new CommentBundleParams($options['params'] ?? [], $this->user);

        $this->comment = $options['comment'] ?? null;
        $this->depth = $options['depth'] ?? 2;
        $this->includeDeleted = isset($commentable);
        $this->includePinned = isset($commentable);
    }

    public function toArray()
    {
        $hasMore = false;
        $includedComments = collect();
        $pinnedComments = collect();

        // Either use the provided comment as a base, or look for matching comments.
        if (isset($this->comment)) {
            $comments = collect([$this->comment]);
            if ($this->comment->parent !== null) {
                $includedComments->push($this->comment->parent);
            }
        } else {
            $comments = $this->getComments($this->commentsQuery(), false);
            if ($comments->count() > $this->params->limit) {
                $hasMore = true;
                $comments->pop();
            }
        }

        $commentIds = $comments->pluck('id');

        $commentable_model = new DearSakuraComment;
        // Get parents when listing comments index
        if ($this->commentable === null) {
            $parents = $this->getComments($commentable_model::whereIn('id', $comments->pluck('parent_id')));
            $includedComments = $includedComments->concat($parents);
        } else {
            if ($this->commentable instanceof Post) {
                $commentable_model = new BlogComment;
            } else if ($this->commentable instanceof PjskUser || $this->commentable instanceof EventRanking || $this->commentable instanceof SekaiComments) {
                $commentable_model = new SekaiComments;
            }
        }

        // Get nested comments
        if ($this->params->parentId !== null) {
            $nestedParentIds = $commentIds;

            for ($i = 0; $i < $this->depth; $i++) {
                $nestedComments = $this->getComments($commentable_model::whereIn('parent_id', $nestedParentIds));
                $nestedParentIds = $nestedComments->pluck('id');
                $includedComments = $includedComments->concat($nestedComments);
            }

            $parents = $commentable_model::whereIn('id', $comments->pluck('parent_id'))->get();
            $includedComments = $includedComments->concat($parents);
        }

        $includedComments = $includedComments->unique('id', true)->reject(function ($comment) use ($commentIds) {
            return $commentIds->contains($comment->getKey());
        });

        if ($this->includePinned) {
            $pinnedComments = $this->getComments($this->commentsQuery()->where('pinned', true), true, true);
        }

        $allComments = $comments->concat($includedComments)->concat($pinnedComments);

        $result = [
            'comments' => json_collection($comments, 'Comment'),
            'has_more' => $hasMore,
            'has_more_id' => $this->params->parentId,
            'included_comments' => json_collection($includedComments, 'Comment'),
            'pinned_comments' => json_collection($pinnedComments, 'Comment'),
            //'user_votes' => $this->getUserVotes($allComments),
            //'user_follow' => $this->getUserFollow(),
            'users' => json_collection($this->getUsers($comments->concat($allComments)), 'UserCompact'),
            'sort' => $this->params->sort,
            'cursor' => $this->params->cursorHelper->next($comments),
        ];

        if ($this->params->userId !== null) {
            // $result['user'] = json_item(User::find($this->params->userId), 'UserCompact');
            $result['user'] = $this->params->userId;
        }

        if ($this->params->parentId === 0 || $this->params->parentId === null) {
            $result['top_level_count'] = $this->commentsQuery()->whereNull('parent_id')->count();
            $result['total'] = $this->commentsQuery()->count();
        }

        // $commentables = $comments->pluck('commentable')->concat([null]);
        $result['commentable_meta'] = [
            'id' => $this->commentable ? $this->commentable->commentableId() : -1,
            'type' => $this->commentable ? $this->commentable->commentableTitle() : null,
            'url' => $this->commentable ? $this->commentable->url() : null,
        ];

        $result['me'] = null;
        if (auth()->check()) {
            $user = user();
            $result['me'] = $user->getKey();

            if ($this->commentable instanceof SekaiComments && $user->prskUser) {
                $result['me'] = $user->prskUser->userId;
            }
        }

        return $result;
    }

/**
 * Constructs a query to retrieve comments associated with the current commentable entity.
 *
 * If a commentable is set, it retrieves comments directly related to it.
 * Otherwise, it constructs a query based on the commentable type and ID,
 * defaulting to -1 if they are not available.
 *
 * Additionally, filters the comments by user ID if specified in the parameters.
 *
 * @return \Illuminate\Database\Eloquent\Builder The query builder for fetching the comments.
 */

    public function commentsQuery()
    {
        if (isset($this->commentable)) {
            $query = $this->commentable->comments();
        } else {
            $query = ProfileComments::where([
                'commentable_type' => $this->commentable ? $this->commentable->commentableTitle() : null,
                'commentable_id' => $this->commentable ? $this->commentable->commentableId() : -1,
            ]);
        }

        if ($this->params->userId !== null) {
            $query->where('user_id', $this->params->userId);
        }

        return $query;
        return ProfileComments::where([
            'commentable_type' => $this->commentable ? $this->commentable->commentableTitle() : null,
            'commentable_id' => $this->commentable ? $this->commentable->commentableId() : -1,
        ]);
    }

    // This is named explictly for the paginator because there's another count
    // in ::toArray() which always includes deleted comments.
    public function countForPaginator()
    {
        $query = $this->commentsQuery();

        if (!$this->includeDeleted) {
            $query->withoutTrashed();
        }

        return min($query->count(), config('dsgw.pagination.max_count'));
    }

    private function getComments($query, $isChildren = true, $pinnedOnly = false)
    {
        $sort = $pinnedOnly ? DearSakuraComment::SORTS['new'] : $this->params->cursorHelper->getSort();
        $queryLimit = $this->params->limit;

        if (!$isChildren) {
            if ($this->params->filterByParentId()) {
                $query->where(['parent_id' => $this->params->parentIdForWhere()]);
            }

            $queryLimit++;
            $cursor = $this->params->cursor;

            if ($cursor === null) {
                $query->offset(max_offset($this->params->page, $this->params->limit));
            }
        }

        $query->with('commentable')->cursorSort($sort, $cursor ?? null);

        if (!$this->includeDeleted) {
            $query->whereNull('deletedTime');
        }

        if (!$pinnedOnly) {
            $query->limit($queryLimit);
        }

        return $query->get();
    }

    private function getUsers($comments)
    {
        $userIds = $comments->pluck('accountId');
        $user_datas = [];
        foreach (LegyAccount::whereIn('id', $userIds)->get() as $user) {
            if (isset($this->commentable) && ($this->commentable instanceof PjskUser || $this->commentable instanceof EventRanking || $this->commentable instanceof SekaiComments)) {
                $user_datas[] = [
                    'id' => $user->prskUser->userId,
                    'display_name' => $user->prskUser->display_name,
                    'picture' => $user->prskUser->picture,
                    'url' => route('db.pjsk.player.info', ['playerId' => $user->prskUser->userId]),
                ];
            } else {

                $user_datas[] = [
                    'id' => $user->id,
                    'display_name' => $user->getName(),
                    'picture' => $user->getAvatar(),
                ];
            }
        }
        return $user_datas;
        return LegyAccount::whereIn('id', $userIds)->get();
    }
}
