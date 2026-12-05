<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrderRequest;
use App\Http\Resources\OrderDetailResource;
use App\Http\Resources\OrderResource;
use App\Models\Address;
use App\Models\Cart;
use App\Models\District;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $orders = $request->user()
            ->orders()
            ->withCount('items')
            ->latest()
            ->paginate(10);

        return OrderResource::collection($orders);
    }

    public function show(Request $request, int $id)
    {
        $order = $request->user()
            ->orders()
            ->with('items')
            ->findOrFail($id);

        return new OrderDetailResource($order);
    }

    public function store(StoreOrderRequest $request)
    {
        $user = $request->user();

        $order = DB::transaction(function () use ($request, $user) {
            $cart = Cart::query()
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if (! $cart) {
                throw ValidationException::withMessages([
                    'cart' => ['Sepet boş.'],
                ]);
            }

            $cartItems = $cart->items()
                ->orderBy('product_id')
                ->lockForUpdate()
                ->get();

            if ($cartItems->isEmpty()) {
                throw ValidationException::withMessages([
                    'cart' => ['Sepet boş.'],
                ]);
            }

            $addressSnapshot = $this->resolveAddressSnapshot($request, $user->id);

            $orderSubtotal = 0;
            $orderTaxTotal = 0;
            $orderTotal = 0;
            $lineItems = [];

            foreach ($cartItems as $cartItem) {
                $product = Product::query()
                    ->whereKey($cartItem->product_id)
                    ->lockForUpdate()
                    ->first();

                if (! $product) {
                    throw ValidationException::withMessages([
                        'cart' => ['Sepetteki ürünlerden biri artık mevcut değil.'],
                    ]);
                }

                if ($product->stock < $cartItem->quantity) {
                    throw ValidationException::withMessages([
                        'quantity' => [
                            "Yeterli stok yok. Ürün: {$product->name}, mevcut stok: {$product->stock}.",
                        ],
                    ]);
                }

                $unitPrice = round((float) $product->price, 2);
                $taxRate = round((float) $product->tax_rate, 2);
                $subtotal = round($unitPrice * $cartItem->quantity, 2);
                $taxTotal = round($subtotal * ($taxRate / 100), 2);
                $total = round($subtotal + $taxTotal, 2);

                $lineItems[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'quantity' => $cartItem->quantity,
                    'unit_price' => $unitPrice,
                    'tax_rate' => $taxRate,
                    'subtotal' => $subtotal,
                    'tax_total' => $taxTotal,
                    'total' => $total,
                ];

                $orderSubtotal += $subtotal;
                $orderTaxTotal += $taxTotal;
                $orderTotal += $total;

                $product->decrement('stock', $cartItem->quantity);
            }

            $order = $user->orders()->create([
                'order_number' => $this->generateOrderNumber(),
                'status' => 'pending',
                'subtotal' => round($orderSubtotal, 2),
                'tax_total' => round($orderTaxTotal, 2),
                'total' => round($orderTotal, 2),
                'address_name' => $addressSnapshot['address_name'],
                'address_type' => $addressSnapshot['address_type'],
                'city_name' => $addressSnapshot['city_name'],
                'district_name' => $addressSnapshot['district_name'],
                'delivery_address' => $addressSnapshot['delivery_address'],
            ]);

            $order->items()->createMany($lineItems);

            $cart->items()->delete();

            return $order->load('items');
        });

        return response()->json([
            'message' => 'Sipariş oluşturuldu.',
            'order' => $order,
        ], 201);
    }

    private function resolveAddressSnapshot(StoreOrderRequest $request, int $userId): array
    {
        if ($request->filled('address_id')) {
            $address = Address::query()
                ->where('user_id', $userId)
                ->whereKey($request->integer('address_id'))
                ->with('district.city')
                ->firstOrFail();

            return [
                'address_name' => $address->address_name,
                'address_type' => $address->address_type,
                'city_name' => $address->district->city->name,
                'district_name' => $address->district->name,
                'delivery_address' => $address->address,
            ];
        }

        $district = District::query()
            ->with('city')
            ->findOrFail($request->integer('district_id'));

        return [
            'address_name' => $request->string('address_name')->toString(),
            'address_type' => $request->string('address_type')->toString(),
            'city_name' => $district->city->name,
            'district_name' => $district->name,
            'delivery_address' => $request->string('address')->toString(),
        ];
    }

    private function generateOrderNumber(): string
    {
        do {
            $orderNumber = 'ORD-'.strtoupper(Str::random(12));
        } while (Order::query()->where('order_number', $orderNumber)->exists());

        return $orderNumber;
    }
}
