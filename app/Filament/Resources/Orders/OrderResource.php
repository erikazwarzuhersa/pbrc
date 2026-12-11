<?php

namespace App\Filament\Resources\Orders;

use App\Filament\Resources\Orders\Pages\ManageOrders;
use App\Http\Controllers\MidtransWebhookController;
use App\Jobs\SendTicketEmail;
use App\Models\Order;
use App\Models\PricePhase;
use App\Models\Ticket;
use App\Models\TicketCategory;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Midtrans\Config as MidtransConfig;
use Midtrans\Transaction;
use Throwable;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Textarea::make('refund_reason')->label('Alasan refund')->disabled(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('order_code')->label('Kode pesanan')->searchable()->copyable(),
                TextColumn::make('user.name')->label('Peserta')->searchable(),
                TextColumn::make('user.email')->label('Email')->searchable(),
                TextColumn::make('participant.full_name')->label('Nama pada tiket')->searchable(),
                TextColumn::make('ticket.bib_number')->label('BIB')->searchable(),
                TextColumn::make('event.name')->label('Event')->searchable(),
                TextColumn::make('category.name')->label('Kategori'),
                TextColumn::make('status')->badge()->color(fn (string $state) => $state === 'PAID' ? 'success' : (in_array($state, ['REVIEW', 'REFUNDED']) ? 'warning' : 'gray')),
                TextColumn::make('ticket_price')->label('Harga tiket')->money('IDR', divideBy: 1),
                TextColumn::make('service_fee')->label('Biaya layanan')->money('IDR', divideBy: 1),
                TextColumn::make('total_amount')->label('Total')->money('IDR', divideBy: 1),
                TextColumn::make('created_at')->label('Dibuat')->dateTime('d M Y H:i')->sortable(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                Action::make('issue_missing_ticket')
                    ->label('Terbitkan tiket yang hilang')
                    ->icon(Heroicon::OutlinedTicket)
                    ->color('warning')
                    ->visible(fn (Order $record): bool => $record->status === Order::PAID && $record->ticket === null)
                    ->requiresConfirmation()
                    ->modalDescription('Pesanan sudah lunas, tetapi belum memiliki tiket. Tindakan ini menerbitkan satu BIB dan QR untuk pesanan ini.')
                    ->action(function (Order $record): void {
                        $ticketId = DB::transaction(function () use ($record): ?int {
                            $category = TicketCategory::query()->whereKey($record->category_id)->lockForUpdate()->firstOrFail();
                            $order = Order::query()->whereKey($record->id)->lockForUpdate()->firstOrFail();

                            if ($order->status !== Order::PAID || Ticket::where('order_id', $order->id)->exists()) {
                                return null;
                            }

                            $category->last_bib_seq++;
                            $category->save();
                            $ticket = Ticket::create([
                                'order_id' => $order->id,
                                'event_id' => $order->event_id,
                                'category_id' => $order->category_id,
                                'bib_seq' => $category->last_bib_seq,
                                'bib_number' => $category->bib_prefix.'-'.str_pad((string) $category->last_bib_seq, 4, '0', STR_PAD_LEFT),
                                'qr_token' => bin2hex(random_bytes(32)),
                            ]);
                            $order->update(['emailed_at' => null]);
                            DB::table('audit_logs')->insert([
                                'user_id' => auth()->id(),
                                'action' => 'ticket.reissued_missing',
                                'subject_type' => Order::class,
                                'subject_id' => $order->id,
                                'metadata' => json_encode(['ticket_id' => $ticket->id, 'bib_number' => $ticket->bib_number]),
                                'ip_address' => request()->ip(),
                                'created_at' => now(),
                            ]);

                            return $ticket->id;
                        }, 3);

                        if ($ticketId) {
                            SendTicketEmail::dispatch($record->id);
                            Notification::make()->success()->title('Tiket diterbitkan.')->body('Nomor BIB: '.Ticket::findOrFail($ticketId)->bib_number)->send();
                        } else {
                            Notification::make()->warning()->title('Tiket tidak dibuat.')->body('Pesanan bukan berstatus PAID atau tiketnya sudah ada. Muat ulang daftar pesanan.')->send();
                        }
                    }),
                Action::make('view_full_identity')
                    ->label('Lihat identitas lengkap')
                    ->icon(Heroicon::OutlinedEye)
                    ->visible(fn (Order $record): bool => $record->participant !== null)
                    ->action(function (Order $record): void {
                        $participant = $record->participant;
                        if (! $participant) {
                            return;
                        }
                        DB::table('audit_logs')->insert([
                            'user_id' => auth()->id(),
                            'action' => 'participant.identity.viewed',
                            'subject_type' => Order::class,
                            'subject_id' => $record->id,
                            'ip_address' => request()->ip(),
                            'created_at' => now(),
                        ]);
                        Notification::make()
                            ->warning()
                            ->title('Akses identitas peserta dicatat di audit log.')
                            ->body($participant->identity_type.': '.$participant->identity_number)
                            ->persistent()
                            ->send();
                    }),
                Action::make('resend_ticket')
                    ->label('Kirim ulang e-tiket')
                    ->icon(Heroicon::OutlinedEnvelope)
                    ->visible(fn (Order $record): bool => $record->status === Order::PAID && $record->ticket !== null && $record->ticket->revoked_at === null)
                    ->requiresConfirmation()
                    ->action(function (Order $record): void {
                        SendTicketEmail::dispatch($record->id);
                        Notification::make()->success()->title('E-tiket masuk antrean pengiriman.')->send();
                    }),
                Action::make('sync_midtrans')
                    ->label('Cek status Midtrans')
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->visible(fn (Order $record): bool => in_array($record->status, [Order::PENDING, Order::EXPIRED, Order::CANCELLED, Order::REVIEW], true))
                    ->requiresConfirmation()
                    ->action(function (Order $record): void {
                        try {
                            $serverKey = (string) config('services.midtrans.server_key');
                            if ($serverKey === '') {
                                throw new \RuntimeException('Midtrans belum dikonfigurasi.');
                            }
                            MidtransConfig::$serverKey = $serverKey;
                            MidtransConfig::$isProduction = (bool) config('services.midtrans.production');
                            $status = (array) Transaction::status($record->order_code);
                            $payload = [
                                ...$status,
                                'order_id' => $record->order_code,
                                'gross_amount' => $status['gross_amount'] ?? number_format($record->total_amount, 2, '.', ''),
                                'status_code' => $status['status_code'] ?? '200',
                            ];
                            $signatureKey = (string) (config('services.midtrans.signature_key') ?: $serverKey);
                            $payload['signature_key'] = hash('sha512', $payload['order_id'].$payload['status_code'].$payload['gross_amount'].$signatureKey);
                            $request = Request::create('/webhook/midtrans', 'POST', [], [], [], ['CONTENT_TYPE' => 'application/json'], json_encode($payload, JSON_THROW_ON_ERROR));
                            app(MidtransWebhookController::class)->handle($request);
                            Notification::make()->success()->title('Status Midtrans disinkronkan.')->send();
                        } catch (Throwable $exception) {
                            report($exception);
                            Notification::make()->danger()->title('Status Midtrans belum dapat diperiksa.')->send();
                        }
                    }),
                Action::make('mark_refunded')
                    ->label('Catat refund manual')
                    ->icon(Heroicon::OutlinedArrowUturnLeft)
                    ->color('warning')
                    ->visible(fn (Order $record) => in_array($record->status, [Order::PAID, Order::REVIEW], true))
                    ->schema([Textarea::make('reason')->label('Alasan refund')->required()->maxLength(1000)])
                    ->requiresConfirmation()
                    ->modalDescription('Pastikan dana sudah dikembalikan melalui kanal pembayaran. Aksi ini mencatat refund dan menonaktifkan tiket.')
                    ->action(function (Order $record, array $data): void {
                        DB::transaction(function () use ($record, $data): void {
                            $category = TicketCategory::query()->whereKey($record->category_id)->lockForUpdate()->firstOrFail();
                            $order = Order::query()->whereKey($record->id)->lockForUpdate()->firstOrFail();
                            if (! in_array($order->status, [Order::PAID, Order::REVIEW], true)) {
                                return;
                            }
                            if ($order->status === Order::PAID) {
                                $category->decrement('sold_count');
                                if ($order->price_phase_id) {
                                    $phase = PricePhase::query()->whereKey($order->price_phase_id)->lockForUpdate()->first();
                                    if ($phase && $phase->used_count > 0) {
                                        $phase->decrement('used_count');
                                    }
                                }
                            }
                            $order->update(['status' => Order::REFUNDED, 'refund_reason' => $data['reason'], 'pending_key' => null]);
                            $order->participant?->update(['active_key' => null]);
                            $order->ticket?->update(['revoked_at' => now()]);
                            DB::table('audit_logs')->insert([
                                'user_id' => auth()->id(), 'action' => 'order.refunded', 'subject_type' => Order::class,
                                'subject_id' => $order->id, 'metadata' => json_encode(['reason' => $data['reason']]),
                                'ip_address' => request()->ip(), 'created_at' => now(),
                            ]);
                        });
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageOrders::route('/'),
        ];
    }
}
