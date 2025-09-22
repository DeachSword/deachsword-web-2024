<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\LegyAccount;
use App\Models\SessionHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class SessionController extends Controller
{

    public function __construct()
    {
        parent::__construct();
    }

    public function sso_main(Request $request)
    {
        if($request->getHost() == 'localhost'){
            
            $user = LegyAccount::find(1);

            $this->login($user, false);
            return redirect()->back();
        }
        return view('common.sso-main')->with([
            'title' => __('d4dj.home_title'),
        ]);
    }

    public function sso_oath2_google(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'code' => 'required',
            'state' => 'required',
        ]);

        if ($validator->fails()) {
            $messageBag = new \Illuminate\Support\MessageBag(
                [
                    'error' => '你無法使用Google登入, 因為Google OAuth2 API缺失了某些參數, 請嘗試回報管理員!',
                ]
            );
            $viewErrorBag = new \Illuminate\Support\ViewErrorBag();
            $viewErrorBag = $viewErrorBag->put('default', $messageBag);
            return redirect()->route('sso.login')
                ->withErrors($messageBag)
                ->withInput();
        }
        $google_resp = SessionHelper::GetGoogleAccessToken($request->code);
        $validator = Validator::make($google_resp, [
            'access_token' => 'required',
        ]);
        if ($validator->fails()) {
            $messageBag = new \Illuminate\Support\MessageBag(
                [
                    'error' => '你無法使用Google登入, 因為Google OAuth2 API缺失了 access_token, 請嘗試回報管理員!',
                ]
            );
            $viewErrorBag = new \Illuminate\Support\ViewErrorBag();
            $viewErrorBag = $viewErrorBag->put('default', $messageBag);
            return redirect()->route('sso.login')
                ->withErrors($messageBag)
                ->withInput();
        }
        $profile = SessionHelper::GetGoogleProfile($google_resp['access_token']);
        $name = $profile->getName();
        if(empty($name)){
            $messageBag = new \Illuminate\Support\MessageBag(
                [
                    'error' => '你無法使用Google登入, 因為你的帳號似乎沒有設置名稱!',
                ]
            );
            $viewErrorBag = new \Illuminate\Support\ViewErrorBag();
            $viewErrorBag = $viewErrorBag->put('default', $messageBag);
            return redirect()->route('sso.login')
                ->withErrors($messageBag)
                ->withInput();
        }
        $user = LegyAccount::findForLogin("google", $profile->getId(), $profile->getName(), $profile->getPicture());

        $ip = $request->getClientIp();

        $this->login($user, false);

        return SessionHelper::StateAction($request->state);
    }

    public function sso_oath2_line(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'code' => 'required',
            'state' => 'required',
        ]);

        if ($validator->fails()) {
            $messageBag = new \Illuminate\Support\MessageBag(
                [
                    'error' => '你無法使用LINE登入, 因為Line OAuth2 API缺失了某些參數, 請嘗試回報管理員!',
                ]
            );
            $viewErrorBag = new \Illuminate\Support\ViewErrorBag();
            $viewErrorBag = $viewErrorBag->put('default', $messageBag);
            return redirect()->route('sso.login')
                ->withErrors($messageBag)
                ->withInput();
        }

        // Retrieve the validated input...
        $validated = $validator->validated();
        $line_resp = SessionHelper::GetLineAccessToken($request->code);
        $validator = Validator::make($line_resp, [
            'access_token' => 'required',
        ]);
        if ($validator->fails()) {
            $messageBag = new \Illuminate\Support\MessageBag(
                [
                    'error' => '你無法使用LINE登入, 因為Line OAuth2 API缺失了 access_token, 請嘗試回報管理員!',
                ]
            );
            $viewErrorBag = new \Illuminate\Support\ViewErrorBag();
            $viewErrorBag = $viewErrorBag->put('default', $messageBag);
            return redirect()->route('sso.login')
                ->withErrors($messageBag)
                ->withInput();
        }
        $line_profile = SessionHelper::GetLineProfile($line_resp["access_token"]);
        $validator = Validator::make($line_profile, [
            'userId' => 'required',
            'displayName' => 'required',
            'pictureUrl' => 'required',
        ]);
        if ($validator->fails()) {
            $messageBag = new \Illuminate\Support\MessageBag(
                [
                    'error' => '你無法使用LINE登入, 因為Line Profile API缺失了部分資訊, 請嘗試回報管理員!',
                ]
            );
            $viewErrorBag = new \Illuminate\Support\ViewErrorBag();
            $viewErrorBag = $viewErrorBag->put('default', $messageBag);
            return redirect()->route('sso.login')
                ->withErrors($messageBag)
                ->withInput();
        }
        $user = LegyAccount::findForLogin("line", $line_profile['userId'], $line_profile['displayName'], $line_profile['pictureUrl']);

        $ip = $request->getClientIp();

        $this->login($user, false);
        return SessionHelper::StateAction($request->state);
    }

    public function destroy()
    {
        if (Auth::check()) {
            logout();
        }

        return [];
    }
}
