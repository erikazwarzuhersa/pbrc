<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Order;
use App\Models\RpcClaim;
use App\Models\Ticket;
use Illuminate\View\View;

class StaffDashboardController extends Controller
{
    public function index(): View
    {
        $events = Event::query()
            ->whereIn('status', ['published', 'closed', 'completed'])
            ->withCount(['orders as paid_order_count' => fn ($query) => $query->where('status', Order::PAID)])
            ->orderByDesc('event_at')
            ->get()
            ->map(function (Event $event): Event {
                $event->checked_in_count = RpcClaim::query()
                    ->whereNull('revoked_at')
                    ->whereHas('ticket', fn ($query) => $query->where('event_id', $event->id)->whereHas('order', fn ($orders) => $orders->where('status', Order::PAID)))
                    ->count();
                $event->valid_ticket_count = Ticket::query()
                    ->where('event_id', $event->id)
                    ->whereNull('revoked_at')
                    ->whereHas('order', fn ($query) => $query->where('status', Order::PAID))
                    ->count();

                return $event;
            });

        return view('rpc.dashboard', compact('events'));
    }

    public function checkins(Event $event): View
    {
        abort_unless(in_array($event->status, ['published', 'closed', 'completed'], true), 404);
        $checkins = RpcClaim::query()
            ->with(['ticket.order.participant', 'ticket.category', 'staff'])
            ->whereNull('revoked_at')
            ->whereHas('ticket', fn ($query) => $query->where('event_id', $event->id)->whereHas('order', fn ($orders) => $orders->where('status', Order::PAID)))
            ->orderByDesc('claimed_at')
            ->paginate(50);

        return view('rpc.checkins', compact('event', 'checkins'));
    }
}
