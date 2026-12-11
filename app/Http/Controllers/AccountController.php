<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Support\TicketQrCode;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class AccountController extends Controller
{
    public function orders(Request $request): View
    {
        $orders = $request->user()->orders()->with(['event', 'category', 'ticket'])->latest()->paginate(12);

        return view('account.orders', compact('orders'));
    }

    public function profile(Request $request): View
    {
        return view('account.profile', ['user' => $request->user()]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:150']]);
        $request->user()->update($data);

        return back()->with('status', 'Profil berhasil diperbarui.');
    }

    public function ticket(Request $request, Ticket $ticket): View
    {
        $ticket->load(['order.event', 'order.category', 'order.participant', 'claim']);
        abort_unless($ticket->order?->user_id === $request->user()->id || $request->user()->role === 'admin', 403);
        abort_unless($ticket->order?->status === 'PAID' && ! $ticket->revoked_at, 404);
        $qrSvg = TicketQrCode::svg($ticket->qr_token);

        return view('account.ticket', compact('ticket', 'qrSvg'));
    }

    public function ticketPdf(Request $request, Ticket $ticket): Response
    {
        $ticket->load(['order.event', 'order.category', 'order.participant']);
        abort_unless($ticket->order?->user_id === $request->user()->id || $request->user()->role === 'admin', 403);
        abort_unless($ticket->order?->status === 'PAID' && ! $ticket->revoked_at, 404);
        $qrData = TicketQrCode::dataUri($ticket->qr_token, 190);

        return Pdf::loadView('account.ticket-pdf', compact('ticket', 'qrData'))
            ->setPaper('a5', 'portrait')
            ->download('PBRC-'.$ticket->bib_number.'.pdf');
    }

    public function bibPdf(Request $request, Ticket $ticket): Response
    {
        $ticket->load(['order.event', 'order.participant', 'category']);
        abort_unless($ticket->order?->user_id === $request->user()->id || $request->user()->role === 'admin', 403);
        abort_unless($ticket->order?->status === 'PAID' && ! $ticket->revoked_at, 404);
        $qrData = TicketQrCode::dataUri($ticket->qr_token, 220);

        return Pdf::loadView('account.ticket-bib-pdf', compact('ticket', 'qrData'))
            ->setPaper('a5', 'landscape')
            ->download('PBRC-BIB-'.$ticket->bib_number.'.pdf');
    }
}
