<?php

namespace App\Http\Controllers\Web\DB\pjsk;

use App\Exceptions\ApiException;
use App\Exceptions\ModelNotSavedException;
use App\Libraries\CommentBundle;
use App\Models\pjsk\ProjectSekai;
use App\Models\pjsk\SekaiComments;
use App\Models\pjsk\SekaiHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PlayerController extends BaseController
{
    public function __construct()
    {
        parent::__construct();

        $this->middleware('auth', ['only' => ['storeCmt', 'verify']]);
    }

    public function info(Request $request, int $playerId)
    {
        $title = "玩家資料";
        $profile = null;
        $honors = null;
        $honorGroups = null;
        $rankings = null;
        $isVerify = false;
        $rankings = [];
        $selfUserId = null;
        $jsonData4Js = null;
        $tempVerify = false;
        if (auth()->check() || $tempVerify) {
            $DS_ACCOUNT = auth()->user();
            if (!$tempVerify) {
                $isVerify = true;
            }

            if ($isVerify || $tempVerify) {

                $profile = ProjectSekai::getPlayerInfo($playerId);
                $honors = ProjectSekai::getTriagedDatasById('honors');
                $honorGroups = ProjectSekai::getTriagedDatasById('honorGroups');

                if ($profile != null) {
                    $rankings = ProjectSekai::getAllEventRankings($playerId);
                    $jsonData4Js = SekaiHelper::GenerateJsonData4Js('player-detail', $playerId);
                    $messageBag = new \Illuminate\Support\MessageBag(
                        [
                            'error' => '玩家譜面進度已開放預覽, 若有任何問題或建議請至<a href="https://www.facebook.com/DeachSword.tw/">此處</a>回報!',
                        ]
                    );
                    $viewErrorBag = new \Illuminate\Support\ViewErrorBag();
                    $viewErrorBag = $viewErrorBag->put('default', $messageBag);
                }
                if (isset($profile['user']['userGamedata']['name'])) {
                    $title = $profile['user']['userGamedata']['name'];
                } else if (isset($profile['user']['name'])) {
                    $title = $profile['user']['name'];
                } else {
                    $title = '(NONAME)';
                }
            }

        }
        return view('pjsk.pages.player.info')->with([
            'title' => $title,
            'APP_NAME' => '玩家資訊',
            'isVerify' => $isVerify || $tempVerify,
            'profile' => $profile,
            'honors' => $honors,
            'honorGroups' => $honorGroups,
            'rankings' => $rankings,
            'jsonData4Js' => $jsonData4Js,
        ]);
    }

    public function verify(Request $request)
    {
        $title = "玩家驗證系統";
        $status = -1;
        $verifier = null;
        $userId = 0;
        if (auth()->check()) {
            $DS_ACCOUNT = auth()->user();
            $isVerify = $DS_ACCOUNT->prskUser != null;
            if ($isVerify) {
                $status = 20;
            } else {
                $status = 0;
                if ($request->isMethod('post')) {
                    if ($request->has('userId')) {
                        $status = 1;
                        $userId = $request->input('userId');
                        $accountId = $DS_ACCOUNT->accountId;
                        $verifier = mb_substr(md5('pjsk_' . $accountId . $userId), 8, 12);
                        if (is_numeric($userId)) {
                            $profile = ProjectSekai::getPlayerInfo((int) $userId);
                            if ($profile != null) {
                                $word = @$profile['userProfile']['word'];
                                if ($word == $verifier) {
                                    $status = 20;
                                    $db = DB::connection('pjsk');
                                    $db->table('pjsk_users')->insert([
                                        'accountId' => $accountId,
                                        'userId' => $userId,
                                    ]);
                                }
                            }
                        }
                    }
                }
            }
        }
        return view('pjsk.pages.player.verify')->with([
            'title' => $title,
            'APP_NAME' => '玩家驗證系統',
            'status' => $status,
            'verifier' => $verifier,
            'userId' => $userId,
        ]);
    }

    /**
     * Post a new comment
     *
     * Posts a new comment to a comment thread.
     *
     * ---
     *
     * ### Response Format
     *
     * Returns [CommentBundle](#commentbundle)
     *
     * @queryParam comment.commentable_id Resource ID the comment thread is attached to
     * @queryParam comment.commentable_type Resource type the comment thread is attached to
     * @queryParam comment.message Text of the comment
     * @queryParam comment.parent_id The id of the comment to reply to, null if not a reply
     */
    public function storeCmt(Request $request, int $playerId)
    {
        $user = auth()->user();

        $params = get_params(request()->all(), 'comment', [
            'commentable_id:int',
            'commentable_type',
            'message',
            'parent_id:int',
        ]);
        $params['accountId'] = optional($user)->getKey();
        if ($user->prskUser == null) {
            abort(403, '你尚未完成實名驗證, 請完成後再進行');
        }

        $comment = new SekaiComments($params);
        $comment->setCommentable();

        if ($comment->commentable_id != $playerId) {
            if ($comment->commentable_id == -1) {
                throw new ApiException(404, '此玩家未經實名驗證, 你無法在此留言', null);
            }
            abort(400, 'invalid commentable id');
        }

        if ($comment->commentable_type != "prsk-profile") {
            abort(400, 'invalid commentable type');
        }

        if ($comment->commentable === null) {
            abort(404, '此玩家未經實名驗證, 你無法在此留言');
        }
        try {
            $comment->saveOrExplode();
        } catch (ModelNotSavedException $e) {
            abort(400, 'invalid request');
        }

        return CommentBundle::forComment($comment)->toArray();
    }
}
