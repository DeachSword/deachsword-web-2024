<?php

namespace App\Models;

use MessagePack\MessagePack;

class EncResponse
{
    public $LEGY_KEY = null;

    public static function getLegyKeyV2($key)
    {
        return getenv("LEGY_ENC_KEY_V2_{$key}");
    }

    public function __construct($encKey)
    {
        $this->LEGY_KEY = $encKey;
    }

    public function encResponseData($code = 404, $message = '', $result = null)
    {
        http_response_code($code);
        $data = [
            "code" => $code,
            "message" => $message,
            "result" => $result,
        ];
        //$packed = json_encode($data);
        $packed = MessagePack::pack(
            $data
        );
        $method = "AES-128-CBC";
        $IV_LENGTH = openssl_cipher_iv_length($method);
        $IV = random_bytes(16);
        $output = openssl_encrypt($packed, $method, $this->LEGY_KEY, OPENSSL_RAW_DATA, $IV);
        $output = ($IV . $output);
        return response($output);
    }

    public static function jsonResponseData($code = 404, $message = '', $result = null)
    {
        http_response_code($code);
        return response()->json([
            "code" => $code,
            "message" => $message,
            "result" => $result,
        ], $code);
    }

    public static function LegyV2Response($code, $message = '', $result = null, $errors = null)
    {
        $DS_ENC_VERSION = request()->attributes->get("DS_ENC_VERSION");
        $DS_SHARED_KEY = request()->attributes->get("DS_SHARED_KEY");
        http_response_code($code);
        $data = [
            "code" => $code,
            "message" => $message,
            "result" => $result,
        ];
        if ($errors != null) {
            $data['errors'] = [];
            foreach ($errors as $err) {
                $data['errors'][] = [
                    "code" => $err['code'],
                    "reason" => $err['reason'] ?? null,
                ];
            }
        }
        $packed = MessagePack::pack($data);
        $method = "AES-128-CBC";
        $IV = pack('C*', ...json_decode(getenv("LEGY_ENC_V2_BASED_IV"), true));
        $output = openssl_encrypt($packed, $method, base64_decode($DS_SHARED_KEY), OPENSSL_RAW_DATA, $IV);
        return response($output)
            ->header('Content-Type', 'application/x-thrift; protocol=TCUSTOM');
    }

    public static function build_struct($array, $is_key = false)
    {
        return implode("\x01", array_map(function ($item) use ($is_key) {
            if ($is_key) {
                return $item;
            }

            if (is_string($item)) {
                return 's' . str_replace("\x01", "\\x01", $item);
            } elseif (is_integer($item)) {
                return 'i' . $item;
            } elseif (is_bool($item)) {
                return 'b' . ($item ? 'T' : 'F');
            } elseif (is_array($item)) {
                return 'l' . implode(',', $item);
            } elseif ($item == null) {
                return 'vNil';
            } else {
                return 'v' . $item;
            }
        }, $array));
    }
}
