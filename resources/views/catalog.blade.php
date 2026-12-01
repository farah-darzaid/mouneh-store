@php
    $ogImage = $products->first(fn ($p) => $p->image_url)?->image_url ?? asset('images/logo.png');
    $ogDescription = $seller->description ?: $seller->name;
@endphp
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $seller->name }}</title>
    <meta name="description" content="{{ $ogDescription }}">
    <meta name="theme-color" content="#555e2a">

    {{-- بطاقة المشاركة (واتساب / انستغرام / فيسبوك) --}}
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ $seller->name }}">
    <meta property="og:description" content="{{ $ogDescription }}">
    <meta property="og:image" content="{{ $ogImage }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta name="twitter:card" content="summary_large_image">

    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800&display=swap" rel="stylesheet">

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Tajawal', 'sans-serif'] },
                    colors: {
                        olive: {
                            50: '#f6f7ee', 100: '#eceedb', 200: '#d9deb4', 300: '#bfc888',
                            400: '#a2ae5c', 500: '#86933f', 600: '#6b7731', 700: '#555e2a',
                            800: '#464d26', 900: '#3c4122',
                        },
                        gold: '#a8942f',
                    },
                },
            },
        };
    </script>
    <style>
        [x-cloak] { display: none !important; }
        html { scroll-behavior: smooth; }
    </style>
    <script>
        function cart(slug, openOnLoad, cfg) {
            const KEY = 'cart-' + slug;
            return {
                items: [],
                open: openOnLoad,
                toast: false,
                toastMsg: '',
                cfg: cfg,
                accepting: cfg.accepting,
                init() {
                    try { this.items = JSON.parse(localStorage.getItem(KEY)) || []; } catch (e) { this.items = []; }
                },
                save() {
                    try { localStorage.setItem(KEY, JSON.stringify(this.items)); } catch (e) {}
                },
                notify(msg) {
                    this.toastMsg = msg;
                    this.toast = true;
                    setTimeout(() => this.toast = false, 1500);
                },
                maxFor(stock) {
                    return (stock === null || stock === undefined) ? 50 : Math.min(50, stock);
                },
                add(p) {
                    const max = this.maxFor(p.stock);
                    const found = this.items.find(i => i.id === p.id);
                    if (found) {
                        if (found.qty >= max) { this.notify('وصلتي للكمية المتوفرة'); return; }
                        found.qty++;
                        found.stock = p.stock ?? null;
                    } else {
                        if (max < 1) { return; }
                        this.items.push({ id: p.id, name: p.name, price: p.price, qty: 1, stock: p.stock ?? null });
                    }
                    this.save();
                    this.notify('تمت الإضافة للسلة');
                },
                inc(i) {
                    if (i.qty < this.maxFor(i.stock)) { i.qty++; this.save(); }
                    else { this.notify('وصلتي للكمية المتوفرة'); }
                },
                dec(i) {
                    if (i.qty > 1) { i.qty--; } else { this.items = this.items.filter(x => x.id !== i.id); }
                    this.save();
                },
                remove(i) { this.items = this.items.filter(x => x.id !== i.id); this.save(); },
                get count() { return this.items.reduce((s, i) => s + i.qty, 0); },
                get total() { return this.items.reduce((s, i) => s + i.qty * i.price, 0); },
                get fee() { return (cfg.freeOver !== null && this.total >= cfg.freeOver) ? 0 : cfg.fee; },
                get grand() { return this.total + this.fee; },
                get belowMin() { return this.total < cfg.minOrder; },
                get payload() { return JSON.stringify(this.items.map(i => ({ id: i.id, qty: i.qty }))); },
            };
        }
    </script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.9/dist/cdn.min.js"></script>
