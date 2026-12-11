<?php

namespace App\Console\Commands;

use App\Http\Controllers\MidtransWebhookController;
use App\Models\Order;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Midtrans\Config as MidtransConfig;
use Midtrans\Transaction;
use Throwable;

#[Signature('orders:reconcile')]
#[Description('Check pending Midtrans payments at least ten minutes old and safely process current gateway status.')]
class ReconcilePendingOrders extends Command
{
    public function handle(): int
    {
        if (! config('services.midtrans.server_key')) {
            $this->warn('Midtrans is not configured; pending orders stay unchanged.');

            return self::SUCCESS;
        }

        $serverKey = (string) config('services.midtrans.server_key');
        $signatureKey = (string) (config('services.midtrans.signature_key') ?: $serverKey);
        MidtransConfig::$serverKey = $serverKey;
        MidtransConfig::$isProduction = (bool) config('services.midtrans.production');
        $checked = 0;

        Order::query()->where('status', Order::PENDING)
            ->where('created_at', '<=', now()->subMinutes(10))
            ->orderBy('id')->chunkById(100, function ($orders) use (&$checked, $signatureKey): void {
                foreach ($orders as $order) {
                    try {
                        $status = Transaction::status($order->order_code);
                        $payload = (array) $status;
                        $payload['order_id'] = $order->order_code;
                        $payload['gross_amount'] ??= number_format($order->total_amount, 2, '.', '');
                        $payload['status_code'] ??= '200';
                        $payload['signature_key'] = hash('sha512', $payload['order_id'].$payload['status_code'].$payload['gross_amount'].$signatureKey);
                        $request = Request::create('/webhook/midtrans', 'POST', [], [], [], ['CONTENT_TYPE' => 'application/json'], json_encode($payload, JSON_THROW_ON_ERROR));
                        app(MidtransWebhookController::class)->handle($request);
                        $checked++;
                    } catch (Throwable $exception) {
                        if ((int) $exception->getCode() !== 404) {
                            report($exception);
                        }
                    }
                }
            });

        DB::table('system_heartbeats')->updateOrInsert(
            ['name' => 'payment-reconciliation'],
            ['last_seen_at' => now()],
        );
        $this->info("Reconciled {$checked} pending order(s).");

        return self::SUCCESS;
    }
}
