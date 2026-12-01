<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>تم استلام طلبك - {{ $seller->name }}</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 text-gray-800">
    <main class="max-w-md mx-auto px-4 py-10">
        <div class="bg-white rounded-2xl shadow-sm p-6 text-center">
            <img src="{{ asset('images/logo.png') }}" alt="{{ $seller->name }}" class="h-16 mx-auto">
            <h1 class="mt-3 text-xl font-bold">وصلنا طلبك رقم {{ $order->tracking_code }}</h1>
            <p class="mt-2 text-gray-600">
                شكراً لطلبك! تم استلامه وبدأنا نراجعه. إذا احتجنا أي توضيح رح نتواصل معك على الرقم اللي كتبته.
            </p>

            <a href="{{ $order->trackingUrl() }}"
               class="mt-5 block bg-green-600 hover:bg-green-700 text-white rounded-xl py-3 font-semibold">
                متابعة حالة الطلب
            </a>
        </div>

        <div class="bg-white rounded-2xl shadow-sm p-6 mt-4">
            <h2 class="font-semibold mb-3">ملخص الطلب</h2>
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

        <div class="bg-white rounded-2xl shadow-sm p-6 mt-4 text-sm">
            <p class="font-semibold">رابط متابعة الطلب</p>
            <p class="text-gray-500 mt-1">من هالرابط بتعرف حالة الطلب (تم الاستلام، قيد التجهيز، تم التوصيل):</p>
            <a href="{{ $order->trackingUrl() }}" class="block mt-2 text-green-700 break-all underline">{{ $order->trackingUrl() }}</a>
        </div>

        <a href="{{ $order->whatsappUrl() }}" target="_blank" rel="noopener"
           class="block text-center mt-4 text-sm text-gray-600 underline">
            لإرسال نسخة من الطلب على واتساب (اختياري)
        </a>

        <a href="{{ route('catalog.show', $seller->slug) }}"
           class="block text-center mt-6 text-green-700 text-sm">← العودة للمتجر</a>
    </main>

    <script>
        try { localStorage.removeItem('cart-{{ $seller->slug }}'); } catch (e) {}
    </script>
</body>
</html>
