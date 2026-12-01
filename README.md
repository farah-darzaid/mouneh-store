# Mouneh (مونة) — Online Store with Order Tracking

A small, production-minded e-commerce site for a home-products shop in Amman, Jordan.
Customers browse a mobile-first Arabic (RTL) storefront, fill a cart and place an order;
the owner manages products, stock and orders from an admin panel and gets an email for every new order.

> Built with Laravel 13, Filament 5, MySQL and Docker (Laravel Sail).

## Screenshots

| Storefront | Cart & checkout |
| --- | --- |
| ![Storefront](docs/screenshots/storefront.png) | ![Cart](docs/screenshots/cart.png) |

| Order tracking | Admin — orders |
| --- | --- |
| ![Tracking](docs/screenshots/tracking.png) | ![Admin orders](docs/screenshots/admin-orders.png) |

## Features

**Storefront**
- Responsive RTL Arabic UI, product cards with images, sticky mobile cart bar
- Cart kept in the browser (Alpine.js + `localStorage`), quantity controls
- Checkout form (name, phone, area, notes) — no account needed
- "Sold out" and "only N left" states; cart quantity is capped by available stock
- Open Graph meta tags so shared links render a proper preview card

**Orders**
- Order is saved to the database on submit, then the customer lands on a confirmation page
- Unguessable tracking code and a public tracking page (received → preparing → delivered / cancelled)
- Optional WhatsApp deep link (`wa.me`) with a pre-filled order summary, plus a one-tap direct order per product
- Email notification to the owner, sent through a queue so checkout stays fast

**Store rules (all configurable from the admin panel)**
- Flat delivery fee, optional free delivery above a threshold, minimum order value
- "Pause orders" switch (storefront shows a banner and disables checkout)
- Per-product stock (empty = unlimited, 0 = sold out)

**Admin panel (Filament 5)**
- Store settings, products with image upload and editing, orders list with inline status change
- Badge with the number of new orders, auto-refresh of the orders table

## Engineering notes

- **Prices are never trusted from the browser.** The client sends only product IDs and quantities; totals, delivery fee and minimum order are computed on the server from the database.
- **Stock is race-safe.** Checkout runs in a transaction with row locks (`lockForUpdate`), so two customers cannot buy the last item at the same time. Cancelling an order returns the stock; re-opening it takes it again.
- **Tracking links use a random code** instead of the sequential order ID, so other customers' orders cannot be guessed. The confirmation page uses a signed URL.
- **Notifications are queued** (`ShouldQueue`) with retries and back-off; a mail failure never breaks an order.
- **Rate limiting** on the order and tracking endpoints.
- The data model has a `sellers` table (a store with its own WhatsApp number and rules), which keeps the door open for multiple stores; the UI is currently single-store.

## Tech stack

Laravel 13 · PHP 8.3+ · Filament 5 · MySQL 8.4 · Alpine.js 3 · Tailwind CSS · Docker (Laravel Sail) · Database queue

## Getting started

Requirements: Docker Desktop, PHP 8.3+ and Composer (only for the first `composer install`).

```bash
git clone <your-repo-url> mouneh && cd mouneh
composer install
cp .env.example .env

./vendor/bin/sail up -d
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate --seed
./vendor/bin/sail artisan storage:link
./vendor/bin/sail artisan make:filament-user      # admin account
./vendor/bin/sail artisan queue:work              # keep running: sends order emails
```

- Store: <http://localhost/s/mouneh>
- Admin: <http://localhost/admin>

### Configuration (`.env`)

| Variable | Purpose |
| --- | --- |
| `SEED_WHATSAPP` | Store WhatsApp number in international format, no `+` (e.g. `9627XXXXXXXX`) |
| `ORDER_NOTIFY_EMAIL` | Where new-order emails are sent (leave empty to disable) |
| `MAIL_*` | SMTP settings. Default `log` driver writes emails to `storage/logs` |

## Roadmap

- [ ] Automated tests for checkout, stock and tracking (PHPUnit / Pest) + CI
- [ ] Build assets with Vite instead of the Tailwind CDN
- [ ] Deployment guide (VPS + Supervisor for the queue worker)
- [ ] Sales dashboard and "message the customer" shortcut

---

## ملخص بالعربي

**مونة** متجر إلكتروني لمنتجات بلدية داخل عمّان. الزبون بيتصفح المنتجات ويضيف للسلة ويرسل الطلب بدون حساب، وبيحصل على رقم ورابط لمتابعة حالة طلبه. صاحبة المتجر بتدير المنتجات والكميات والطلبات من لوحة تحكم (Filament)، وبيوصلها إيميل مع كل طلب جديد. فيه رسوم توصيل ثابتة وحد أدنى للطلب وزر لإيقاف الطلبات مؤقتاً، والأسعار والكميات بتنحسب وبتنتحقق بالسيرفر مش بالمتصفح.
