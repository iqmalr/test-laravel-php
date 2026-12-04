<?php

use App\Http\Controllers\LoginController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SalesSummaryController;
use App\Http\Middleware\JwtAuth;
use Illuminate\Support\Facades\Route;

Route::post('login', LoginController::class);

Route::middleware(JwtAuth::class)->group(function () {
    Route::get('products', [ProductController::class, 'index']);
    Route::get('reports/sales-summary', SalesSummaryController::class);
});
