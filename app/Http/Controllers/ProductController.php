<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use Illuminate\Support\Facades\Gate;

class ProductController extends Controller
{
    // Herkes ürünleri görüntüleyebilir.
   public function index()
{
    \Illuminate\Support\Facades\Gate::authorize('viewAny', Product::class);

    return response()->json(Product::all());
}
    // Herkes ürün detayını görüntüleyebilir.
    public function show(Product $product)
    {
        Gate::authorize('view', $product);

        return response()->json($product);
    }

    // Yalnızca admin ürün ekleyebilir.
    public function store(StoreProductRequest $request)
    {
        Gate::authorize('create', Product::class);

        $product = Product::create($request->validated());

        return response()->json($product, 201);
    }

    // Yalnızca admin ürünü güncelleyebilir.
    public function update(
        UpdateProductRequest $request,
        Product $product
    ) {
        Gate::authorize('update', $product);

        $product->update($request->validated());

        return response()->json($product);
    }

    // Yalnızca admin ürünü silebilir.
    public function destroy(Product $product)
    {
        Gate::authorize('delete', $product);

        $product->delete();

        return response()->json([
            'message' => 'Product deleted successfully',
        ]);
    }
}
