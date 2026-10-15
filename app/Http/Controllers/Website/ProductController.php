<?php

namespace App\Http\Controllers\Website;

use App\Http\Controllers\Controller;
use App\Models\Product;

class ProductController extends Controller
{
    // Web sitesi ürünleri herkese açık şekilde listeler.
    public function index()
    {
        return response()->json(Product::all());
    }
}
