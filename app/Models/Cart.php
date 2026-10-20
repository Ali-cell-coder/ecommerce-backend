<?php

namespace App\Models;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cart extends Model
{
    protected $fillable = [
        'user_id',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    public function isGuest(): bool
    {
        return $this->user_id === null;
    }

    public function claimFor(User $user): void
    {
        $userId = (int) $user->getKey();

        if ($this->user_id !== null && (int) $this->user_id !== $userId) {
            throw new AuthorizationException('Unauthorized');
        }

        if ((int) $this->user_id === $userId) {
            return;
        }

        if (! $this->isGuest()) {
            throw new AuthorizationException('Unauthorized');
        }

        $existingCart = static::query()
            ->where('user_id', $userId)
            ->where('id', '!=', $this->id)
            ->lockForUpdate()
            ->first();

        if (! $existingCart) {
            $this->forceFill(['user_id' => $userId])->save();

            return;
        }

        foreach ($this->items()->lockForUpdate()->get() as $item) {
            $existingItem = $existingCart->items()
                ->where('product_id', $item->product_id)
                ->lockForUpdate()
                ->first();

            if ($existingItem) {
                $existingItem->increment('quantity', $item->quantity);
                $item->delete();
            } else {
                $item->forceFill(['cart_id' => $existingCart->id])->save();
            }
        }

        $this->delete();
    }
}
