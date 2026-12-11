<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportExportController extends Controller
{
    public function download(Request $request): BinaryFileResponse
    {
        $filters = $request->validate(['event_id' => ['nullable', 'integer', 'exists:events,id']]);
        $ticketQuery = Ticket::with(['event', 'category', 'order.participant', 'claim'])
            ->whereHas('order', fn ($query) => $query->where('status', 'PAID'))
            ->when($filters['event_id'] ?? null, fn ($query, $eventId) => $query->where('event_id', $eventId))
            ->orderBy('event_id')->orderBy('category_id')->orderBy('bib_seq');
        $tickets = $ticketQuery->get();
        $event = isset($filters['event_id']) ? Event::find($filters['event_id']) : null;

        DB::table('audit_logs')->insert([
            'user_id' => $request->user()->id,
            'action' => 'report.export.xlsx',
            'subject_type' => Ticket::class,
            'metadata' => json_encode(['ticket_count' => $tickets->count(), 'event_id' => $event?->id, 'identity_numbers_masked' => true]),
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        $path = tempnam(sys_get_temp_dir(), 'pbrc-report-');
        $writer = new Writer;
        $writer->openToFile($path);
        $writer->addRow(Row::fromValues(['BIB', 'Event', 'Kategori', 'Nama peserta', 'Email', 'Metode pembayaran', 'Jenis identitas', 'Identitas (tersamar)', 'Ponsel', 'Kota', 'Jersey', 'Status RPC', 'Waktu klaim WIT']));
        foreach ($tickets as $ticket) {
            $participant = $ticket->order->participant;
            $identity = $participant->identity_number;
            $maskedIdentity = $participant->anonymized_at
                ? 'Data dihapus'
                : str_repeat('•', max(0, strlen($identity) - 4)).substr($identity, -4);
            $writer->addRow(Row::fromValues(array_map([$this, 'safeCell'], [
                $ticket->bib_number, $ticket->event->name, $ticket->category->name, $participant->full_name, $participant->email,
                $ticket->order->payment_type ?? '', $participant->identity_type, $maskedIdentity, $participant->phone, $participant->city, $participant->jersey_size,
                $ticket->claim && ! $ticket->claim->revoked_at ? 'Sudah diambil' : 'Belum diambil',
                $ticket->claim?->claimed_at?->format('Y-m-d H:i:s') ?? '',
            ])));
        }
        $writer->close();

        $filePrefix = $event ? 'PBRC-'.str($event->slug)->slug().'-peserta' : 'PBRC-laporan-semua-event';

        return response()->download($path, $filePrefix.'-'.now()->format('Ymd-His').'.xlsx')->deleteFileAfterSend(true);
    }

    private function safeCell(mixed $value): string
    {
        $text = (string) $value;

        return preg_match('/^\s*[=+\-@]/u', $text) ? "'".$text : $text;
    }
}
