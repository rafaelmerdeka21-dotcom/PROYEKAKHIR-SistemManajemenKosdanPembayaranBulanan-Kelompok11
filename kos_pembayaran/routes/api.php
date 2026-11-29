<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\InvoiceApiController;
use App\Http\Controllers\Api\V1\RoomApiController;
use App\Http\Middleware\ForceJsonResponse;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes (Modul 4: RESTful API & Sanctum Authentication)
|--------------------------------------------------------------------------
*/

Route::middleware([ForceJsonResponse::class])->prefix('v1')->name('api.')->group(function () {
    // 1. Publik: Login untuk mendapatkan Bearer Token
    Route::post('/login', [AuthController::class, 'login']);

    // 2. Terproteksi: Membutuhkan Header "Authorization: Bearer <token>"
    Route::middleware(['auth:sanctum', 'api.account.active', 'role:owner'])->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);

        // Resource Rooms (CRUD RESTful)
        Route::apiResource('rooms', RoomApiController::class);

        // Resource Invoices
        Route::get('/invoices', [InvoiceApiController::class, 'index']);
        Route::get('/invoices/{invoice}', [InvoiceApiController::class, 'show']);
        Route::post('/invoices/{invoice}/pay', [InvoiceApiController::class, 'recordPayment']);
    });
});
