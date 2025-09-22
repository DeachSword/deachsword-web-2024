<?php

namespace App\Models;

use Illuminate\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;

class LegyAccountData extends Model implements AuthenticatableContract
{
    use Authenticatable;

    protected $table = 'deachsword.line';
    protected $primaryKey = 'userId';

    const CREATED_AT = 'createTime';
    const UPDATED_AT = 'updatedAt';

    public static function saveUser(string $loginFrom, string $userId, string $displayName, string $pictureUrl)
    {
        if (!present($userId)) {
            return;
        }

        if ($loginFrom == 'fb') {
            $userId = 'FB_' . $userId;
        }

        $query = static::where('userId', $userId);

        $user = $query->first();

        if ($user == null) {
            $user = new LegyAccountData;
            $user->userId = $userId;
        }
        $user->displayName = $displayName;
        $user->pictureUrl = $pictureUrl;
        $user->save();
        return $user;
    }

    public static function getUser(string $loginFrom, string $userId)
    {
        if (!present($userId)) {
            return;
        }

        if ($loginFrom == 'fb') {
            $userId = 'FB_' . $userId;
        }

        $query = static::where('userId', $userId);

        $user = $query->first();

        if ($user == null) {
            $user = new LegyAccountData;
            $user->userId = $userId;
            $user->displayName = "(未知使用者)";
            $user->pictureUrl = base_url() . "/web/img/nologinuser.jpg";
        }
        return $user;
    }

    public static function getDefUser(){
        $user = new LegyAccountData;
        $user->userId = -1;
        $user->displayName = "(未知使用者)";
        $user->pictureUrl = base_url() . "/web/img/nologinuser.jpg";
        return $user;
    }
}
