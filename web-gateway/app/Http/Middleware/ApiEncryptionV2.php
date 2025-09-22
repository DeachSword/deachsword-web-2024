<?php

namespace App\Http\Middleware;

use App\Models\EncResponse;
use Closure;
use function Swoole\Coroutine\run;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Str;
use MessagePack\MessagePack;

class ApiEncryptionV2
{
    public static $ENC_VER_HEADER_FIELD = "X-DSE";
    public static $ENC_DATA_HEADER_FIELD = "X-DSCS";
    public static $ENC_HEADERS = ["X-DS-Access"];

    public static $ENC_VERS = [

    ];

    public function handle($request, Closure $next, ...$scopes)
    {
        if ($this->validateSessionString(request()->headers->get(self::$ENC_VER_HEADER_FIELD), request()->headers->get(self::$ENC_DATA_HEADER_FIELD))) {
            return $next($request);
        }
        run(function (): void {
            try {
                exit(911);
            } catch (\Swoole\ExitException$e) {
            }
        });
    }
    protected function validateSessionString($ver, $cs)
    {
        $PRIVE_KEY = EncResponse::getLegyKeyV2($ver);
        if (!empty($PRIVE_KEY)) {
            $ENCRYPT_KEY = $cs;
            if (Str::startsWith($ENCRYPT_KEY, "0519")) {
                request()->attributes->set("DS_ENC_VERSION", $ver);
                try {
                    $ENCRYPT_KEY = base64_decode(substr($ENCRYPT_KEY, 4));

                    // decrypt
                    if (openssl_private_decrypt($ENCRYPT_KEY, $SHARED_KEY, $PRIVE_KEY, OPENSSL_PKCS1_OAEP_PADDING)) {
                        if (strlen($SHARED_KEY) == 16) {
                            request()->attributes->set("DS_SHARED_KEY", base64_encode($SHARED_KEY));

                            if (request()->method() == "POST") {
                                // check data
                                $bin_data = request()->getContent();
                                $method = "AES-128-CBC";
                                $IV = pack('C*', ...json_decode(getenv("LEGY_ENC_V2_BASED_IV"), true));
                                $output = openssl_decrypt($bin_data, $method, $SHARED_KEY, OPENSSL_RAW_DATA, $IV);
                                try {
                                    $real_data = MessagePack::unpack($output);
                                    request()->attributes->set("DS_REQ_DATA", $real_data);
                                } catch (\Throwable$th) {
                                    abort(400, 'Enc V2 Api Failed.');
                                }
                            }
                            return true;
                        }
                    }
                } catch (\Throwable$th) {
                    throw $th;
                }
            }
        }
        return false;
    }

    protected function validateScopes($token, $scopes)
    {
        if ($token === null) {
            throw new AuthenticationException();
        }
        global $account;
        $checkTokenIsValid = $account->checkTokenIsValid($token);
        if ($checkTokenIsValid !== 1) {
            throw new AuthenticationException("Authentication Failed.");
        }
    }

}
