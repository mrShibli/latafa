<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Setting;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class OrderNotifier
{
    public static function send(Order $order, string $templateKey = 'notify_order_placed'): void
    {
        $template = (string) Setting::getValue('notifications', $templateKey, '');
        if ($template === '') {
            return;
        }

        $body = str_replace(
            ['{{order_number}}', '{{customer_name}}', '{{total}}', '{{status}}'],
            [$order->number, $order->customer_name, (string) $order->total_bdt, $order->status],
            $template
        );

        $to = $order->email;
        if ($to) {
            try {
                Mail::raw($body, function ($message) use ($to, $order) {
                    $message->to($to)->subject('Latafa order '.$order->number);
                });
            } catch (\Throwable $e) {
                Log::warning('Order email failed', ['order' => $order->number, 'error' => $e->getMessage()]);
            }
        }

        Log::info('Order notification', [
            'order' => $order->number,
            'phone' => $order->phone,
            'template' => $templateKey,
            'body' => $body,
        ]);
    }
}
