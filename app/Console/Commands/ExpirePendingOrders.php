<?php

namespace App\Console\Commands;

use App\Http\Controllers\MidtransWebhookController;
use App\Models\Order;
use App\Models\PricePhase;
use App\Models\TicketCategory;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Midtrans\Config as MidtransConfig;
use Midtrans\Transaction;
use Throwable;

#[Signature('orders:expire')]
#[Description('Reconcile expired pending orders with Midtrans and release held quota exactly once.')]
class ExpirePendingOrders extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if (! config('services.midtrans.server_key')) {
            $this->warn('Midtrans is not configured; pending orders keep their reserved quota.');

            return self::SUCCESS;
        }

        MidtransConfig::$serverKey = config('services.midtrans.server_key');
        MidtransConfig::$isProduction = (bool) config('services.midtrans.production');
        $processed = 0;

        Order::where('status', Order::PENDING)->where('expires_at', '<=', now())->orderBy('id')->chunkById(100, function ($orders) use (&$processed): void {
            foreach ($orders as $order) {
                try {
                    $status = Transaction::status($order->order_code);
                    if (in_array($status->transaction_status ?? '', ['settlement', 'capture', 'cancel', 'failure', 'expire'], true)) {
                        $payload = (array) $status;
                        $payload['order_id'] = $order->order_code;
                        $payload['gross_amount'] ??= number_format($order->total_amount, 2, '.', '');
                        $payload['status_code'] ??= '200';
                        $signatureKey = (string) (config('services.midtrans.signature_key') ?: config('services.midtrans.server_key'));
                        $payload['signature_key'] = hash('sha512', $payload['order_id'].$payload['status_code'].$payload['gross_amount'].$signatureKey);
                        $request = Request::create('/webhook/midtrans', 'POST', [], [], [], ['CONTENT_TYPE' => 'application/json'], json_encode($payload, JSON_THROW_ON_ERROR));
                        app(MidtransWebhookController::class)->handle($request);
                        if (in_array($status->transaction_status, ['settlement', 'capture'], true)) {
                            $processed++;

                            continue;
                        }
                    } elseif (($status->transaction_status ?? '') === 'pending') {
                        Transaction::expire($order->order_code);
                    }
                    $this->expireLocally($order);
                    $processed++;
                } catch (Throwable $exception) {
                    if ((int) $exception->getCode() === 404) {
                        $this->expireLocally($order);
                        $processed++;
                    } else {
                        report($exception);
                    }
                }
            }
        });

        $this->info("Reconciled {$processed} pending order(s).");

        return self::SUCCESS;
    }

    private function expireLocally(Order $snapshot): void
    {
        DB::transaction(function () use ($snapshot): void {
            $category = TicketCategory::query()->whereKey($snapshot->category_id)->lockForUpdate()->first();
            $order = Order::query()->whereKey($snapshot->id)->lockForUpdate()->first();
            if (! $category || ! $order || $order->status !== Order::PENDING) {
                return;
            }
            $category->decrement('reserved_count');
            if ($order->price_phase_id) {
                $phase = PricePhase::query()->whereKey($order->price_phase_id)->lockForUpdate()->first();
                if ($phase && $phase->used_count > 0) {
                    $phase->decrement('used_count');
                }
            }
            $order->participant?->update(['active_key' => null]);
            $order->update(['status' => Order::EXPIRED, 'pending_key' => null]);
            DB::table('audit_logs')->insert(['action' => 'order.expired', 'subject_type' => Order::class, 'subject_id' => $order->id, 'created_at' => now()]);
        }, 3);
    }
}
