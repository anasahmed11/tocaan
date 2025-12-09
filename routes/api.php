<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\OrderPaymentController;
use Illuminate\Support\Facades\Route;

// auth
Route::group(['prefix' => 'auth'], function () {
    Route::post('login', [AuthController::class, 'login'])->name('login');
    Route::post('register', [AuthController::class, 'register'])->name('register');
});

Route::middleware('auth:api')->group(function () {
    // auth
    Route::group(['prefix' => 'auth'], function () {
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');
    });

    // orders
    Route::group(['prefix' => 'orders'], function () {
        Route::post('/create', [OrderController::class, 'create'])->name('orders.create');
        Route::get('/get', [OrderController::class, 'index'])->name('orders.index');
        Route::post('/{order}/update', [OrderController::class, 'update'])->name('orders.update');
        Route::delete('/{order}/delete', [OrderController::class, 'delete'])->name('orders.delete');
    });

    // payments
    Route::group(['prefix' => 'payments'], function () {
        Route::post('/{order}/process', [OrderPaymentController::class, 'process'])->name('orders.payments.process');
        Route::get('/get', [OrderPaymentController::class, 'index'])->name('orders.payments.index');
    });
});
