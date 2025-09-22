<?php

namespace App\Http\Controllers\Web\Blog;

use App\Http\Controllers\Controller;
use App\Libraries\CommentBundle;
use App\Models\Blog\BlogHelper;
use App\Models\Blog\Post;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Illuminate\Pagination\LengthAwarePaginator;

class BlogController extends Controller
{

    public function __construct()
    {
        parent::__construct();
    }

    public function home(Request $request)
    {
        $pop_posts = Post::orderBy('view_count', 'desc')->take(5)->get();
        $new_posts = Post::orderBy('created_at', 'desc')->take(5)->get();
        return view('blog.home.index')->with([
            'title' => "首頁",
            'pop_posts' => $pop_posts,
            'new_posts' => $new_posts,
            'uplogs' => collect([
                '2020/12/22' => 'Update Blog System',
                '2023/01/08' => '修復內部錯誤',
                '2024/02/01' => '重建blog系統',
            ])->sortKeysDesc()
        ]);
    }

    public function list(Request $request)
    {
        $PAGE_SIZE = 5;
        $_stats = Post::orderBy('created_at', 'desc');
        $maxResults = $_stats->count();
        $maxPages = ceil($maxResults / $PAGE_SIZE);
        $page = clamp(get_int(request('page')), 1, $maxPages);
        $stats = $_stats->limit($PAGE_SIZE)
            ->offset($PAGE_SIZE * ($page - 1))
            ->get();
        $posts = new LengthAwarePaginator(
            $stats,
            $maxPages * $PAGE_SIZE,
            $PAGE_SIZE,
            $page,
            [
                'path' =>  url()->current(),
                'query' => $request->query(),
                ]
        );
        return view('blog.home.list')->with([
            'title' => "文章列表",
            'posts' => $posts,
        ]);
    }

    public function postById(Request $request, $postId)
    {
        $post = Post::findOrFail($postId);
        $title = "查無文章";
        if ($post) {
            $title = $post->title;
            if (isset($post->unit_id)) {
                throw new NotFoundHttpException;
            }
        }
        $postKey = 'blog-post:' . $post->getKey();
        if (!Session::has($postKey)) {
            $post->timestamps = false;
            $post->increment('view_count');
            Session::put($postKey, true);
            $post->timestamps = true;
        }
        $commentBundle = CommentBundle::forEmbed($post);
        $jsonData4Js = BlogHelper::GenerateJsonData4Js('common');
        return view('blog.post.viewer')->with([
            'title' => $title,
            'subTitle' => "文章",
            'post' => $post,
            'commentBundle' => $commentBundle,
            'jsonData4Js' => $jsonData4Js,
        ]);
    }
}
