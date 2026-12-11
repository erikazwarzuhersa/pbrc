<?php

namespace App\Filament\Pages;

use App\Models\Event;
use App\Models\Order;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;

class Reports extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?string $navigationLabel = 'Laporan';

    protected static string|\UnitEnum|null $navigationGroup = 'Keuangan';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.reports';

    protected function getViewData(): array
    {
        $rows = DB::table('orders')->join('events', 'orders.event_id', '=', 'events.id')
            ->join('ticket_categories', 'orders.category_id', '=', 'ticket_categories.id')
            ->where('orders.status', Order::PAID)
            ->select('events.id as event_id', 'events.name as event_name', 'ticket_categories.name as category_name',
                DB::raw('COUNT(orders.id) as ticket_count'), DB::raw('SUM(orders.ticket_price) as ticket_revenue'),
                DB::raw('SUM(orders.service_fee) as service_fee'), DB::raw('SUM(orders.total_amount) as gross_total'))
            ->groupBy('events.id', 'events.name', 'ticket_categories.name')->orderBy('events.name')->get();
        $byMethod = DB::table('orders')->where('status', Order::PAID)
            ->selectRaw('payment_type, COUNT(*) as ticket_count, SUM(ticket_price) as ticket_revenue, SUM(service_fee) as service_fee, SUM(total_amount) as gross_total')
            ->groupBy('payment_type')->orderBy('payment_type')->get();
        $byMethod->transform(function ($row): object {
            $estimate = config('pbrc.gateway_estimates.'.strtolower((string) $row->payment_type));
            $configured = is_array($estimate) && is_numeric($estimate['percent'] ?? null) && is_numeric($estimate['fixed'] ?? null);
            $row->gateway_estimate = $configured
                ? (int) round($row->gross_total * ((float) $estimate['percent'] / 100) + (float) $estimate['fixed'])
                : null;

            return $row;
        });

        return [
            'rows' => $rows,
            'events' => Event::query()->orderByDesc('event_at')->get(['id', 'name']),
            'byMethod' => $byMethod,
            'ticketCount' => $rows->sum('ticket_count'),
            'ticketRevenue' => $rows->sum('ticket_revenue'),
            'serviceFee' => $rows->sum('service_fee'),
            'grossTotal' => $rows->sum('gross_total'),
        ];
    }
}
