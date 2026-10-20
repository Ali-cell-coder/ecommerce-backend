<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Support\Facades\Gate;

class ProductController extends Controller
{
    public function index()
    {
        Gate::authorize('viewAny', Product::class);

        return response()->json(Product::all());
    }

    public function show(Product $product)
    {
        Gate::authorize('view', $product);

        return response()->json($product);
    }
}
