<?php

namespace App\Filament\Widgets;

use App\Models\Event;
use App\Models\Order;
use App\Models\Ticket;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class PbrcOverview extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $revenue = (int) Order::where('status', Order::PAID)->sum('total_amount');
        $waitingRpc = Ticket::whereHas('order', fn ($q) => $q->where('status', Order::PAID))
            ->whereDoesntHave('claim', fn ($q) => $q->whereNull('revoked_at'))->count();

        return [
            Stat::make('Event dipublikasikan', Event::where('status', 'published')->count())->description('Event PBRC'),
            Stat::make('Pesanan menunggu bayar', Order::where('status', Order::PENDING)->count())->description('Kuota ditahan'),
            Stat::make('Pesanan lunas', Order::where('status', Order::PAID)->count())->description('Pembayaran terverifikasi'),
            Stat::make('Tiket belum diambil', $waitingRpc)->description('Klaim RPC'),
            Stat::make('Pendapatan tercatat', 'Rp'.number_format($revenue, 0, ',', '.'))->description('Pesanan lunas'),
            Stat::make('Perlu tinjauan', Order::where('status', Order::REVIEW)->count())->description('Tindak lanjut Admin'),
            Stat::make('Gagal di antrean', DB::table('failed_jobs')->count())->description('Perlu pemeriksaan operasional'),
        ];
    }
}
