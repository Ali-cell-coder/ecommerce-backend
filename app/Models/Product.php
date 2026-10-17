<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'sku',
        'price',
        'tax_rate',
        'thumbnail',
        'gallery',
        'stock',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'tax_rate' => 'decimal:2',
        'gallery' => 'array',
        'stock' => 'integer',
    ];
}
