<?php

use App\Http\Controllers\Api\OrderController;
use App\Http\Middleware\ResolveTenant;
use Illuminate\Support\Facades\Route;

Route::middleware([ResolveTenant::class])->group(function (): void {
    Route::get('/orders', [OrderController::class, 'index']);
    Route::post('/orders', [OrderController::class, 'store']);
    Route::get('/orders/{id}', [OrderController::class, 'show'])->whereNumber('id');
    Route::post('/orders/{id}/assign', [OrderController::class, 'assign'])->whereNumber('id');
    Route::post('/orders/{id}/status', [OrderController::class, 'changeStatus'])->whereNumber('id');
});
