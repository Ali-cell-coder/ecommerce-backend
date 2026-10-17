<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CartController extends Controller
{
    public function index(Request $request)
    {
        $cart = $request->user()->cart()->first();

        if (!$cart) {
            return response()->json([
                'items' => [],
                'total' => 0,
            ]);
        }

        $cart->load('items.product');

        $items = $cart->items->map(function ($item) {
            return [
                'id' => $item->id,
                'product_id' => $item->product_id,
                'name' => $item->product->name,
                'price' => $item->product->price,
                'quantity' => $item->quantity,
                'subtotal' => (float) $item->product->price * $item->quantity,
            ];
        });

        return response()->json([
            'items' => $items,
            'total' => $items->sum('subtotal'),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity' => ['sometimes', 'integer', 'min:1'],
        ]);

        $quantity = $validated['quantity'] ?? 1;

        return DB::transaction(function () use ($request, $validated, $quantity) {
            $product = Product::whereKey($validated['product_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $cart = Cart::firstOrCreate([
                'user_id' => $request->user()->id,
            ]);

            $item = $cart->items()
                ->where('product_id', $product->id)
                ->first();

            $currentQuantity = $item?->quantity ?? 0;
            $newQuantity = $currentQuantity + $quantity;

            if ($product->stock < $newQuantity) {
                throw ValidationException::withMessages([
                    'quantity' => [
                        "Yeterli stok yok. Mevcut stok: {$product->stock}, sepetteki ve istenen toplam miktar: {$newQuantity}.",
                    ],
                ]);
            }

            if ($item) {
                $item->increment('quantity', $quantity);
                $item->refresh();
            } else {
                $item = $cart->items()->create([
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                ]);
            }

            return response()->json([
                'message' => 'Ürün sepete eklendi.',
                'item' => [
                    'id' => $item->id,
                    'product_id' => $product->id,
                    'quantity' => $item->quantity,
                ],
            ], 201);
        });
    }
    
    public function update(Request $request, int $id)
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        $cart = $request->user()->cart()->first();

        if (!$cart) {
            return response()->json([
                'message' => 'Sepet bulunamadı.',
            ], 404);
        }

        return DB::transaction(function () use ($cart, $id, $validated) {
            $item = $cart->items()
                ->whereKey($id)
                ->first();

            if (!$item) {
                return response()->json([
                    'message' => 'Sepet ürünü bulunamadı.',
                ], 404);
            }

            $product = Product::whereKey($item->product_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($validated['quantity'] > $product->stock) {
                throw ValidationException::withMessages([
                    'quantity' => [
                        "Yeterli stok yok. Mevcut stok: {$product->stock}.",
                    ],
                ]);
            }

            $item->update([
                'quantity' => $validated['quantity'],
            ]);

            return response()->json([
                'message' => 'Sepet ürün miktarı güncellendi.',
                'item' => $item->fresh(),
            ]);
        });
    }

    public function destroy(Request $request, int $id)
    {
        $cart = $request->user()->cart()->first();

        if (!$cart) {
            return response()->json([
                'message' => 'Sepet bulunamadı.',
            ], 404);
        }

        $item = $cart->items()
            ->whereKey($id)
            ->first();

        if (!$item) {
            return response()->json([
                'message' => 'Sepet ürünü bulunamadı.',
            ], 404);
        }

        $item->delete();

        return response()->json([
            'message' => 'Ürün sepetten kaldırıldı.',
        ]);
    }

}

