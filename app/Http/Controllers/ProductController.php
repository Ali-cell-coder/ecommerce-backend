<?php


namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index()
    {
        return response()->json(Product::all());
    }

    public function show(Product $product)
    {
        return response()->json($product);
    }
    public function store(Request $request)
{
    $validated = $request->validate([
        'name' => 'required|string|max:255',
        'slug' => 'required|string|max:255|unique:products,slug',
        'sku' => 'required|string|max:255|unique:products,sku',
        'price' => 'required|numeric',
        'tax_rate' => 'required|numeric',
        'thumbnail' => 'nullable|string',
        'gallery' => 'nullable|array',
    ]);

    $product = Product::create($validated);

    return response()->json($product, 201);
}
public function update(Request $request, Product $product)
{
    $validated = $request->validate([
        'name' => 'sometimes|string|max:255',
        'slug' => 'sometimes|string|max:255|unique:products,slug,' . $product->id,
        'sku' => 'sometimes|string|max:255|unique:products,sku,' . $product->id,
        'price' => 'sometimes|numeric',
        'tax_rate' => 'sometimes|numeric',
        'thumbnail' => 'nullable|string',
        'gallery' => 'nullable|array',
    ]);

    $product->update($validated);

    return response()->json($product);
}
public function destroy(Product $product)
{
    $product->delete();

    return response()->json([
        'message' => 'Product deleted successfully'
    ]);
}
}
