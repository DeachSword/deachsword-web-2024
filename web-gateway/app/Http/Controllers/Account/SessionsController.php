<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;
use App\Libraries\Session\Store as SessionStore;

class SessionsController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');

        parent::__construct();
    }

    public function destroy($id)
    {
        if (!Auth::check()) {
            abort(403);
        }
        SessionStore::batchDelete(user()->getKey());

        if (Request::session()->isCurrentSession($id)) {
            // current session
            logout();
        } else {
            Request::session()->destroyUserSession($id);
        }

        return response([], 204);
    }
}
