<?php

namespace App\Http\Controllers\Web\Blog;

use App\Exceptions\ModelNotSavedException;
use App\Http\Controllers\Controller;
use App\Jobs\PushDC;
use App\Libraries\CommentBundle;
use App\Models\Blog\BlogComment;
use Illuminate\Http\Request;

class BlogCommentController extends Controller
{

    public function __construct()
    {
        parent::__construct();
    }

    public function store(Request $request, $postId)
    {
        $user = user();

        $params = get_params(request()->all(), 'comment', [
            'commentable_id:int',
            'commentable_type',
            'message',
            'parent_id:int',
        ]);
        $params['accountId'] = optional($user)->getKey();
        // $params['commentable_type'] = "blog-post";

        $comment = new BlogComment($params);
        $comment->setCommentable();

        if ($comment->commentable === null || $comment->commentable_type != 'blog-post') {
            abort(422, 'invalid commentable specified:' . $comment->commentable_type);
        }

        try {
            $comment->saveOrExplode();
        } catch (ModelNotSavedException $e) {
            return error_popup($e->getMessage());
        }

        PushDC::dispatchSync("[Blog New Comment]\n{$postId}");

        return CommentBundle::forComment($comment)->toArray();
    }
}
