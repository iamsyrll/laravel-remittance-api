<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class LogMiddleware
{
    private array $sensitiveFields = [
        'password',
        'password_confirmation',
        'token',
        'secret',
        'identity_number',
    ];

    public function handle(Request $request, Closure $next)
    {
        Log::info('Incoming Request', [
            'method' => $request->method(),
            'url'    => $request->url(),
            'body'   => $this->maskSensitive($request->all()),
            'files'  => array_keys($request->allFiles()),
        ]);

        $response = $next($request);

        Log::info('Outgoing Response', [
            'status' => $response->getStatusCode(),
        ]);

        return $response;
    }

    private function maskSensitive(array $data): array
    {
        foreach ($data as $key => $value) {
            if (in_array($key, $this->sensitiveFields)) {
                $data[$key] = '******';
            }
        }

        return $data;
    }
}