<?php

namespace App\Http\Middleware;

use App\Services\ProfileService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;

class VerifyUser
{
    
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */

    public function __construct(protected ProfileService $profileService){}

    public function handle(Request $request, Closure $next): Response
    {
        $userId = $request->auth_user->id;
        $user = $this->profileService->getProfile($userId);

        if ($user->status !== 'VERIFIED') {
            throw new HttpException(403, 'Profil belum diverifikasi');
        }
        
        return $next($request);
    }
}
