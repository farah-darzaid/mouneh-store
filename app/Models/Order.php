<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Order extends Model
{
    protected $fillable = [
        'seller_id', 'tracking_code', 'customer_name', 'phone', 'area', 'notes', 'delivery_fee', 'total', 'status',
    ];

    protected static function booted(): void
    {
        static::creating(function (Order $order) {
            if (! $order->tracking_code) {
                do {
                    $code = strtoupper(Str::random(8));
                } while (static::where('tracking_code', $code)->exists());

                $order->tracking_code = $code;
            }
        });

        // إلغاء الطلب بيرجّع الكمية للمخزون، وإعادة تفعيله بيخصمها مرة تانية
        static::updated(function (Order $order) {
            if (! $order->wasChanged('status')) {
                return;
            }

            $old = $order->getOriginal('status');
            $cancelled = $order->status === 'cancelled' && $old !== 'cancelled';
            $reopened = $old === 'cancelled' && $order->status !== 'cancelled';

            if (! $cancelled && ! $reopened) {
                return;
            }

            foreach ($order->items as $item) {
                if (! $item->product_id) {
                    continue;
                }

                $query = Product::whereKey($item->product_id)->whereNotNull('stock');

                if ($cancelled) {
                    $query->increment('stock', $item->quantity);
                } else {
                    $query->update(['stock' => DB::raw('GREATEST(stock - ' . (int) $item->quantity . ', 0)')]);
                }
            }
        });
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function trackingUrl(): string
    {
        return route('order.track', ['order' => $this->tracking_code]);
    }

    public function whatsappText(): string
    {
        $lines = [
            "طلب جديد #{$this->tracking_code}",
            "الاسم: {$this->customer_name}",
            "الهاتف: {$this->phone}",
            "المنطقة: {$this->area}",
        ];

        if ($this->notes) {
            $lines[] = "ملاحظات: {$this->notes}";
        }

        $lines[] = '';
        $lines[] = 'المنتجات:';

        foreach ($this->items as $item) {
            $lines[] = "- {$item->name} × {$item->quantity} = "
                . number_format($item->price * $item->quantity, 2) . ' دينار';
        }

        $lines[] = '';
        $lines[] = 'التوصيل: ' . ((float) $this->delivery_fee > 0 ? number_format($this->delivery_fee, 2) . ' دينار' : 'مجاني');
        $lines[] = 'المجموع: ' . number_format($this->total, 2) . ' دينار';
        $lines[] = '';
        $lines[] = 'تتبع الطلب: ' . $this->trackingUrl();

        return implode("\n", $lines);
    }

    public function whatsappUrl(): string
    {
        return 'https://wa.me/' . $this->seller->whatsapp . '?text=' . rawurlencode($this->whatsappText());
    }
}
