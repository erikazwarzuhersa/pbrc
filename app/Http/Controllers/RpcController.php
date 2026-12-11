<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Order;
use App\Models\RpcClaim;
use App\Models\RpcScanLog;
use App\Models\Ticket;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RpcController extends Controller
{
    public function index(Request $request): View
    {
        $events = Event::whereIn('status', ['published', 'closed', 'completed'])->orderByDesc('event_at')->get();
        $resultId = $request->session()->pull('rpc_ticket_id');
        $candidateIds = $request->session()->pull('rpc_candidate_ids', []);
        $result = $resultId
            ? Ticket::with(['order.participant', 'event', 'category', 'claim.staff'])->find($resultId)
            : null;
        $resultCandidates = $candidateIds
            ? Ticket::with(['order.participant', 'event', 'category'])->whereIn('id', $candidateIds)->get()
            : collect();

        return view('rpc.scan', ['events' => $events, 'result' => $result, 'resultCandidates' => $resultCandidates, 'selectedEvent' => $request->query('event_id')]);
    }

    public function search(Request $request): RedirectResponse
    {
        $data = $request->validate(['event_id' => ['required', 'exists:events,id'], 'query' => ['required', 'string', 'max:128']]);
        $needle = trim($data['query']);
        $ticket = Ticket::with(['order.participant', 'event', 'category', 'claim.staff'])
            ->where(fn ($query) => $query->where('bib_number', $needle)->orWhere('qr_token', $needle))
            ->first();

        if (! $ticket) {
            $candidateIds = Ticket::query()
                ->where('event_id', $data['event_id'])
                ->whereHas('order.participant', fn ($participantQuery) => $participantQuery->where('full_name', 'like', '%'.$needle.'%'))
                ->orderBy('bib_number')->limit(11)->pluck('id')->all();
            RpcScanLog::create([
                'staff_id' => $request->user()->id,
                'result' => count($candidateIds) > 10 ? 'too_many_name_matches' : (count($candidateIds) > 1 ? 'name_matches' : (count($candidateIds) === 1 ? 'name_match' : 'invalid')),
                'note' => count($candidateIds) > 1 ? 'multiple name results' : null,
                'scanned_at' => now(),
            ]);
            if (count($candidateIds) > 10) {
                return redirect()->route('rpc.scan', ['event_id' => $data['event_id']])->withErrors(['query' => 'Terlalu banyak hasil. Masukkan nama yang lebih lengkap atau cari berdasarkan BIB.'])->withInput();
            }
            if (count($candidateIds) > 1) {
                return redirect()->route('rpc.scan', ['event_id' => $data['event_id']])->with('rpc_candidate_ids', $candidateIds);
            }
            if (count($candidateIds) === 1) {
                return redirect()->route('rpc.scan', ['event_id' => $data['event_id']])->with('rpc_ticket_id', $candidateIds[0]);
            }

            return redirect()->route('rpc.scan', ['event_id' => $data['event_id']])->withErrors(['query' => 'Tiket tidak ditemukan. Periksa nama atau BIB.'])->withInput();
        }
        $resultCode = 'invalid';
        if ($ticket) {
            $resultCode = match (true) {
                (int) $ticket->event_id !== (int) $data['event_id'] => 'wrong_event',
                $ticket->order?->status === 'REFUNDED' || $ticket->revoked_at !== null => 'refunded',
                $ticket->order?->status !== 'PAID' => 'unpaid',
                $ticket->claim && ! $ticket->claim->revoked_at => 'claimed',
                default => 'valid',
            };
        }

        RpcScanLog::create(['ticket_id' => $ticket?->id, 'staff_id' => $request->user()->id, 'result' => $resultCode, 'scanned_at' => now()]);
        if (! $ticket || (int) $ticket->event_id !== (int) $data['event_id']) {
            return redirect()->route('rpc.scan', ['event_id' => $data['event_id']])->withErrors(['query' => $resultCode === 'wrong_event' ? 'Tiket ini untuk event lain.' : 'Tiket tidak ditemukan.'])->withInput();
        }

        return redirect()->route('rpc.scan', ['event_id' => $data['event_id']])->with('rpc_ticket_id', $ticket->id);
    }

    public function claim(Request $request, Ticket $ticket): RedirectResponse
    {
        $data = $request->validate([
            'event_id' => ['required', 'exists:events,id'],
            'proxy_name' => ['nullable', 'string', 'max:150'],
            'authorization_reference' => ['nullable', 'string', 'max:255'],
            'confirmed' => ['accepted'],
        ]);
        if (! empty($data['proxy_name']) && empty($data['authorization_reference'])) {
            return back()->withErrors(['authorization_reference' => 'Catat nomor/referensi surat kuasa untuk pengambilan oleh wakil.']);
        }

        try {
            DB::transaction(function () use ($ticket, $request, $data): void {
                $lockedTicket = Ticket::query()->whereKey($ticket->id)->lockForUpdate()->firstOrFail();
                $order = Order::query()->whereKey($lockedTicket->order_id)->lockForUpdate()->firstOrFail();
                abort_unless((int) $lockedTicket->event_id === (int) $data['event_id'], 422, 'Tiket ini untuk event lain.');
                abort_unless($order->status === 'PAID' && ! $lockedTicket->revoked_at, 422, 'Tiket belum lunas atau sudah dibatalkan.');
                if (RpcClaim::where('ticket_id', $lockedTicket->id)->whereNull('revoked_at')->exists()) {
                    abort(409, 'Race pack sudah diambil.');
                }

                RpcClaim::updateOrCreate(['ticket_id' => $lockedTicket->id], [
                    'staff_id' => $request->user()->id,
                    'proxy_name' => $data['proxy_name'] ?: null,
                    'authorization_reference' => $data['authorization_reference'] ?: null,
                    'claimed_at' => now(),
                    'revoked_at' => null,
                    'revoked_by' => null,
                    'revocation_reason' => null,
                ]);
                RpcScanLog::create(['ticket_id' => $lockedTicket->id, 'staff_id' => $request->user()->id, 'result' => 'claimed', 'scanned_at' => now()]);
            }, 3);
        } catch (QueryException $exception) {
            return back()->withErrors(['claim' => 'Klaim sudah dicatat petugas lain. Cari ulang tiket untuk melihat status terbaru.']);
        }

        return redirect()->route('rpc.scan', ['event_id' => $data['event_id']])->with('rpc_ticket_id', $ticket->id)->with('status', 'Race pack berhasil dicatat telah diambil.');
    }

    public function revoke(Request $request, Ticket $ticket): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);
        DB::transaction(function () use ($request, $ticket, $data): void {
            $lockedTicket = Ticket::query()->whereKey($ticket->id)->lockForUpdate()->firstOrFail();
            Order::query()->whereKey($lockedTicket->order_id)->lockForUpdate()->firstOrFail();
            $claim = RpcClaim::query()->where('ticket_id', $lockedTicket->id)->whereNull('revoked_at')->lockForUpdate()->firstOrFail();
            $claim->update(['revoked_at' => now(), 'revoked_by' => $request->user()->id, 'revocation_reason' => $data['reason']]);
            DB::table('audit_logs')->insert([
                'user_id' => $request->user()->id,
                'action' => 'rpc.claim.revoked',
                'subject_type' => Ticket::class,
                'subject_id' => $lockedTicket->id,
                'metadata' => json_encode(['reason' => $data['reason']]),
                'ip_address' => $request->ip(),
                'created_at' => now(),
            ]);
        }, 3);

        return back()->with('status', 'Klaim race pack dibatalkan dengan alasan tercatat.');
    }
}