</head>
<body class="font-sans bg-[#faf8f2] text-gray-800 pb-24 md:pb-0"
      x-data="cart('{{ $seller->slug }}', {{ $errors->any() ? 'true' : 'false' }}, {{ Js::from(['fee' => (float) $seller->delivery_fee, 'freeOver' => $seller->free_delivery_over !== null ? (float) $seller->free_delivery_over : null, 'minOrder' => (float) $seller->min_order, 'accepting' => (bool) $seller->accepting_orders]) }})">

    {{-- الهيدر --}}
    <header class="bg-white/90 backdrop-blur border-b border-olive-100 sticky top-0 z-30">
        <div class="max-w-5xl mx-auto px-4 py-3 flex items-center justify-between gap-3">
            <a href="{{ route('catalog.show', $seller->slug) }}" class="flex items-center gap-2">
                <img src="{{ asset('images/logo.png') }}" alt="{{ $seller->name }}" class="h-10 w-auto">
                <span class="text-xl font-extrabold text-olive-800">{{ $seller->name }}</span>
            </a>
            <button type="button" @click="open = true"
                    class="shrink-0 bg-olive-700 hover:bg-olive-800 text-white rounded-full px-5 py-2 text-sm font-bold transition">
                السلة
                <span x-show="count > 0" x-cloak x-text="'(' + count + ')'"></span>
            </button>
        </div>
    </header>

    @unless($seller->accepting_orders)
        <div class="bg-amber-100 text-amber-900 text-center text-sm py-2 px-4">
            الطلبات متوقفة مؤقتاً. بنرجع نستقبل طلباتكم قريباً.
        </div>
    @endunless

    {{-- الواجهة الرئيسية --}}
    <section class="bg-gradient-to-b from-olive-50 to-[#faf8f2]">
        <div class="max-w-5xl mx-auto px-4 pt-10 pb-8 text-center">
            <img src="{{ asset('images/logo.png') }}" alt="" class="h-28 w-auto mx-auto">
            <h1 class="mt-4 text-3xl md:text-4xl font-extrabold text-olive-800">{{ $seller->name }}</h1>
            @if($seller->description)
                <p class="mt-2 text-olive-700/80 text-lg">{{ $seller->description }}</p>
            @endif

            <a href="#products"
               class="inline-block mt-6 bg-olive-700 hover:bg-olive-800 text-white rounded-full px-7 py-3 font-bold transition">
                عرض المنتجات
            </a>

            <div class="mt-8 grid grid-cols-1 sm:grid-cols-3 gap-3 text-sm text-olive-800">
                <div class="bg-white/70 rounded-xl border border-olive-100 py-3 px-4">🚚 توصيل داخل عمّان</div>
                <div class="bg-white/70 rounded-xl border border-olive-100 py-3 px-4">💬 تواصل مباشر عبر واتساب</div>
                <div class="bg-white/70 rounded-xl border border-olive-100 py-3 px-4">🔎 متابعة حالة الطلب</div>
            </div>
        </div>
    </section>

    {{-- المنتجات --}}
    <main id="products" class="max-w-5xl mx-auto px-4 py-8 scroll-mt-20">
        <h2 class="text-2xl font-extrabold text-olive-800 mb-5">منتجاتنا</h2>

        @forelse($products as $product)
            @if($loop->first)
                <div class="grid grid-cols-2 md:grid-cols-3 gap-4 md:gap-6">
            @endif

            <div class="bg-white rounded-2xl border border-olive-100 shadow-sm hover:shadow-md transition overflow-hidden flex flex-col">
                <div class="relative">
                @if($product->image_url)
                    <img src="{{ $product->image_url }}" alt="{{ $product->name }}" loading="lazy"
                         class="w-full aspect-square object-cover">
                @else
                    <div class="w-full aspect-square bg-olive-50 flex items-center justify-center text-olive-300 text-4xl">🌿</div>
                @endif
                @if($product->isSoldOut())
                    <div class="absolute inset-0 bg-white/60 flex items-center justify-center">
                        <span class="bg-gray-900 text-white text-sm font-bold rounded-full px-4 py-1">نفدت الكمية</span>
                    </div>
                @endif
                </div>

                <div class="p-3 md:p-4 flex flex-col flex-1">
                    <h3 class="font-bold text-base md:text-lg text-gray-900">{{ $product->name }}</h3>
                    @if($product->description)
                        <p class="text-sm text-gray-500 mt-1 line-clamp-2">{{ $product->description }}</p>
                    @endif
                    <p class="mt-2 text-lg md:text-xl font-extrabold text-olive-700">
                        {{ number_format($product->price, 2) }} <span class="text-sm font-bold">دينار</span>
                    </p>
                    @if($product->stock !== null && $product->stock > 0 && $product->stock <= 5)
                        <p class="text-xs text-amber-700 mt-1">باقي {{ $product->stock }} فقط</p>
                    @endif

                    <div class="mt-auto pt-3">
                        @if($product->isSoldOut())
                            <button type="button" disabled
                                    class="block w-full text-center bg-gray-200 text-gray-500 rounded-xl py-2.5 text-sm font-bold cursor-not-allowed">
                                نفدت الكمية
                            </button>
                        @else
                            <button type="button"
                                    @click="add({{ Js::from(['id' => $product->id, 'name' => $product->name, 'price' => (float) $product->price, 'stock' => $product->stock]) }})"
                                    :disabled="!accepting"
                                    class="block w-full text-center bg-olive-700 hover:bg-olive-800 active:scale-95 text-white rounded-xl py-2.5 text-sm font-bold transition disabled:opacity-50 disabled:cursor-not-allowed">
                                أضف للسلة
                            </button>
                            <a href="{{ $seller->orderUrl($product) }}" target="_blank" rel="noopener"
                               class="block text-center mt-2 text-xs text-olive-700 underline underline-offset-2">
                                أو اطلب مباشرة عبر واتساب
                            </a>
                        @endif
                    </div>
                </div>
            </div>

            @if($loop->last)
                </div>
            @endif
        @empty
            <p class="text-center text-gray-500 py-12">ما في منتجات حالياً.</p>
        @endforelse
    </main>

    {{-- الفوتر --}}
    <footer class="border-t border-olive-100 bg-white mt-8">
        <div class="max-w-5xl mx-auto px-4 py-8 text-center">
            <img src="{{ asset('images/logo.png') }}" alt="" class="h-12 w-auto mx-auto">
            <p class="mt-2 font-bold text-olive-800">{{ $seller->name }}</p>
            <a href="https://wa.me/{{ $seller->whatsapp }}" target="_blank" rel="noopener"
               class="inline-block mt-4 border border-olive-700 text-olive-700 hover:bg-olive-700 hover:text-white rounded-full px-6 py-2 text-sm font-bold transition">
                تواصل معنا عبر واتساب
            </a>
        </div>
    </footer>

    {{-- شريط السلة السفلي للموبايل --}}
    <div x-show="count > 0 && !open" x-cloak
         class="md:hidden fixed bottom-0 inset-x-0 z-30 p-3 bg-white/95 backdrop-blur border-t border-olive-100">
        <button type="button" @click="open = true"
                class="w-full bg-olive-700 text-white rounded-xl py-3 font-bold flex items-center justify-between px-5">
            <span x-text="'عرض السلة (' + count + ')'"></span>
            <span x-text="grand.toFixed(2) + ' دينار'"></span>
        </button>
    </div>

    {{-- رسالة "تمت الإضافة" --}}
    <div x-show="toast" x-cloak
         class="fixed bottom-24 md:bottom-6 left-1/2 -translate-x-1/2 bg-gray-900 text-white text-sm rounded-full px-4 py-2 z-50">
        <span x-text="toastMsg"></span>
    </div>

    {{-- السلة --}}
    <div x-show="open" x-cloak class="fixed inset-0 z-40" @keydown.escape.window="open = false">
        <div class="absolute inset-0 bg-black/40" @click="open = false"></div>

        <div class="absolute inset-y-0 left-0 w-full max-w-md bg-white shadow-xl flex flex-col">
            <div class="flex items-center justify-between px-4 py-3 border-b">
                <h2 class="font-extrabold text-olive-800">سلة المشتريات</h2>
                <button type="button" @click="open = false" class="text-2xl leading-none px-2">&times;</button>
            </div>

            <div class="flex-1 overflow-y-auto px-4 py-3">
                <p x-show="items.length === 0" class="text-center text-gray-500 py-10">السلة فاضية.</p>

                <ul class="divide-y">
                    <template x-for="i in items" :key="i.id">
                        <li class="py-3 flex items-center justify-between gap-2">
                            <div>
                                <p class="font-bold text-sm" x-text="i.name"></p>
                                <p class="text-xs text-gray-500" x-text="(i.price * i.qty).toFixed(2) + ' دينار'"></p>
                            </div>
                            <div class="flex items-center gap-2">
                                <button type="button" @click="dec(i)" class="w-8 h-8 rounded-full border text-lg leading-none">−</button>
                                <span class="w-6 text-center text-sm" x-text="i.qty"></span>
                                <button type="button" @click="inc(i)" class="w-8 h-8 rounded-full border text-lg leading-none">+</button>
                            </div>
                        </li>
                    </template>
                </ul>

                <form x-show="items.length > 0" method="POST"
                      action="{{ route('order.store', $seller->slug) }}" class="mt-4 space-y-3">
                    @csrf
                    <input type="hidden" name="items" :value="payload">

                    @if($errors->any())
                        <div class="bg-red-50 text-red-700 text-sm rounded-lg p-3">
                            @foreach($errors->all() as $error)
                                <p>{{ $error }}</p>
                            @endforeach
                        </div>
                    @endif

                    <input name="customer_name" value="{{ old('customer_name') }}" required maxlength="100"
                           placeholder="الاسم" class="w-full border rounded-lg px-3 py-2 text-sm">
                    <input name="phone" value="{{ old('phone') }}" required maxlength="30" inputmode="tel"
                           placeholder="رقم الهاتف" class="w-full border rounded-lg px-3 py-2 text-sm">
                    <input name="area" value="{{ old('area') }}" required maxlength="100"
                           placeholder="المنطقة / العنوان" class="w-full border rounded-lg px-3 py-2 text-sm">
                    <textarea name="notes" rows="2" maxlength="500" placeholder="ملاحظات (اختياري)"
                              class="w-full border rounded-lg px-3 py-2 text-sm">{{ old('notes') }}</textarea>

                    <div class="pt-2 space-y-1 text-sm">
                        <div class="flex justify-between text-gray-600">
                            <span>المنتجات</span>
                            <span x-text="total.toFixed(2) + ' دينار'"></span>
                        </div>
                        <div class="flex justify-between text-gray-600">
                            <span>التوصيل (داخل عمّان)</span>
                            <span x-text="fee > 0 ? fee.toFixed(2) + ' دينار' : 'مجاني'"></span>
                        </div>
                        <p x-show="cfg.freeOver !== null && fee > 0" x-cloak class="text-xs text-olive-700"
                           x-text="'التوصيل مجاني للطلبات من ' + cfg.freeOver.toFixed(2) + ' دينار'"></p>
                        <div class="flex justify-between font-extrabold text-base pt-1">
                            <span>المجموع</span>
                            <span x-text="grand.toFixed(2) + ' دينار'"></span>
                        </div>
                    </div>

                    <p x-show="belowMin" x-cloak class="text-sm text-red-600"
                       x-text="'الحد الأدنى للطلب ' + cfg.minOrder.toFixed(2) + ' دينار'"></p>

                    <button type="submit" :disabled="belowMin || !accepting"
                            class="w-full bg-olive-700 hover:bg-olive-800 text-white rounded-xl py-3 font-bold disabled:opacity-50 disabled:cursor-not-allowed">
                        إرسال الطلب
                    </button>
                    <p class="text-xs text-gray-500 text-center">
                        بعد الإرسال بتوصلك صفحة فيها رقم الطلب ورابط لمتابعة حالته.
                    </p>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
