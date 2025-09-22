<?php

namespace App\Exceptions;

use App\Jobs\PushDC;
use Illuminate\Auth\Access\AuthorizationException as LaravelAuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;
use Laravel\Telescope\ExceptionContext;
use Laravel\Telescope\IncomingExceptionEntry;
use Laravel\Telescope\Telescope;
use PDOException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
// use League\OAuth2\Server\Exception\OAuthServerException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Exception\MethodNotAllowedException;
use Throwable;
use UnexpectedValueException;

class Handler extends ExceptionHandler
{
    /**
     * A list of the exception types that are not reported.
     *
     * @var array
     */
    protected $dontReport = [
        // laravel's
        AuthenticationException::class,
        LaravelAuthorizationException::class,
        ModelNotFoundException::class,
        TokenMismatchException::class,
        \Illuminate\Queue\MaxAttemptsExceededException::class,
        \Illuminate\Validation\ValidationException::class,
        \Symfony\Component\HttpKernel\Exception\HttpException::class,

        // local
        // AuthorizationException::class,
        SilencedException::class,
        ApiException::class,
        UnexpectedValueException::class,
        // VerificationRequiredException::class,

        // oauth
        //OAuthServerException::class,
    ];

    /**
     * A list of the inputs that are never flashed for validation exceptions.
     *
     * @var array
     */
    protected $dontFlash = [
        'password',
        'password_confirmation',
    ];

    /**
     * Report or log an exception.
     *
     * @param  \Throwable  $exception
     * @return void
     *
     * @throws \Throwable
     */
    public function report(Throwable $exception)
    {
        // immediately done if the error should not be reported
        if (parent::shouldntReport($exception)) {
            return;
        }

        if($exception instanceof PDOException) {

        }

        log_error($exception);
        parent::report($exception);
    }

    public static function statusCode($e)
    {
        if (method_exists($e, 'getStatusCode')) {
            return $e->getStatusCode();
        } elseif ($e instanceof ModelNotFoundException) {
            return 404;
        } elseif ($e instanceof NotFoundHttpException) {
            return 404;
        } elseif ($e instanceof TokenMismatchException) {
            return 403;
        } elseif ($e instanceof AuthenticationException) {
            return 401;
        } else {
            return 500;
        }
    }

    /**
     * Render an exception into an HTTP response.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Throwable  $exception
     * @return \Symfony\Component\HttpFoundation\Response
     *
     * @throws \Throwable
     */
    public function render($request, Throwable $exception)
    {
        if ($exception instanceof HttpResponseException) {
            return $exception->getResponse();
        }
        if ($exception instanceof MethodNotAllowedHttpException) {
            return response([
                'code' => 403,
                'message' => "No results were found for the\nrequested user information.\nPlease check and try again.",
                'result' => null,
            ], 403);
        }
        if ($exception instanceof MethodNotAllowedException) {
            return response([
                'code' => 403,
                'message' => "No results were found for the\nrequested user information.\nPlease check and try again.",
                'result' => null,
            ], 403);
        }
        if ($exception instanceof TokenMismatchException) {
            Log::channel("stderr")->info('Current CSRF Token: ' . csrf_token());
            return response()->json([
                'code' => 403,
                'message' => 'CSRF token required.',
                'result' => null,
            ], 403);
        } elseif ($exception instanceof AuthenticationException) {
            if ($request->expectsJson()) {
                return response()->json([
                    'code' => 401,
                    'message' => 'Unauthenticated.',
                    'result' => null,
                ], 401);
            }
            return $this->unauthenticated($request, $exception);
        } elseif ($exception instanceof ApiException) {
            return response()->json([
                'code' => $exception->code,
                'message' => $exception->message,
                'result' => $exception->data,
            ], $exception->code);
        } else {
            $statusCode = static::statusCode($exception);
            if ($statusCode >= 500) {
                PushDC::dispatchSync("Server Error\n\n$exception");
            }
            $isJsonRequest = is_json_request();
            $message = static::exceptionMessage($exception);

            if ($isJsonRequest || $request->ajax()) {
                $message = static::exceptionMessage($exception);
                return response()->json([
                    'code' => $statusCode,
                    'message' => $message,
                    'result' => 'server eor',
                ], $statusCode);
            } else {
                $response = ext_view('layouts.error', [
                    'exceptionMessage' => $message,
                    'statusCode' => $statusCode,
                ]);

                return $response->setStatusCode($statusCode);
            }
        }

        return parent::render($request, $exception);
    }

    public static function exceptionMessage($e)
    {
        if ($e instanceof ModelNotFoundException) {
            return "No results were found for the\nrequested user information.\nPlease check and try again.";
        }

        if (static::statusCode($e) >= 500) {
            return;
        }

        return presence($e->getMessage());
    }

    protected function shouldntReport(Throwable $e)
    {
        return parent::shouldntReport($e);
    }

}
