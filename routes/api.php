<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Website\ProductController as WebsiteProductController;

Route::apiResource('products', ProductController::class);
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/admin/login', [AuthController::class, 'adminLogin']);
Route::middleware(['auth:sanctum', 'admin'])->get(
    '/admin/dashboard',
    [DashboardController::class, 'index']
);
Route::get('/website/products', [WebsiteProductController::class, 'index']);