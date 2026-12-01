<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Seller;
use App\Notifications\NewOrderNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function store(Request $request, Seller $seller)
    {
        if (! $seller->accepting_orders) {
            return back()
                ->withErrors(['items' => 'الطلبات متوقفة مؤقتاً. جربوا لاحقاً.'])
                ->withInput();
        }

        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:30'],
            'area' => ['required', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'string'],
        ], [
            'customer_name.required' => 'الاسم مطلوب.',
            'phone.required' => 'رقم الهاتف مطلوب.',
            'area.required' => 'المنطقة مطلوبة.',
            'items.required' => 'السلة فاضية.',
        ]);

        $items = json_decode($data['items'], true);

        Validator::make(['items' => $items], [
            'items' => ['required', 'array', 'min:1', 'max:30'],
            'items.*.id' => ['required', 'integer'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:50'],
        ], [
            'items.required' => 'السلة فاضية.',
        ])->validate();

        // الكميات حسب المنتج، والأسعار بتنقرا من الداتابيس مش من المتصفح
        $qtyById = collect($items)
            ->groupBy('id')
            ->map(fn ($group) => min(50, (int) $group->sum('qty')));

        $products = $seller->products()
            ->where('is_available', true)
            ->whereIn('id', $qtyById->keys())
            ->get();

        if ($products->isEmpty()) {
            return back()
                ->withErrors(['items' => 'المنتجات اللي بالسلة مش متوفرة حالياً.'])
                ->withInput();
        }

        $subtotal = $products->sum(fn ($p) => (float) $p->price * $qtyById[$p->id]);

        if ($subtotal < (float) $seller->min_order) {
            return back()
                ->withErrors(['items' => 'الحد الأدنى للطلب ' . number_format($seller->min_order, 2) . ' دينار.'])
                ->withInput();
        }

        $deliveryFee = $seller->deliveryFeeFor($subtotal);

        $order = DB::transaction(function () use ($seller, $data, $products, $qtyById, $deliveryFee) {
            $total = 0;
            $rows = [];

            $locked = $seller->products()
                ->whereIn('id', $products->pluck('id'))
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($products as $product) {
                $fresh = $locked[$product->id] ?? null;
                $wanted = $qtyById[$product->id];

                if (! $fresh || ! $fresh->is_available || ($fresh->stock !== null && $fresh->stock < $wanted)) {
                    throw ValidationException::withMessages([
                        'items' => "الكمية المتوفرة من \"{$product->name}\" مش كافية. عدّلوا الكمية وجربوا مرة تانية.",
                    ]);
                }

                if ($fresh->stock !== null) {
                    $fresh->decrement('stock', $wanted);
                }
            }

            foreach ($products as $product) {
                $qty = $qtyById[$product->id];
                $total += (float) $product->price * $qty;
                $rows[] = [
                    'product_id' => $product->id,
                    'name' => $product->name,
                    'price' => $product->price,
                    'quantity' => $qty,
                ];
            }

            $order = $seller->orders()->create([
                'customer_name' => $data['customer_name'],
                'phone' => $data['phone'],
                'area' => $data['area'],
                'notes' => $data['notes'] ?? null,
                'delivery_fee' => $deliveryFee,
                'total' => round($total + $deliveryFee, 2),
            ]);

            $order->items()->createMany($rows);

            return $order;
        });

        if ($email = config('shop.notify_email')) {
            try {
                Notification::route('mail', $email)
                    ->notify(new NewOrderNotification($order->loadMissing('items')));
            } catch (\Throwable $e) {
                // فشل الإيميل ما لازم يخرب الطلب
                report($e);
            }
        }

        return redirect()->to(URL::signedRoute('order.done', [
            'seller' => $seller->slug,
            'order' => $order->id,
        ]));
    }

    public function done(Seller $seller, Order $order)
    {
        abort_unless($order->seller_id === $seller->id, 404);

        $order->load('items', 'seller');

        return view('order-done', compact('seller', 'order'));
    }

    public function track(Order $order)
    {
        $order->load('items', 'seller');

        return view('order-track', compact('order'));
    }
}
