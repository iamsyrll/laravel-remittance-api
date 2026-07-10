<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Tymon\JWTAuth\Facades\JWTAuth;
use Tymon\JWTAuth\Exceptions\TokenExpiredException;
use Tymon\JWTAuth\Exceptions\TokenInvalidException;
use Tymon\JWTAuth\Exceptions\JWTException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class JwtMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        try {
            $token = JWTAuth::getToken();

            if (!$token) {
                throw new HttpException(401, 'Token tidak ditemukan');
            }

            $user = JWTAuth::authenticate($token);

            if (!$user) {
                throw new HttpException(401, 'User tidak ditemukan');
            }

            $request->merge(['auth_user' => $user]);

        } catch (TokenExpiredException $e) {
            throw new HttpException(401, 'Token expired');
        } catch (TokenInvalidException $e) {
            throw new HttpException(401, 'Token tidak valid');
        } catch (JWTException $e) {
            throw new HttpException(401, 'Token error');
        }

        return $next($request);
    }
}