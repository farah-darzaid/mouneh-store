<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewOrderNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [30, 120];

    public function __construct(public Order $order)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $order = $this->order;

        $mail = (new MailMessage)
            ->subject("طلب جديد #{$order->tracking_code}")
            ->greeting('وصلك طلب جديد!')
            ->line("الاسم: {$order->customer_name}")
            ->line("الهاتف: {$order->phone}")
            ->line("المنطقة: {$order->area}");

        if ($order->notes) {
            $mail->line("ملاحظات: {$order->notes}");
        }

        foreach ($order->items as $item) {
            $mail->line("{$item->name} × {$item->quantity} = "
                . number_format($item->price * $item->quantity, 2) . ' دينار');
        }

        return $mail
            ->line('التوصيل: ' . ((float) $order->delivery_fee > 0 ? number_format($order->delivery_fee, 2) . ' دينار' : 'مجاني'))
            ->line('المجموع: ' . number_format($order->total, 2) . ' دينار')
            ->action('فتح الطلب بالداشبورد', url("/admin/orders/{$order->id}/edit"))
            ->salutation(' ');
    }
}
