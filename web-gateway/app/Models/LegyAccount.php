<?php

namespace App\Models;

use Illuminate\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Support\Facades\Request;

class LegyAccount extends Model implements AuthenticatableContract
{
    use Authenticatable;

    protected $table = 'deachsword.account';
    protected $primaryKey = 'id';
    protected $dateFormat = 'U';
    public $timestamps = false;

    protected $visible = ['id', 'accountId', 'isAdmin', 'loginType', 'userData', 'account'];
    protected $appends = ['userData', 'account'];

    public static function attemptLogin($user, $ip = null)
    {
        $ip = $ip ?? Request::getClientIp() ?? '0.0.0.0';
    }

    public static function getUserDataWithId($accountId)
    {
        $base_user_data = [
            'displayName' => '',
            'pictureUrl' => '',
            'displayName' => '',
        ];

        $query = static::where([
            'id' => $accountId,
        ]);
        $user = $query->first();
        if ($user) {
            $base_user_data['displayName'] = $user->getName();
            $base_user_data['pictureUrl'] = $user->getAvatar();
            $base_user_data['userId'] = $user->id;
            $base_user_data['isAdmin'] = false;
            $base_user_data['isModerator'] = false;
            if ($accountId == 4) {
                $base_user_data['isAdmin'] = true;
            }

            if ($accountId == 1739) {
                $base_user_data['isModerator'] = true;
            }

        }
        return $base_user_data;
    }

    public static function findForLogin(string $loginFrom, string $userId, string $displayName, string $pictureUrl)
    {
        if (!present($userId)) {
            return;
        }

        $userData = LegyAccountData::saveUser($loginFrom, $userId, $displayName, $pictureUrl);

        $query = static::where([
            // 'loginType' => $loginFrom,
            $loginFrom => $userId,
        ]);

        $user = $query->first();

        if ($user == null) {
            $user = new LegyAccount;
            $user->loginType = $loginFrom;
            $user->{$loginFrom} = $userId;
            $user->save();
        }
        return $user;
    }

    public function getUserDataAttribute()
    {
        return once(function () {
            if ($this->loginType == null) {
                return LegyAccountData::getDefUser();
            }
            return LegyAccountData::getUser($this->loginType, $this->{$this->loginType});
        });

        if ($this->loginType == null) {
            return LegyAccountData::getDefUser();
        }
        return LegyAccountData::getUser($this->loginType, $this->{$this->loginType});
    }

    public function getAccountAttribute()
    {
        return new DummyAccount($this);
    }

    public function getName()
    {
        return $this->userData->displayName;
    }

    public function getAvatar()
    {
        return $this->userData->pictureUrl;
    }

    public function getUserId()
    {
        if ($this->id > 0) {
            return $this->id;
        }
        return -1;
    }

    public function getAccountIdAttribute()
    {
        if ($this->id > 0) {
            return $this->id;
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

    /**
     * 獲取Blog文章
     */
    public function posts()
    {
        return $this->hasMany('App\Models\Blog\Post', 'user_id');
    }

    public function issetToken($token_name, $abilities)
    {
        if ($this->token) {

        } else {
            $ivlen = openssl_cipher_iv_length("aes-128-gcm");
            $this->token = base64_encode(openssl_random_pseudo_bytes($ivlen));
            $this->save();
        }
        $ptoken = base64_decode($this->token);
        $createTime = time();
        $expireTime = $createTime + 3600;

        $iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length('aes-256-cbc'));

        $_token = openssl_encrypt($token_name, 'aes-256-cbc', $ptoken, 0, $iv);

        $iat_token = base64_encode(json_encode([
            'iat' => $createTime,
            'type' => $token_name,
            'xsrf-token' => base64_encode($iv),
            'abilities' => $abilities,
        ]));
        $token = openssl_encrypt($this->accountId, 'aes-256-cbc', getenv('LEGY_TOKEN_PASSPHRASE'), 0, $iv) . ':' . $iat_token . '..' . $_token;
        return $token;
    }

    /**
    -1 無效
    0 無資料
    1 有效
    2 過期
     */
    public function checkTokenIsValid($token, $abilities = null)
    {
        if ($this->token) {
            $_accountId = @explode(':', $token, 2);
            $_token = @explode('..', $_accountId[1], 2);
            if (isset($_token[1])) {
                $iat_token = json_decode(base64_decode($_token[0]), true);
                if (!isset($iat_token['iat']) || !isset($iat_token['type']) || !isset($iat_token['xsrf-token'])) {
                    return -1;
                }

                $iv = base64_decode($iat_token['xsrf-token']);
                $accountId = openssl_decrypt($_accountId[0], 'aes-256-cbc', getenv('LEGY_TOKEN_PASSPHRASE'), 0, $iv);

                $ptoken = base64_decode($this->token);
                $token = openssl_decrypt($_token[1], 'aes-256-cbc', $ptoken, 0, $iv);

                if ($token != $iat_token['type']) {
                    return -1;
                }

                $now = time();
                $expireTime = (int) $iat_token['iat'] + 3600;
                if ($now < $expireTime) {
                    return 1;
                }

                return 2;
            } else {
                return -1;
            }
        }
        return -1;
    }

    public function validationErrorsTranslationPrefix(): string
    {
        return 'user';
    }
}

class DummyAccount
{
    private $db;
    public $accountId = null;
    public $sessionId = null;
    public $ip = null;
    public $isAdmin = false;
    public $isLogin = false;
    public $profile;
    public $loginType;
    public $isBanned = false;
    public $bannedReason = null;

    public function __construct(LegyAccount $legyAccount)
    {
        $this->accountId = $legyAccount->id;
        $this->isAdmin = $legyAccount->isAdmin;
        $this->ip = $legyAccount->ip;
    }
}
