<?php

return [
    // الإيميل اللي بيوصله إشعار لما ينعمل طلب جديد (اتركيه فاضي لإيقاف الإشعار)
    'notify_email' => env('ORDER_NOTIFY_EMAIL'),

    // رقم واتساب المتجر لبيانات التجربة (seeder). بنحطه بـ .env عشان ما ينكتب بالكود.
    'seed_whatsapp' => env('SEED_WHATSAPP', '962700000000'),
];
