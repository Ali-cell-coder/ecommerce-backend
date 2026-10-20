<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CartResource extends JsonResource
{
    public static $wrap = null;

    public function toArray(Request $request): array
    {
        $items = $this->items;

        return [
            'items' => CartItemResource::collection($items),
            'total' => $items->sum(function ($item) {
                return (float) $item->product->price * $item->quantity;
            }),
        ];
    }
}
