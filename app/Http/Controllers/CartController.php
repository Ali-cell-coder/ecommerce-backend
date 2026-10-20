<?php

namespace App\Http\Controllers;

use App\Http\Resources\CartResource;
use App\Models\Cart;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CartController extends Controller
{
    public function index(Request $request)
    {
        $cart = $this->resolveCart($request);

        if (! $cart) {
            return response()->json([
                'items' => [],
                'total' => 0,
            ]);
        }

        $cart->load('items.product');

        return new CartResource($cart);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity' => ['sometimes', 'integer', 'min:1'],
            'cart_id' => ['sometimes', 'integer', 'exists:carts,id'],
        ]);

        $quantity = $validated['quantity'] ?? 1;

        return DB::transaction(function () use ($request, $validated, $quantity) {
            $product = Product::whereKey($validated['product_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $cart = $this->resolveCart($request, create: true);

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
                'cart_id' => $cart->id,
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
            'cart_id' => ['sometimes', 'integer', 'exists:carts,id'],
        ]);

        $cart = $this->resolveCart($request);

        if (! $cart) {
            return response()->json([
                'message' => 'Sepet bulunamadı.',
            ], 404);
        }

        return DB::transaction(function () use ($cart, $id, $validated) {
            $item = $cart->items()
                ->whereKey($id)
                ->first();

            if (! $item) {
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
        $request->validate([
            'cart_id' => ['sometimes', 'integer', 'exists:carts,id'],
        ]);

        $cart = $this->resolveCart($request);

        if (! $cart) {
            return response()->json([
                'message' => 'Sepet bulunamadı.',
            ], 404);
        }

        $item = $cart->items()
            ->whereKey($id)
            ->first();

        if (! $item) {
            return response()->json([
                'message' => 'Sepet ürünü bulunamadı.',
            ], 404);
        }

        $item->delete();

        return response()->json([
            'message' => 'Ürün sepetten kaldırıldı.',
        ]);
    }

    private function resolveCart(Request $request, bool $create = false): ?Cart
    {
        $user = $request->user('sanctum');

        if ($user) {
            $cart = Cart::query()
                ->where('user_id', $user->id)
                ->first();

            if ($cart) {
                return $cart;
            }

            if ($create) {
                return Cart::query()->firstOrCreate([
                    'user_id' => $user->id,
                ]);
            }

            return null;
        }

        $cartId = $request->input('cart_id');

        if ($cartId !== null && $cartId !== '') {
            $cart = Cart::query()
                ->when($create, fn ($query) => $query->lockForUpdate())
                ->find($cartId);

            if (! $cart) {
                abort(response()->json([
                    'message' => 'Sepet bulunamadı.',
                ], 404));
            }

            if (! $cart->isGuest()) {
                abort(response()->json([
                    'message' => 'Unauthorized',
                ], 403));
            }

            return $cart;
        }

        if ($create) {
            return Cart::create([
                'user_id' => null,
            ]);
        }

        return null;
    }
}
