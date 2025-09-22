<?php

namespace App\Http\Controllers;

use App\Models\DearSakura\Comment;
use App\Models\DearSakura\Post;
use Auth;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller as BaseController;
use MessagePack\MessagePack;

class DearSakuraController extends BaseController
{/**
 * Display a listing of the resource.
 *
 * @return \Illuminate\Http\Response
 */
    public function index()
    {
        return self::getResponData(404);
    }

    public function getEncPayload($name, $data = null)
    {
        $packed = MessagePack::pack(
            [
                "service" => $name,
                "data" => $data,
                "time" => time(),
            ]
        );
        $AES_KEY = getenv("DEARSAKURA_KEY");
        $method = "AES-128-CBC";
        $IV_LENGTH = openssl_cipher_iv_length($method);
        $IV = random_bytes(16);
        $output = openssl_encrypt($packed, $method, $AES_KEY, OPENSSL_RAW_DATA, $IV);
        $output = ($IV . $output);
        return base64_encode($output);
    }

    public function decodeEncPayload($data)
    {
        try {
            $data = base64_decode($data);
            $AES_KEY = getenv("DEARSAKURA_KEY");
            $method = "AES-128-CBC";
            $IV_LENGTH = openssl_cipher_iv_length($method);
            $IV = substr($data, 0, $IV_LENGTH);
            $ENC_DATA = substr($data, $IV_LENGTH);
            $output = openssl_decrypt($ENC_DATA, $method, $AES_KEY, OPENSSL_RAW_DATA, $IV);
            $output = MessagePack::unpack($output);
        } catch (\Throwable$th) {
            return [];
        }
        return $output;
    }

    public function checkPayload($data, $service_name)
    {
        if (is_array($data) && isset($data["service"]) && isset($data["data"]) && isset($data["time"])) {
            if ($service_name == $data["service"]) {
                return true;
            }

        }
        return false;
    }

    public function init()
    {
        $post_count = Post::all()->count();
        $comment_count = Comment::all()->where("commentable_type", "messageset")->where("deletedTime", null)->count();

        $data = [
            "post_count" => $post_count,
            "comment_count" => $comment_count,
            "is_login" => false,
        ];

        return self::getResponData(200, 'success', $data);
        return response("test");
        return self::getResponData(404, '404 Not Found', $data);
    }

    public function home(Request $request)
    {
        $post = Post::orderBy('id', 'desc')->where('is_search_name_only', 0);
        if ($request->isMethod('post')) {
            $nextKey = $request->input('nextKey');
            if ($nextKey) {
                $nextKeyData = self::decodeEncPayload($nextKey);
                if (!self::checkPayload($nextKeyData, 'home')) {
                    return self::getResponData(400, 'Invalid request', $nextKeyData);
                }

                $nextKey = $nextKeyData['data'];
                $posts = $post->where('id', '<=', $nextKey)->where('id', '!=', '1')->limit(10)->get();
            } else {
                $posts = $post->limit(10)->get();
            }
        } else {
            $posts = $post->limit(10)->get();
        }
        $next_key = null;
        if (count($posts) > 0) {
            $_last = $posts[count($posts) - 1];
            $prev = $post->where('id', '<', $_last->id)->latest('id')->first();
            if ($prev) {
                $next_key = self::getEncPayload('home', $prev->id);
            }

        }

        $data = [
            'posts' => $posts,
            'next_key' => $next_key,
        ];

        return self::getResponData(200, 'success', $data);
    }

    public function find(Request $request, $name)
    {
        $post = Post::orderBy('id', 'desc')->where(function ($query) use ($name) {
            $query->where('to', 'like', "%$name%")->orWhereRaw("tags REGEXP CONCAT('(^| )', '{$name}' ,'( |$)')");
        });
        if ($request->isMethod('post')) {
            $nextKey = $request->input('nextKey');
            if ($nextKey) {
                $nextKeyData = self::decodeEncPayload($nextKey);
                if (!self::checkPayload($nextKeyData, 'find')) {
                    return self::getResponData(400, 'Invalid request', $nextKeyData);
                }

                $nextKey = $nextKeyData['data'];
                $posts = $post->where('id', '<=', $nextKey)->limit(10)->get();
            } else {
                $posts = $post->limit(10)->get();
            }
        } else {
            $posts = $post->limit(10)->get();
        }
        $next_key = null;
        $debug_data = null;
        if (count($posts) > 0) {
            $_last = $posts[count($posts) - 1];
            $prev = $post->where('id', '<', $_last->id)->latest('id')->first();
            $debug_data = $prev;
            if ($prev) {
                $next_key = self::getEncPayload('find', $prev->id);
            }

        }

        $data = [
            'posts' => $posts,
            'next_key' => $next_key,
        ];

        return self::getResponData(200, 'success', $data);
    }

    public function findByMsgId(Request $request, $id)
    {
        $post = Post::orderBy('id', 'desc')->where('is_search_name_only', '0')->where('id', $id);
        if ($request->isMethod('post')) {
            $nextKey = $request->input('nextKey');
            if ($nextKey) {
                $nextKeyData = self::decodeEncPayload($nextKey);
                if (!self::checkPayload($nextKeyData, 'find')) {
                    return self::getResponData(400, 'Invalid request', $nextKeyData);
                }

                $nextKey = $nextKeyData['data'];
                $posts = $post->where('id', '<=', $nextKey)->limit(10)->get();
            } else {
                $posts = $post->limit(10)->get();
            }
        } else {
            $posts = $post->limit(10)->get();
        }
        $next_key = null;
        $debug_data = null;
        if (count($posts) > 0) {
            $_last = $posts[count($posts) - 1];
            $prev = $post->where('id', '<', $_last->id)->latest('id')->first();
            $debug_data = $prev;
            if ($prev) {
                $next_key = self::getEncPayload('find', $prev->id);
            }

        }

        if (isset($posts[0]) && $posts[0]['id'] == 1) {
            $posts[0]['id'] = -1;
            $posts[0]['accountId'] = -1;
            $posts[0]['to'] = "WHERE ARE YOU?";
            $posts[0]['_from'] = "A DIED PEOPLE";
            $posts[0]['message'] = "I MISS YOU";
            $posts[0]['createdTime'] = "1999-05-20T00:00:00.000000Z";
        }

        $data = [
            'posts' => $posts,
            'next_key' => $next_key,
        ];

        return self::getResponData(200, 'success', $data);
    }

    public function login(Request $request)
    {
        if (Auth::check()) {
            return redirect('intent://login#Intent;scheme=dearsakura;package=com.deachsword.dearsakura;end');
            return self::getResponData(200, 'success', ['user' => Auth::user()->account->profile->displayName]);
        }
        return redirect(base_url() . '/serverbot/sso?continue=' . base_url() . '/serverbot/gw/dearsakura/login');
    }

    private function getResponData($code = 404, $message = '', $result = null)
    {
        http_response_code($code);
        return response()->json([
            "code" => $code,
            "message" => $message,
            "result" => $result,
        ], $code);
    }

}
