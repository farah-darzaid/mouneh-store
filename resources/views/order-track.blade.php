<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>تتبع الطلب #{{ $order->tracking_code }}</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 text-gray-800">
@php
    $steps = [
        'new' => ['تم استلام الطلب', 'وصلنا طلبك وعم نراجعه.'],
        'preparing' => ['قيد التجهيز', 'عم نجهّز طلبك.'],
        'delivered' => ['تم التوصيل', 'بالهنا والشفا!'],
    ];
    $keys = array_keys($steps);
    $current = array_search($order->status, $keys, true);
@endphp
    <main class="max-w-md mx-auto px-4 py-10">
        <div class="bg-white rounded-2xl shadow-sm p-6">
            <div class="flex items-center gap-2">
                <img src="{{ asset('images/logo.png') }}" alt="" class="h-8 w-auto">
                <p class="text-sm text-gray-500">{{ $order->seller->name }}</p>
            </div>
            <h1 class="text-xl font-bold mt-1">طلب رقم {{ $order->tracking_code }}</h1>
            <p class="text-xs text-gray-500 mt-1">{{ $order->created_at->format('Y-m-d H:i') }}</p>

            @if($order->status === 'cancelled')
                <div class="mt-5 bg-red-50 text-red-700 rounded-xl p-4 text-sm">
                    تم إلغاء هذا الطلب. للاستفسار يمكنكم التواصل معنا عبر واتساب.
                </div>
            @else
                <ol class="mt-6 space-y-5">
                    @foreach($steps as $key => [$title, $hint])
                        @php $done = $current !== false && array_search($key, $keys, true) <= $current; @endphp
                        <li class="flex items-start gap-3">
                            <span class="mt-0.5 w-6 h-6 rounded-full flex items-center justify-center text-xs
                                {{ $done ? 'bg-green-600 text-white' : 'bg-gray-200 text-gray-400' }}">
                                {{ $done ? '✓' : '' }}
                            </span>
                            <div class="{{ $done ? '' : 'text-gray-400' }}">
                                <p class="font-semibold">{{ $title }}</p>
                                @if($key === $order->status)
                                    <p class="text-sm text-gray-500">{{ $hint }}</p>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ol>
            @endif
        </div>

        <div class="bg-white rounded-2xl shadow-sm p-6 mt-4">
            <h2 class="font-semibold mb-3">تفاصيل الطلب</h2>
            <ul class="divide-y">
                @foreach($order->items as $item)
                    <li class="py-2 flex justify-between text-sm">
                        <span>{{ $item->name }} × {{ $item->quantity }}</span>
                        <span>{{ number_format($item->price * $item->quantity, 2) }} دينار</span>
                    </li>
                @endforeach
            </ul>
            <p class="mt-3 flex justify-between text-sm text-gray-600">
                <span>التوصيل</span>
                <span>{{ (float) $order->delivery_fee > 0 ? number_format($order->delivery_fee, 2) . ' دينار' : 'مجاني' }}</span>
            </p>
            <p class="mt-2 flex justify-between font-bold">
                <span>المجموع</span>
                <span>{{ number_format($order->total, 2) }} دينار</span>
            </p>
        </div>

        <a href="https://wa.me/{{ $order->seller->whatsapp }}" target="_blank" rel="noopener"
           class="block text-center mt-6 text-green-700 text-sm">للاستفسار: تواصل معنا على واتساب</a>
    </main>
</body>
</html>
