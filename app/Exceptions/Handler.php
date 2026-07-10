<?php

namespace App\Exceptions;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * A list of exception types with their corresponding custom log levels.
     *
     * @var array<class-string<\Throwable>, \Psr\Log\LogLevel::*>
     */
    protected $levels = [
        //
    ];

    /**
     * A list of the exception types that are not reported.
     *
     * @var array<int, class-string<\Throwable>>
     */
    protected $dontReport = [
        //
    ];

    /**
     * A list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        $this->renderable(function (Throwable $e, $request) {
            // Always return JSON for API routes
            $isApiRoute = $request->is('api/*');
            
            if ($request->expectsJson() || $isApiRoute) {

                if ($e instanceof ValidationException) {
                    Log::warning('Bad Request', [
                        'errors' => $e->errors(),
                        'url'    => $request->url(),
                    ]);

                    return response()->json([
                        'success' => false,
                        'message' => 'Validasi gagal',
                        'errors'  => $e->errors(),
                    ], 422);
                }

                if ($e instanceof AuthenticationException) {
                    Log::warning('Authentication Failed', [
                        'message' => $e->getMessage(),
                        'url'     => $request->url(),
                    ]);

                    return response()->json([
                        'success' => false,
                        'message' => 'Unauthenticated',
                        'errors'  => null,
                    ], 401);
                }

                if ($e instanceof AuthorizationException) {
                    Log::warning('Unauthorized', [
                        'message' => $e->getMessage(),
                        'url'     => $request->url(),
                    ]);

                    return response()->json([
                        'success' => false,
                        'message' => 'Forbidden',
                        'errors'  => null,
                    ], 403);
                }

                if ($e instanceof ModelNotFoundException) {
                    Log::warning('Data Not Found', [
                        'model' => $e->getModel(),
                        'url'   => $request->url(),
                    ]);

                    return response()->json([
                        'success' => false,
                        'message' => 'Resource tidak ditemukan',
                        'errors'  => null,
                    ], 404);
                }

                if ($e instanceof TooManyRequestsHttpException) {
                    Log::warning('Too many requests', [
                        'url' => $request->url(),
                    ]);

                    return response()->json([
                        'success' => false,
                        'message' => 'Terlalu banyak permintaan. Coba lagi nanti.',
                        'errors'  => null,
                    ], 429);
                }

                if ($e instanceof HttpException) {
                    Log::warning($e->getMessage() ?: 'HTTP Error', [
                        'code' => $e->getStatusCode(),
                        'url'  => $request->url(),
                    ]);

                    return response()->json([
                        'success' => false,
                        'message' => $e->getMessage() ?: 'HTTP Error',
                        'errors'  => null,
                    ], $e->getStatusCode());
                }

                // Default Server Error - 500
                Log::error('Server error', [
                    'message' => $e->getMessage(),
                    'file'    => $e->getFile(),
                    'line'    => $e->getLine(),
                    'url'     => $request->url(),
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'Terjadi kesalahan pada server',
                    'errors'  => app()->isLocal() ? $e->getMessage() : null,
                ], 500);
            }
        });
    }
}
