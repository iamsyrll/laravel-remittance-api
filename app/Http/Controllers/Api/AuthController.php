<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Traits\ApiResponse;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly AuthService $authService
    ) {}

    public function register(RegisterRequest $request): JsonResponse
    {
        $result = $this->authService->register($request->validated());

        return $this->success('Register berhasil', $result, 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $result = $this->authService->login($request->validated());

        return $this->success('Login berhasil', $result);
    }

    public function logout(): JsonResponse
    {
        $this->authService->logout();

        return $this->success('Logout berhasil');
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->auth_user->makeHidden(['created_at', 'updated_at']);
        return $this->success('Data user', $user);
    }
}