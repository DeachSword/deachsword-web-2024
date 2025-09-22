<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

use App\Models\EncResponse;
use App\Models\HelloBao\EncKey;
use App\Models\HelloBao\Session;

class HelloBaoController extends Controller
{
    
    public function __construct() {
    }

    public function test(Request $request)
    {
        global $DS_ACCOUNT;
        return $this->RESP->encResponseData(200, 'success', ["isLogin" => $DS_ACCOUNT->isLogin, "id" => $DS_ACCOUNT->accountId]);
    }

    public function Login(Request $request){
        $jsonResponseData = @json_decode($request->getContent(), true);
        $validator = Validator::make($jsonResponseData, [
            'user_id' => 'string|required',
            'password' => 'string|required',
            'session_id' => 'string|required'
        ]);

        if ($validator->fails()) {
            return $this->RESP->jsonResponseData(200, 'success', [
                "e" => [
                    "code" => 7,
                    "message" => "Missing params"
                ]
            ]);
        }

        $validated = $validator->validated();

        $userInfo = [
            "userId" => 1,
            "name" => "BAO",
            "createdTime" => "2021-12-12 00:00:06"
        ];
        
        $name = $jsonResponseData["user_id"];
        $password = $jsonResponseData["password"];
        $sessionId = $jsonResponseData["session_id"];
        
        if(Session::where([
            'sid' => $sessionId,
            'isDisabled' => 0
            ])->doesntExist()){
            return $this->RESP->jsonResponseData(200, 'success', [
                "e" => [
                    "code" => 21,
                    "message" => "Session has expired."
                ]
            ]);
        }
        if ($name == "BAO"){
            if(EncKey::checkPasswordIsValid($sessionId, $password, getenv("HELLOBAO_ENV_BAOPWD"))){
                return $this->RESP->jsonResponseData(200, 'success', [
                    "success" => $userInfo
                ]);
            } 
            return $this->RESP->jsonResponseData(200, 'success', [
                "e" => [
                    "code" => 2,
                    "message" => "User ID and password does not match",
                    "metadata" => EncKey::checkPasswordIsValidV2($sessionId, $password, getenv("HELLOBAO_ENV_BAOPWD"))
                ]
            ]);
        }
        return $this->RESP->jsonResponseData(200, 'success', [
            "e" => [
                "code" => 9,
                "message" => "User not found: {$name}",
                "metadata" => null
            ]
        ]);
    }

    public function ExchangeEncryptKey(Request $request){
        $jsonResponseData = @json_decode($request->getContent(), true);
        $validator = Validator::make($jsonResponseData, [
            'key' => 'string|required',
            'nonce' => 'string|required',
            'version' => 'int|required'
        ]);

        if ($validator->fails()) {
            return $this->RESP->jsonResponseData(200, 'success', [
                "e" => [
                    "code" => 7,
                    "message" => "Missing params"
                ]
            ]);
        }

        $validated = $validator->validated();

        $key = $jsonResponseData["key"];
        $nonce = $jsonResponseData["nonce"];
        $version = $jsonResponseData["version"];

        $exchangeInfo = EncKey::issueExchangeKey($key, $nonce, $version);

        $keyInfo = [
            "keyId" => $exchangeInfo[0],
            "keyData" => $exchangeInfo[1],
            "keyNonce" => $exchangeInfo[2],
            "keyInfo" => [
                "version" => 1
            ]
        ];
        
        return $this->RESP->jsonResponseData(200, 'success', [
            "success" => $keyInfo
        ]);
    }
}