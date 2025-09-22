<?php

namespace App\Models;

use Illuminate\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;

class User extends Model implements AuthenticatableContract
{
    //use Elasticsearch\UserTrait, Store\UserTrait;
    use Authenticatable;

    protected $table = 'deachsword.account';
    protected $primaryKey = 'id';

    protected $dates = ['user_regdate', 'user_lastmark', 'user_lastvisit', 'user_lastpost_time'];
    protected $dateFormat = 'U';
    public $timestamps = false;

    protected $visible = ['id', 'username', 'loginType', 'user_rank', 'user_colour'];

    protected $casts = [
        'user_allow_pm' => 'boolean',
        'user_allow_viewonline' => 'boolean',
        'user_notify' => 'boolean',
        'user_timezone' => 'float',
    ];

    const PLAYSTYLES = [
        'mouse' => 1,
        'keyboard' => 2,
        'tablet' => 4,
        'touch' => 8,
    ];

    const CACHING = [
        'follower_count' => [
            'key' => 'followerCount',
            'duration' => 43200, // 12 hours
        ],
        'mapping_follower_count' => [
            'key' => 'moddingFollowerCount',
            'duration' => 43200, // 12 hours
        ],
    ];

    const INACTIVE_DAYS = 180;

    const MAX_FIELD_LENGTHS = [
        'user_discord' => 37, // max 32char username + # + 4-digit discriminator
        'user_from' => 30,
        'user_interests' => 30,
        'user_msnm' => 255,
        'user_occ' => 30,
        'user_sig' => 3000,
        'user_twitter' => 255,
        'user_website' => 200,
    ];

    private $validateCurrentPassword = false;
    private $validatePasswordConfirmation = false;
    public $password = null;
    private $passwordConfirmation = null;
    private $currentPassword = null;

    private $emailConfirmation = null;
    private $validateEmailConfirmation = false;

    private $isSessionVerified;

    public $account;
    public $isLogin;

    public function setDSAccount($account)
    {
        $this->account = $account;
        $this->isLogin = $account->isLogin;
        $this->id = $account->accountId;
        $this->user_id = $account->accountId;
    }

    public function getName()
    {
        if ($this->isLogin) {
            return $this->account->profile->displayName;
        } else if (!empty($this->loginType)) {
            require_once project_base_path() . '/../account.php';
            global $account;
            return $account->getUserDataWithId($this->id)['displayName'];
        }
        return "(未知)";
    }

    public function getAvatar()
    {
        if ($this->isLogin) {
            return $this->account->profile->pictureUrl;
        } else if (!empty($this->loginType)) {
            require_once project_base_path() . '/../account.php';
            global $account;
            return $account->getUserDataWithId($this->id)['pictureUrl'];
        }
        return "https://www.deachsword.com/web/img/nologinuser.jpg";
    }

    public function getUserId()
    {
        if ($this->isLogin) {
            return $this->account->accountId;
        }
        return -1;
    }

    /**
     * 獲取綁定的Prsk玩家
     */
    public function prskUser()
    {
        return $this->hasOne('App\Models\pjsk\PjskUser', 'accountId');
    }


    public function getTestId()
    {
        return 'test';
    }

    public function canCreatePost()
    {
        if ($this->isLogin) {

            if ($this->account->isAdmin) {
                return true;
            }

        }
        return false;
    }

    public function getAuthPassword()
    {
        return $this->user_password;
    }

    public function usernameChangeCost()
    {
        $changesToDate = $this->usernameChangeHistory()
            ->whereIn('type', ['support', 'paid'])
            ->count();

        switch ($changesToDate) {
            case 0:
                return 0;
            case 1:
                return 8;
            case 2:
                return 16;
            case 3:
                return 32;
            case 4:
                return 64;
            default:
                return 100;
        }
    }
}
