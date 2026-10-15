<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Website\ProductController as WebsiteProductController;

Route::get('/products', [WebsiteProductController::class, 'index']);
