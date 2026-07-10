<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpKernel\Exception\HttpException;

class FileController extends Controller
{
    public function show(Request $request, string $path): BinaryFileResponse
    {
        if (!$request->hasValidSignature()) {
            throw new HttpException(401, 'URL tidak valid atau sudah expired');
        }

        $decodedPath = base64_decode($path);

        if (!Storage::disk('local')->exists($decodedPath)) {
            throw new HttpException(404, 'File tidak ditemukan');
        }

        $fullPath = Storage::disk('local')->path($decodedPath);

        return response()->file($fullPath, [
            'Content-Disposition' => 'inline',
        ]);
    }
}