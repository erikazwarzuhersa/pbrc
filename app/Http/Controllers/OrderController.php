<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\PricePhase;
use App\Models\TicketCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Midtrans\Config as MidtransConfig;
use Midtrans\Transaction;
use Throwable;

class OrderController extends Controller
{
    public function show(Request $request, string $orderCode): View
    {
        $order = Order::with(['event', 'category', 'participant', 'ticket'])->where('order_code', $orderCode)->firstOrFail();
        abort_unless($order->user_id === $request->user()->id || $request->user()->role === 'admin', 403);

        return view('account.order', compact('order'));
    }

    public function cancel(Request $request, string $orderCode): RedirectResponse
    {
        $order = Order::where('order_code', $orderCode)->firstOrFail();
        abort_unless($order->user_id === $request->user()->id, 403);
        if ($order->status !== Order::PENDING) {
            return back()->withErrors(['order' => 'Pesanan ini tidak lagi dapat dibatalkan.']);
        }

        try {
            if (! config('services.midtrans.server_key')) {
                throw new \RuntimeException('Gateway belum dikonfigurasi.');
            }
            MidtransConfig::$serverKey = config('services.midtrans.server_key');
            MidtransConfig::$isProduction = (bool) config('services.midtrans.production');
            $gateway = Transaction::status($order->order_code);
            if (($gateway->transaction_status ?? '') === 'settlement' || (($gateway->transaction_status ?? '') === 'capture' && ($gateway->fraud_status ?? '') === 'accept')) {
                $payload = (array) $gateway;
                $payload['order_id'] = $order->order_code;
                $payload['gross_amount'] ??= number_format($order->total_amount, 2, '.', '');
                $payload['status_code'] ??= '200';
                $signatureKey = (string) (config('services.midtrans.signature_key') ?: config('services.midtrans.server_key'));
                $payload['signature_key'] = hash('sha512', $payload['order_id'].$payload['status_code'].$payload['gross_amount'].$signatureKey);
                $webhookRequest = Request::create('/webhook/midtrans', 'POST', [], [], [], ['CONTENT_TYPE' => 'application/json'], json_encode($payload, JSON_THROW_ON_ERROR));
                app(MidtransWebhookController::class)->handle($webhookRequest);
                $order->refresh();
                if ($order->status === Order::PAID) {
                    return redirect()->route('orders.show', $order->order_code)->with('status', 'Pembayaran terverifikasi dan tiket sudah terbit.');
                }

                return back()->withErrors(['order' => 'Pembayaran terdeteksi tetapi memerlukan pemeriksaan admin.']);
            }
            if (($gateway->transaction_status ?? '') === 'pending') {
                Transaction::cancel($order->order_code);
            }
        } catch (Throwable $exception) {
            report($exception);

            return back()->withErrors(['order' => 'Status Midtrans belum dapat dipastikan. Kuota tetap ditahan, coba lagi nanti.']);
        }

        DB::transaction(function () use ($order): void {
            $category = TicketCategory::query()->whereKey($order->category_id)->lockForUpdate()->firstOrFail();
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($lockedOrder->status !== Order::PENDING) {
                return;
            }
            $category->decrement('reserved_count');
            if ($lockedOrder->price_phase_id) {
                $phase = PricePhase::query()->whereKey($lockedOrder->price_phase_id)->lockForUpdate()->first();
                if ($phase && $phase->used_count > 0) {
                    $phase->decrement('used_count');
                }
            }
            $lockedOrder->participant?->update(['active_key' => null]);
            $lockedOrder->update(['status' => Order::CANCELLED, 'pending_key' => null]);
        });

        $order->refresh();
        if ($order->status === Order::PAID) {
            return redirect()->route('orders.show', $order->order_code)->with('status', 'Pembayaran terverifikasi dan tiket sudah terbit.');
        }
        if ($order->status !== Order::CANCELLED) {
            return redirect()->route('orders.show', $order->order_code)->withErrors(['order' => 'Status pesanan berubah saat pembatalan. Periksa status terbaru.']);
        }

        return redirect()->route('account.orders')->with('status', 'Pesanan berhasil dibatalkan.');
    }
}
