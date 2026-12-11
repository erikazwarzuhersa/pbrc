<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Order;
use App\Models\Participant;
use App\Models\PricePhase;
use App\Models\TicketCategory;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Midtrans\Config as MidtransConfig;
use Midtrans\Snap;
use Throwable;

class RegistrationController extends Controller
{
    public function show(string $eventSlug, int $category): View
    {
        $event = Event::published()->where('slug', $eventSlug)->with('categories.phases')->firstOrFail();
        $ticketCategory = $event->categories->firstWhere('id', $category) ?? abort(404);
        $phase = $this->activePhase($ticketCategory);
        $savedParticipant = Participant::query()
            ->where('user_id', request()->user()->id)
            ->whereNull('anonymized_at')
            ->latest('id')
            ->first();

        return view('events.register', [
            'event' => $event,
            'category' => $ticketCategory,
            'phase' => $phase,
            'idempotencyKey' => (string) Str::uuid(),
            'registrationOpen' => $this->registrationOpen($event),
            'savedParticipant' => $savedParticipant,
        ]);
    }

    public function store(Request $request, string $eventSlug, int $category): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $event = Event::published()->where('slug', $eventSlug)->firstOrFail();
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:150'],
            'identity_type' => ['required', 'in:KTP,KIA,PASPOR'],
            'identity_number' => ['required', 'string', 'max:32'],
            'birth_date' => ['required', 'date', 'before:today'],
            'gender' => ['required', 'in:Laki-laki,Perempuan'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'jersey_size' => [$event->jersey_available ? 'required' : 'nullable', 'in:XS,S,M,L,XL,XXL'],
            'emergency_name' => ['required', 'string', 'max:150'],
            'emergency_phone' => ['required', 'string', 'max:30'],
            'emergency_relation' => ['required', 'string', 'max:80'],
            'guardian_name' => ['nullable', 'string', 'max:150'],
            'guardian_consent' => ['nullable', 'accepted'],
            'terms' => ['accepted'],
            'privacy' => ['accepted'],
            'price_confirmed' => ['accepted'],
            'expected_phase_id' => ['required', 'integer'],
            'expected_total' => ['required', 'integer', 'min:0'],
            'idempotency_key' => ['required', 'uuid'],
        ]);

        $idNumber = strtoupper(preg_replace('/\s+/', '', $data['identity_number']));
        if ($data['identity_type'] !== 'PASPOR' && ! preg_match('/^\d{16}$/', $idNumber)) {
            return back()->withErrors(['identity_number' => 'Nomor identitas KTP/KIA harus 16 digit.'])->withInput();
        }
        if ($data['identity_type'] === 'PASPOR' && ! preg_match('/^[A-Z0-9]{5,20}$/', $idNumber)) {
            return back()->withErrors(['identity_number' => 'Format nomor paspor tidak valid.'])->withInput();
        }
        if (preg_replace('/\D+/', '', $data['phone']) === preg_replace('/\D+/', '', $data['emergency_phone'])) {
            return back()->withErrors(['emergency_phone' => 'Nomor kontak darurat harus berbeda dari ponsel peserta.'])->withInput();
        }

        $eventAge = CarbonImmutable::parse($event->event_at)->setTimezone('Asia/Jayapura');
        $birthDate = CarbonImmutable::parse($data['birth_date']);
        $identityHash = hash_hmac('sha256', $data['identity_type'].':'.$idNumber, (string) config('app.key'));
        $activeKey = $event->id.':'.$identityHash;
        $pendingKey = hash_hmac('sha256', $user->id.':'.$event->id, (string) config('app.key'));
        $termsVersion = (string) config('pbrc.terms_version');
        $privacyVersion = (string) config('pbrc.privacy_version');

        $existing = Order::where('idempotency_key', $data['idempotency_key'])->where('user_id', $user->id)->first();
        if ($existing) {
            return redirect()->route('orders.show', $existing->order_code);
        }

        try {
            $order = DB::transaction(function () use ($data, $event, $category, $user, $idNumber, $identityHash, $activeKey, $pendingKey, $eventAge, $birthDate, $termsVersion, $privacyVersion): Order {
                // Keep the category lock as the first query in the checkout transaction.
                $ticketCategory = TicketCategory::query()->where('event_id', $event->id)->whereKey($category)->lockForUpdate()->firstOrFail();
                $freshEvent = Event::query()->whereKey($event->id)->firstOrFail();
                abort_unless($this->registrationOpen($freshEvent), 422, 'Pendaftaran event ini belum dibuka atau sudah ditutup.');

                if ($existingPending = Order::where('pending_key', $pendingKey)->where('status', Order::PENDING)->first()) {
                    abort(409, 'Akun ini sudah memiliki pesanan yang menunggu pembayaran untuk event ini.');
                }
                if ($ticketCategory->quota - $ticketCategory->reserved_count - $ticketCategory->sold_count <= 0) {
                    abort(422, 'Kuota kategori sudah habis.');
                }
                // if (Participant::where('active_key', $activeKey)->exists()) {
                //     abort(422, 'Nomor identitas ini sudah memiliki pesanan aktif untuk event tersebut.');
                // }

                $age = $birthDate->diffInYears($eventAge);
                if ($age < $ticketCategory->min_age) {
                    abort(422, 'Usia belum memenuhi batas minimum kategori.');
                }
                if ($age < 18 && (empty($data['guardian_name']) || empty($data['guardian_consent']))) {
                    abort(422, 'Peserta di bawah 18 tahun memerlukan nama dan persetujuan orang tua/wali.');
                }

                $phase = $this->activePhase($ticketCategory);
                if (! $phase) {
                    abort(422, 'Fase harga belum tersedia.');
                }
                if ((int) $data['expected_phase_id'] !== $phase->id || (int) $data['expected_total'] !== ($phase->price + $phase->service_fee)) {
                    abort(409, 'Harga berubah. Tinjau harga terbaru lalu konfirmasi kembali.');
                }

                $expiresAt = now()->addMinutes(60);
                $order = Order::create([
                    'order_code' => 'PBRC-'.now()->format('ymd').'-'.strtoupper(Str::random(8)),
                    'user_id' => $user->id,
                    'event_id' => $freshEvent->id,
                    'category_id' => $ticketCategory->id,
                    'price_phase_id' => $phase->id,
                    'ticket_price' => $phase->price,
                    'service_fee' => $phase->service_fee,
                    'total_amount' => $phase->price + $phase->service_fee,
                    'status' => Order::PENDING,
                    'pending_key' => $pendingKey,
                    'idempotency_key' => (string) $data['idempotency_key'],
                    'expires_at' => $expiresAt,
                ]);

                Participant::create([
                    'order_id' => $order->id,
                    'user_id' => $user->id,
                    'full_name' => $data['full_name'],
                    'identity_type' => $data['identity_type'],
                    'identity_number' => $idNumber,
                    'identity_hash' => $identityHash,
                    'active_key' => $activeKey,
                    'birth_date' => $data['birth_date'],
                    'gender' => $data['gender'],
                    'phone' => $data['phone'],
                    'email' => mb_strtolower($data['email']),
                    'city' => $data['city'],
                    'jersey_size' => $event->jersey_available ? $data['jersey_size'] : null,
                    'emergency_name' => $data['emergency_name'],
                    'emergency_phone' => $data['emergency_phone'],
                    'emergency_relation' => $data['emergency_relation'],
                    'guardian_name' => $age < 18 ? $data['guardian_name'] : null,
                    'guardian_consent' => $age < 18,
                    'terms_version' => $termsVersion,
                    'terms_consented_at' => now(),
                    'privacy_version' => $privacyVersion,
                    'privacy_consented_at' => now(),
                ]);

                $ticketCategory->increment('reserved_count');
                $phase->increment('used_count');

                return $order;
            }, 3);
        } catch (QueryException $exception) {
            report($exception);

            $existing = Order::query()
                ->where('idempotency_key', $data['idempotency_key'])
                ->where('user_id', $user->id)
                ->first();
            if ($existing) {
                return redirect()->route('orders.show', $existing->order_code);
            }

            return back()->withErrors(['checkout' => 'Pesanan atau identitas aktif sudah tercatat. Periksa akun dan coba kembali.'])->withInput();
        }

        try {
            $serverKey = config('services.midtrans.server_key');
            if (! $serverKey) {
                throw new \RuntimeException('Midtrans belum dikonfigurasi.');
            }
            MidtransConfig::$serverKey = $serverKey;
            MidtransConfig::$isProduction = (bool) config('services.midtrans.production');
            MidtransConfig::$isSanitized = true;
            MidtransConfig::$is3ds = true;

            $items = [['id' => 'ticket-'.$order->category_id, 'price' => $order->ticket_price, 'quantity' => 1, 'name' => 'Tiket '.$event->name]];
            if ($order->service_fee > 0) {
                $items[] = ['id' => 'service-fee', 'price' => $order->service_fee, 'quantity' => 1, 'name' => 'Biaya Layanan'];
            }
            $token = Snap::getSnapToken([
                'transaction_details' => ['order_id' => $order->order_code, 'gross_amount' => $order->total_amount],
                'item_details' => $items,
                'customer_details' => ['first_name' => $data['full_name'], 'email' => $data['email'], 'phone' => $data['phone']],
                'expiry' => ['start_time' => $order->expires_at->subMinutes(60)->format('Y-m-d H:i:s O'), 'unit' => 'minutes', 'duration' => 60],
                'page_expiry' => ['unit' => 'minutes', 'duration' => 60],
            ]);
            $order->update(['snap_token' => $token]);
        } catch (Throwable $exception) {
            report($exception);
            DB::transaction(function () use ($order): void {
                $category = TicketCategory::query()->whereKey($order->category_id)->lockForUpdate()->first();
                $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->first();
                if ($category && $lockedOrder?->status === Order::PENDING) {
                    $category->decrement('reserved_count');
                    if ($lockedOrder->price_phase_id) {
                        $phase = PricePhase::query()->whereKey($lockedOrder->price_phase_id)->lockForUpdate()->first();
                        if ($phase && $phase->used_count > 0) {
                            $phase->decrement('used_count');
                        }
                    }
                    $lockedOrder->participant?->update(['active_key' => null]);
                    $lockedOrder->update(['status' => Order::CANCELLED, 'pending_key' => null]);
                }
            });

            return redirect()->route('events.show', $event->slug)->withErrors(['payment' => 'Pembayaran belum siap. PBRC perlu mengatur kredensial Midtrans sandbox terlebih dahulu.']);
        }

        return redirect()->route('orders.show', $order->order_code);
    }

    private function activePhase(TicketCategory $category): ?PricePhase
    {
        $phases = $category->relationLoaded('phases') ? $category->phases : $category->phases()->get();

        return $phases->first(fn (PricePhase $phase) => $phase->phase === 'early_bird' && $phase->isAvailableNow())
            ?? $phases->first(fn (PricePhase $phase) => $phase->phase === 'normal' && $phase->isAvailableNow());
    }

    private function registrationOpen(Event $event): bool
    {
        return $event->status === 'published'
            && $event->registration_opens_at && $event->registration_closes_at
            && now()->between($event->registration_opens_at, $event->registration_closes_at);
    }
}
