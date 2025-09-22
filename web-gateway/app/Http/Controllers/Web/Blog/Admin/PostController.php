<?php

namespace App\Http\Controllers\Web\Blog\Admin;

use App\Exceptions\ModelNotSavedException;
use App\Http\Controllers\Controller;
use App\Jobs\PushDC;
use App\Models\Blog\BlogHelper;
use App\Models\Blog\Post;
use App\Models\EncResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class PostController extends Controller
{

    public function __construct()
    {
        // $this->middleware('authResource:post')->except('index', 'create', 'store');
    }

    public function index()
    {
        // $posts = Post::where('user_id', auth()->user()->id)->get();
        $posts = auth()->user()->posts;
        return view('blog.backroom.posts.index', compact('posts'));
    }

    public function create()
    {
        // $posts = Post::where('user_id', auth()->user()->id)->get();
        $title = "創建文章";
        $posts = auth()->user()->posts;
        $jsonData4Js = BlogHelper::GenerateJsonData4Js('backroom-post-create');
        return view('blog.backroom.posts.create', compact('title', 'posts', 'jsonData4Js'));
    }

    public function store()
    {
        $user = user();
        $params = get_params(request()->all(), null, [
            'title:string',
            'raw_html:string',
        ]);
        $params['user_id'] = $user->getKey();

        if ($user->isAdmin) {
            $post = new Post;
            $post->title = $params['title'];
            $post->body = $params['raw_html'];
            $post->user_id = $params['user_id'];

            try {
                $post->saveOrExplode();
            } catch (ModelNotSavedException $e) {
                return error_popup($e->getMessage());
            }

            PushDC::dispatchSync("[Blog New Post]\n[{$post->title}]({$post->url()})");

            return EncResponse::jsonResponseData(200, 'success.', [
                'id' => $post->getKey(),
                'reason' => '',
                'data' => [
                    'url' => $post->url(),
                ],
            ]);
        }

        return EncResponse::jsonResponseData(200, 'success.', [
            'id' => -1,
            'reason' => '內部錯誤',
            'data' => null,
        ]);
    }

    public function edit(Request $request, string $id)
    {
        $title = "編輯文章";
        $user = user();
        $post = Post::findOrFail($id);

        if (($user->getKey() != $post->user_id)) {
            throw new NotFoundHttpException;
        }

        $title = $post->title;
        if (isset($post->unit_id)) {
            throw new NotFoundHttpException;
        }
        $jsonData4Js = BlogHelper::GenerateJsonData4Js('backroom-post-create', $post);
        return view('blog.backroom.posts.create', compact('title', 'jsonData4Js'));
    }

    public function update(Request $request, string $id)
    {
        $user = user();
        $post = Post::findOrFail($id);
        $params = get_params(request()->all(), null, [
            'title:string',
            'raw_html:string',
        ]);
        $params['user_id'] = $user->getKey();

        if ($user->isAdmin) {
            $post->title = $params['title'];
            $post->body = $params['raw_html'];

            try {
                $post->saveOrExplode();
            } catch (ModelNotSavedException $e) {
                return error_popup($e->getMessage());
            }

            PushDC::dispatchSync("[Blog Post Update]\n[{$post->title}]({$post->url()})");

            return EncResponse::jsonResponseData(200, 'success.', [
                'id' => $post->getKey(),
                'reason' => '',
                'data' => [
                    'url' => $post->url(),
                ],
            ]);
        }

        return EncResponse::jsonResponseData(200, 'success.', [
            'id' => -1,
            'reason' => '內部錯誤',
            'data' => null,
        ]);
    } 
}
