<?php

namespace App\Http\Controllers;

use App\Jobs\NotifyPaymentReview;
use App\Jobs\SendTicketEmail;
use App\Models\Order;
use App\Models\Participant;
use App\Models\PricePhase;
use App\Models\Ticket;
use App\Models\TicketCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MidtransWebhookController extends Controller
{
    public function handle(Request $request): JsonResponse
    {
        $payload = $request->json()->all();
        foreach (['order_id', 'status_code', 'gross_amount', 'signature_key', 'transaction_status'] as $key) {
            if (! isset($payload[$key])) {
                return response()->json(['error' => 'invalid notification'], 400);
            }
        }

        // New Midtrans accounts use a dedicated Signature Secret Key. Falling
        // back to Server Key keeps integrations created before the key split working.
        $signatureKey = (string) (config('services.midtrans.signature_key') ?: config('services.midtrans.server_key'));
        $expectedSignature = hash('sha512', $payload['order_id'].$payload['status_code'].$payload['gross_amount'].$signatureKey);
        if (! $signatureKey || ! hash_equals($expectedSignature, (string) $payload['signature_key'])) {
            return response()->json(['error' => 'invalid signature'], 403);
        }

        $snapshot = Order::where('order_code', $payload['order_id'])->first();
        if (! $snapshot) {
            return response()->json(['ok' => true]);
        }

        $issuedOrderId = null;
        $reviewOrderId = null;
        DB::transaction(function () use ($payload, $snapshot, &$issuedOrderId, &$reviewOrderId): void {
            // Resolve the category outside this closure, then lock it before locking the order.
            $category = TicketCategory::query()->whereKey($snapshot->category_id)->lockForUpdate()->first();
            $order = Order::query()->whereKey($snapshot->id)->lockForUpdate()->with('participant')->first();
            if (! $category || ! $order) {
                return;
            }

            $transactionId = (string) ($payload['transaction_id'] ?? '');
            $status = (string) $payload['transaction_status'];
            $notificationKey = hash('sha256', implode('|', [
                $payload['order_id'], $transactionId, $status, $payload['fraud_status'] ?? '', $payload['gross_amount'], $payload['status_code'],
            ]));
            $inserted = DB::table('payment_notifications')->insertOrIgnore([
                'order_id' => $order->id,
                'transaction_id' => $transactionId ?: null,
                'transaction_status' => $status,
                'notification_key' => $notificationKey,
                'payload' => json_encode($payload, JSON_THROW_ON_ERROR),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            if (! $inserted) {
                return;
            }

            $amountMatches = number_format((float) $payload['gross_amount'], 2, '.', '')
                === number_format((float) $order->total_amount, 2, '.', '');
            if (! $amountMatches && in_array($status, ['settlement', 'capture'], true)) {
                if (in_array($order->status, [Order::PENDING, Order::EXPIRED, Order::CANCELLED], true)) {
                    if ($order->status === Order::PENDING) {
                        $category->decrement('reserved_count');
                        $this->releasePhaseReservation($order);
                    }
                    $order->participant?->update(['active_key' => null]);
                    $order->update(['status' => Order::REVIEW, 'pending_key' => null, 'gateway_transaction_id' => $transactionId ?: null]);
                    $reviewOrderId = $order->id;
                    DB::table('audit_logs')->insert([
                        'action' => 'payment.amount_mismatch',
                        'subject_type' => Order::class,
                        'subject_id' => $order->id,
                        'metadata' => json_encode(['received_amount' => $payload['gross_amount'], 'expected_amount' => $order->total_amount]),
                        'created_at' => now(),
                    ]);
                }
                DB::table('payment_notifications')->where('notification_key', $notificationKey)->update(['processed_at' => now()]);

                return;
            }

            if ($status === 'capture' && ($payload['fraud_status'] ?? null) !== 'accept') {
                DB::table('payment_notifications')->where('notification_key', $notificationKey)->update(['processed_at' => now()]);

                return;
            }

            if (in_array($status, ['settlement', 'capture'], true)) {
                if ($order->status === Order::PENDING) {
                    $category->decrement('reserved_count');
                    $category->increment('sold_count');
                    $order->update([
                        'status' => Order::PAID,
                        'pending_key' => null,
                        'paid_at' => now(),
                        'gateway_transaction_id' => $transactionId ?: null,
                        'payment_type' => $payload['payment_type'] ?? null,
                    ]);
                    $issuedOrderId = $order->id;
                } elseif (in_array($order->status, [Order::EXPIRED, Order::CANCELLED], true)) {
                    $participant = $order->participant;
                    $activeKey = $participant ? $order->event_id.':'.$participant->identity_hash : null;
                    $identityTaken = $activeKey && Participant::where('active_key', $activeKey)->where('id', '!=', $participant->id)->exists();
                    $available = $category->quota - $category->reserved_count - $category->sold_count > 0;
                    if ($participant && $available && ! $identityTaken) {
                        $category->increment('sold_count');
                        if ($order->price_phase_id) {
                            $phase = PricePhase::query()->whereKey($order->price_phase_id)->lockForUpdate()->first();
                            $phase?->increment('used_count');
                        }
                        $participant->update(['active_key' => $activeKey]);
                        $order->update([
                            'status' => Order::PAID,
                            'pending_key' => null,
                            'paid_at' => now(),
                            'gateway_transaction_id' => $transactionId ?: null,
                            'payment_type' => $payload['payment_type'] ?? null,
                        ]);
                        $issuedOrderId = $order->id;
                    } else {
                        $order->update(['status' => Order::REVIEW, 'pending_key' => null, 'gateway_transaction_id' => $transactionId ?: null]);
                        $reviewOrderId = $order->id;
                    }
                }
            } elseif (in_array($status, ['cancel', 'failure', 'expire'], true) && $order->status === Order::PENDING) {
                $category->decrement('reserved_count');
                $this->releasePhaseReservation($order);
                $order->participant?->update(['active_key' => null]);
                $order->update([
                    'status' => $status === 'expire' ? Order::EXPIRED : Order::CANCELLED,
                    'pending_key' => null,
                    'gateway_transaction_id' => $transactionId ?: null,
                    'payment_type' => $payload['payment_type'] ?? null,
                ]);
            }

            if ($issuedOrderId) {
                $this->issueTicket($order, $category);
            }
            DB::table('payment_notifications')->where('notification_key', $notificationKey)->update(['processed_at' => now()]);
            DB::table('audit_logs')->insert([
                'user_id' => null,
                'action' => 'payment.webhook.'.$status,
                'subject_type' => Order::class,
                'subject_id' => $order->id,
                'metadata' => json_encode(['transaction_id' => $transactionId ?: null]),
                'created_at' => now(),
            ]);
        }, 3);

        if ($issuedOrderId) {
            SendTicketEmail::dispatch($issuedOrderId)->afterCommit();
        }
        if ($reviewOrderId) {
            NotifyPaymentReview::dispatch($reviewOrderId)->afterCommit();
        }

        return response()->json(['ok' => true]);
    }

    private function issueTicket(Order $order, TicketCategory $category): void
    {
        if (Ticket::where('order_id', $order->id)->exists()) {
            return;
        }
        $category->last_bib_seq++;
        $category->save();
        $ticket = Ticket::create([
            'order_id' => $order->id,
            'event_id' => $order->event_id,
            'category_id' => $category->id,
            'bib_seq' => $category->last_bib_seq,
            'bib_number' => $category->bib_prefix.'-'.str_pad((string) $category->last_bib_seq, 4, '0', STR_PAD_LEFT),
            'qr_token' => bin2hex(random_bytes(32)),
        ]);
        $order->update(['emailed_at' => null]);
    }

    private function releasePhaseReservation(Order $order): void
    {
        if (! $order->price_phase_id) {
            return;
        }

        $phase = PricePhase::query()->whereKey($order->price_phase_id)->lockForUpdate()->first();
        if ($phase && $phase->used_count > 0) {
            $phase->decrement('used_count');
        }
    }
}
