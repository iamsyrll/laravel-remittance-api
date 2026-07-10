<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\FileController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\RecipientController;
use App\Http\Controllers\Api\TransactionController;
use App\Http\Controllers\Api\VoucherController;
use App\Http\Controllers\Api\WebhookController;
use App\Http\Middleware\JwtMiddleware;
use App\Http\Middleware\VerifyUser;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login',    [AuthController::class, 'login']);

    Route::middleware(JwtMiddleware::class)->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me',      [AuthController::class, 'me']);
    });
});

Route::middleware([JwtMiddleware::class])->prefix('profile')->group(function () {
    Route::post('/', [ProfileController::class, 'submit']);
    Route::get('/',  [ProfileController::class, 'show']);
});

Route::middleware([JwtMiddleware::class, VerifyUser::class])->prefix("recipients")->group(function () {
    Route::get('/',      [RecipientController::class, 'index']);
    Route::post('/',     [RecipientController::class, 'store']);
    Route::get('/{id}', [RecipientController::class, 'show']);
});

Route::middleware([JwtMiddleware::class, VerifyUser::class])->prefix("transactions")->group(function () {
    Route::get('/',      [TransactionController::class, 'index']);
    Route::post('/',     [TransactionController::class, 'store']);
    Route::get('/{id}', [TransactionController::class, 'show']);
});

Route::middleware([JwtMiddleware::class, VerifyUser::class])->prefix("vouchers")->group(function () {
    Route::get('/',        [VoucherController::class, 'index']);
    Route::post('/redeem',[VoucherController::class, 'redeem']);
});

Route::get('files/{path}', [FileController::class, 'show'])->name('files.show');
Route::post('webhook/midtrans', [WebhookController::class, 'midtrans']);