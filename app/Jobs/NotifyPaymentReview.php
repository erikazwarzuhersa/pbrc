<?php

namespace App\Jobs;

use App\Models\Order;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class NotifyPaymentReview implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly int $orderId) {}

    public function handle(): void
    {
        $order = Order::find($this->orderId);
        if (! $order || $order->status !== Order::REVIEW) {
            return;
        }

        $recipients = User::query()->where('role', User::ROLE_ADMIN)->whereNull('disabled_at')->pluck('email');
        foreach ($recipients as $email) {
            Mail::raw(
                "Pesanan {$order->order_code} memerlukan tinjauan pembayaran Midtrans. Periksa panel Admin untuk detail dan tindak lanjut.",
                fn ($message) => $message->to($email)->subject('PBRC: pembayaran memerlukan tinjauan'),
            );
        }
    }
}
