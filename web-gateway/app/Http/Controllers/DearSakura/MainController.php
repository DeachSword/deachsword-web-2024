<?php

namespace App\Http\Controllers\DearSakura;

use App\Http\Controllers\Controller;
use App\Jobs\PushDC;
use App\Models\DearSakura\Ban;
use App\Models\DearSakura\Comment;
use App\Models\DearSakura\Favourite;
use App\Models\DearSakura\Post;
use App\Models\DearSakura\Rating;
use App\Models\LegyAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class MainController extends Controller
{
    public function __construct()
    {
        parent::__construct();
    }

    public function CheckSession(Request $request)
    {
        if (auth()->check()) {
            $account = auth()->user();
            return response([
                'code' => 200,
                'message' => 'success',
                'result' => [
                    'token' => null,
                    'profile' => $account->userData,
                    'total_message_count' => 0,
                    'create_message_count' => 0,
                ],
            ], 200);
        }
        return response([
            'code' => 403,
            'message' => 'No results were found for the\nrequested user information.\nPlease check and try again.',
            'result' => null,
        ], 403);
    }

    public function IssueToken(Request $request)
    {
        if (auth()->check()) {
            $account = auth()->user();
            if (Ban::where('accountId', $account->accountId)->exists()) {
                return response([
                    'code' => 403,
                    'message' => 'Blocked User.',
                    'result' => null,
                ], 403);
            } else {
                return response([
                    'code' => 200,
                    'message' => 'success',
                    'result' => $account->issetToken('DearSakura', ['post:create']),
                ], 200);
            }
        }
        return response(null, 401);
    }

    public function InitPost(Request $request)
    {
        if (auth()->check()) {
            $account = auth()->user();
            if (Ban::where('accountId', $account->accountId)->exists()) {
                return response([
                    'code' => 403,
                    'message' => 'Blocked User.',
                    'result' => null,
                ], 403);
            } else {
                $validator = Validator::make($request->all(), [
                    'act' => 'required',
                    'data' => 'required',
                    'token' => 'required',
                ])->validate();
                if ($account->checkTokenIsValid($request->token)) {
                    $validator = Validator::make($request->data, [
                        'to' => 'required|max:20',
                        '_from' => 'required|max:20',
                        'msg' => 'required|max:200',
                        'tag' => 'max:50',
                    ])->validate();
                    $to = strtolower($request->to);
                    $_from = strtolower($request->_from);
                    $q1 = Post::where([
                        'to' => $to,
                        'accountId' => $account->accountId,
                    ]);
                    if ($q1->exists()) {
                        return response([
                            'code' => 400,
                            'message' => '失敗...已經存在對象(如果想要編輯舊訊息請聯絡FB專頁)',
                            'result' => null,
                        ], 200);
                    }
                    $tagText = "";
                    if (isset($request->data['tag']) && is_array($request->data['tag'])) {
                        foreach ($request->data['tag'] as $tag) {
                            $tag = strtolower($tag);
                            if (strstr($tagText, $tag)) {
                                continue;
                            }

                            if (empty($tagText)) {
                                $tagText = $tag;
                            } else {
                                $tagText .= " {$tag}";
                            }
                        }
                    }
                    $BULLDER = new Post;
                    $BULLDER->accountId = $account->accountId;
                    $BULLDER->to = $to;
                    $BULLDER->_from = $_from;
                    $BULLDER->message = $request->data['msg'];
                    $BULLDER->tags = $tagText;
                    $BULLDER->save();
                    $url = "https://dearsakura.deachsword.com/api2/msg/{$BULLDER->id}";
                    PushDC::dispatch("DearSakura | New Message\n\n{$url}");
                    return response([
                        'code' => 200,
                        'message' => 'success',
                        'result' => null,
                    ], 200);
                }
            }
        }
        return response(null, 401);
    }

    public function UnFavouriteMessage(Request $request)
    {
        if (auth()->check()) {
            $account = auth()->user();
            $validator = Validator::make($request->all(), [
                'msgId' => 'required',
            ])->validate();
            $query = [
                'msgId' => $request->msgId,
                'accountId' => $account->accountId,
            ];
            $fav = Favourite::where($query)->first();
            if ($fav) {
                $fav->delete();
            }
            return response([
                'code' => 200,
                'message' => 'success',
                'result' => [
                    'favourite_count' => Favourite::where('msgId', $request->msgId)->count(),
                ],
            ], 200);
        }
        return response(null, 403);
    }

    public function FavouriteMessage(Request $request)
    {
        if (auth()->check()) {
            $account = auth()->user();
            $validator = Validator::make($request->all(), [
                'msgId' => 'required',
            ])->validate();
            $query = [
                'msgId' => $request->msgId,
                'accountId' => $account->accountId,
            ];
            if (!Favourite::where($query)->exists()) {
                $fav = new Favourite;
                $fav->accountId = $account->accountId;
                $fav->msgId = $request->msgId;
                $fav->save();
            }
            return response([
                'code' => 200,
                'message' => 'success',
                'result' => [
                    'favourite_count' => Favourite::where('msgId', $request->msgId)->count(),
                ],
            ], 200);
        }
        return response(null, 403);
    }

    public function RatingMessage(Request $request)
    {
        if (auth()->check()) {
            $account = auth()->user();
            $validator = Validator::make($request->all(), [
                'msgId' => 'required',
                'rating' => 'required',
            ])->validate();
            if (is_numeric($request->rating)) {
                $rating = (int) $request->rating;
                if ($rating > 10 || $rating < 1) {
                    return abort(400);
                }

                // 檢查文章存在
                if (Post::where('id', $request->msgId)->exists()) {

                    // 檢查是否已評分
                    if (!Rating::where([
                        'msgId' => $request->msgId,
                        'accountId' => $account->accountId,
                    ])->exists()) {
                        $new_ra = new Rating;
                        $new_ra->msgId = $request->msgId;
                        $new_ra->accountId = $account->accountId;
                        $new_ra->rating = $rating;
                        $new_ra->save();
                    }

                    // 評分結果
                    $_rating = 10;
                    $_rating_count = 1;
                    foreach (Rating::where('msgId', $request->msgId)->all() as $_d) {
                        $_rating_count++;
                        $_rating += $_d->rating;
                    }
                    return response([
                        'code' => 200,
                        'message' => 'success',
                        'result' => round($_rating / $_rating_count, 2),
                    ], 200);
                }
            }
        }
        return response(null, 403);
    }

    public function GetMessageByName(Request $request, $to)
    {
        $offset = $request->get('offset', 0);
        $msgs = [];
        $users = [];
        $userIds = [];
        $msgIds = [];

        $posts = Post::select('id', 'to', '_from', 'message', 'tags', 'createdTime')
            ->where('to', 'like', "%{$to}%")
            ->orWhere('tags', "REGEXP CONCAT('(^| )', {$to} ,'( |$)')")
            ->offset($offset)
            ->limit(20)
            ->get();

        if ($posts) {
            foreach ($posts as $post) {
                $offset++;
                $res = $post;
                $userIds += $this->GetMessageMetadata($res, $users)[2];
                $msgs[] = $res;
                $msgIds[] = $res->id;
            }
        }

        return response([
            'code' => 200,
            'message' => 'success',
            'result' => [
                'posts' => $msgs,
                'messageIds' => $msgIds,
                'users' => $users,
                'nextOffsetId' => $offset,
            ],
        ], 200);
    }

    public function GetPageInfo(Request $request)
    {
        $msgs = [];
        $_msgids = [];
        $users = [];

        $favorites = Favourite::select('msgId')->groupBy('msgId')->orderByRaw('count(msgId) DESC')->limit(10)->get();
        $ratings = Rating::select('msgId', DB::raw('avg(rating)'))->groupBy('msgId')->orderByRaw('avg(rating) DESC')->limit(10)->get();
        $new_posts = Post::orderByDesc('id')->limit(2)->get();
        $new_comments = Comment::select('commentable_id', DB::raw('MAX(id) as id_max'))
            ->where('commentable_type', 'messageset')
            ->whereNull('deletedTime')
            ->groupBy('commentable_id')
            ->orderByDesc('id_max')
            ->limit(2)
            ->get();

        $_msgids = collect()->merge($favorites, $ratings)->pluck('msgId')->merge($new_posts->pluck('id'))->merge($new_comments->pluck('commentable_id'));
        foreach ($_msgids as $msgId) {
            $_msg = $this->GetMessage($msgId, $users);
            $msgs[] = $_msg[0];
            $users = $_msg[1];
        }

        return response([
            'code' => 200,
            'message' => 'success',
            'result' => [
                'favoriteIds' => $favorites->pluck('msgId'),
                'ratedIds' => $ratings->pluck('msgId'),
                'commentIds' => $new_comments->pluck('commentable_id'),
                'postIds' => $new_posts->pluck('id'),
                'posts' => $msgs,
                'users' => $users,
            ],
        ], 200);
    }

    public function GetMessage($msgId, $users = [])
    {
        $data = Post::select(['id', 'to', '_from', 'message', 'tags', 'createdTime'])->where([
            'id' => $msgId,
            'is_search_name_only' => false,
        ])->first();
        if ($data == null) {
            return [null, $users, []];
        }
        $res = $data;
        $userIds = $this->GetMessageMetadata($res, $users)[2];
        return [$res, $users, $userIds];
    }

    public function GetMessageMetadata(&$data, &$users = [])
    {
        $msgId = isset($data['id']) ? $data['id'] : -1;
        $res = &$data;
        $res['canRating'] = true;
        $res['isRated'] = false;
        $userIds = [];

        $_rating = 10; //base
        $_rating_count = 1;
        $ratings = Rating::where('msgId', $msgId)->get();
        if ($ratings->count() > 0) {
            foreach ($ratings as $_d) {
                $_rating_count++;
                $_rating += $_d->rating;
                if (auth()->check()) {
                    $account = auth()->user();
                    if ($_d->accountId == $account->accountId) {
                        $res['canRating'] = false;
                        $res['isRated'] = true;
                        $res['selfRating'] = $_d->rating;
                    }
                }
            }
        }
        $res['rating'] = round($_rating / $_rating_count, 2);

        $res['has_favourited'] = false;
        $res['favourite_count'] = 0;
        $favourites = Favourite::where('msgId', $msgId)->get();
        if ($favourites->count() > 0) {
            $res['favourite_count'] = $favourites->count();
            foreach ($favourites as $_d) {
                if (auth()->check()) {
                    $account = auth()->user();
                    if ($_d->accountId == $account->accountId) {
                        $res['has_favourited'] = true;
                    }
                }
            }
        }

        $comment_data_list = [];
        $res['comment_count'] = 0;
        $comments = Comment::where([
            'commentable_type' => 'messageset',
            'commentable_id' => $msgId,
        ])->get();
        if ($comments->count() > 0) {
            $res['comment_count'] = $comments->count();
            foreach ($comments as $_d) {
                $cmtData = [
                    'id' => $_d->id,
                    'userId' => $_d->accountId,
                    'message' => $_d->message,
                    'replies_count' => $_d->replies->count(),
                    'parent_id' => $_d->parent_id,
                    'createdTime' => $_d->createdTime,
                    'editedTime' => $_d->editedTime,
                    'deletedTime' => $_d->deletedTime,
                ];
                $comment_data_list[] = $cmtData;
                if (!in_array($_d->accountId, $userIds)) {
                    $userIds[] = $_d->accountId;
                }

            }
        }
        $res['comments'] = $comment_data_list;

        if (count($userIds) > 0) {
            foreach ($userIds as $mid) {
                $userData = LegyAccount::getUserDataWithId($mid);
                if ($userData) {
                    $users[] = $userData;
                }
            }
        }

        return [$res, $users, $userIds];
    }
}
