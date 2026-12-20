<?php

namespace App\Modules\Product\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = [
        'name',
        'brand',
        'price',
        'old_price',
        'category',
        'gender',
        'image',
        'rating',
        'reviews',
        'is_new',
        'is_sale',
        'colors',
        'sizes',
        'stock',
        'description',
    ];

    protected $casts = [
        'price' => 'integer',
        'old_price' => 'integer',
        'rating' => 'float',
        'reviews' => 'integer',
        'is_new' => 'boolean',
        'is_sale' => 'boolean',
        'colors' => 'array',
        'sizes' => 'array',
        'stock' => 'array',
    ];
}
