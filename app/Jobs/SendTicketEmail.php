<?php

namespace App\Jobs;

use App\Mail\TicketReady;
use App\Models\Ticket;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;
use RuntimeException;

class SendTicketEmail implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public array $backoff = [60, 300, 900, 1800];

    /**
     * Create a new job instance.
     */
    public function __construct(public readonly int $orderId)
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $ticket = Ticket::with(['order.participant', 'order.event', 'category'])->where('order_id', $this->orderId)->first();
        if (! $ticket || ! $ticket->order || ! $ticket->order->participant || $ticket->order->status !== 'PAID' || $ticket->revoked_at) {
            return;
        }
        Mail::to($ticket->order->participant->email)->send(new TicketReady($ticket));
        $ticket->forceFill(['emailed_at' => now()])->save();
        $ticket->order->forceFill(['emailed_at' => now()])->save();
    }

    public function failed(?\Throwable $exception): void
    {
        report($exception ?? new RuntimeException('E-tiket gagal dikirim setelah percobaan ulang.'));
    }
}
