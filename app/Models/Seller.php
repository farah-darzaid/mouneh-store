<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Seller extends Model
{
    protected $fillable = [
        'name', 'slug', 'whatsapp', 'description',
        'delivery_fee', 'free_delivery_over', 'min_order', 'accepting_orders',
    ];

    protected $casts = ['accepting_orders' => 'boolean'];

    public function deliveryFeeFor(float $subtotal): float
    {
        if ($this->free_delivery_over !== null && $subtotal >= (float) $this->free_delivery_over) {
            return 0.0;
        }

        return (float) $this->delivery_fee;
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function orderUrl(Product $product): string
    {
        $text = "مرحباً، بدي أطلب: {$product->name} "
            . '(' . number_format($product->price, 2) . ' دينار)';

        return 'https://wa.me/' . $this->whatsapp . '?text=' . rawurlencode($text);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
