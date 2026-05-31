<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\WalletController;
use App\Http\Controllers\Api\TransactionController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ProfileController;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/wallets', [WalletController::class, 'index']);
    Route::post('/wallets', [WalletController::class, 'store']);
    Route::delete('/wallets/{id}', [WalletController::class, 'destroy']);
});

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/transactions', [TransactionController::class, 'store']);
    Route::get('/transactions', [TransactionController::class, 'index']);
    Route::get('/dashboard/summary', [DashboardController::class, 'getSummary']);
    Route::get('/dashboard/transactions', [DashboardController::class, 'getTransactions']);
    
    Route::get('/analytics/summary', [\App\Http\Controllers\Api\AnalyticController::class, 'getSummary']);
    Route::get('/analytics/top-expenses', [\App\Http\Controllers\Api\AnalyticController::class, 'getTopCategories']);
    
    Route::get('/profile', [ProfileController::class, 'getProfile']);
    Route::post('/profile/avatar', [ProfileController::class, 'uploadAvatar']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // Bills Routes
    Route::get('/bills', [\App\Http\Controllers\Api\BillController::class, 'index']);
    Route::post('/bills', [\App\Http\Controllers\Api\BillController::class, 'store']);
    Route::put('/bills/{id}', [\App\Http\Controllers\Api\BillController::class, 'update']);
    Route::post('/bills/{id}/pay', [\App\Http\Controllers\Api\BillController::class, 'pay']);
    Route::delete('/bills/{id}', [\App\Http\Controllers\Api\BillController::class, 'destroy']);

    // Wishlist Routes
    Route::get('/wishlists', [\App\Http\Controllers\Api\WishlistController::class, 'index']);
    Route::post('/wishlists', [\App\Http\Controllers\Api\WishlistController::class, 'store']);
    Route::put('/wishlists/{id}', [\App\Http\Controllers\Api\WishlistController::class, 'update']);
    Route::post('/wishlists/{id}/pay', [\App\Http\Controllers\Api\WishlistController::class, 'pay']);
    Route::delete('/wishlists/{id}', [\App\Http\Controllers\Api\WishlistController::class, 'destroy']);

    // AI Chat
    Route::post('/chat', [\App\Http\Controllers\Api\AiController::class, 'chat']);
});

