<x-filament-panels::page>
    <div class="space-y-6">
        <section class="flex flex-col gap-4 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900 sm:flex-row sm:items-center sm:justify-between sm:p-6">
            <div>
                <p class="text-sm font-semibold uppercase tracking-wide text-primary-600">Keuangan PBRC</p>
                <h2 class="mt-1 text-2xl font-bold tracking-tight">Laporan transaksi</h2>
                <p class="mt-1 text-sm text-gray-500">Ringkasan hanya mencakup pesanan yang sudah lunas.</p>
            </div>
            <a class="fi-btn fi-btn-color-primary fi-btn-size-md" href="{{ route('admin.reports.export') }}">
                <span class="fi-btn-label">Ekspor semua peserta (.xlsx)</span>
            </a>
        </section>

        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Ringkasan keuangan">
            @foreach([
                ['Pesanan lunas', number_format($ticketCount, 0, ',', '.'), 'Jumlah tiket yang sudah dibayar'],
                ['Nilai tiket', 'Rp'.number_format($ticketRevenue, 0, ',', '.'), 'Sebelum biaya layanan'],
                ['Biaya layanan', 'Rp'.number_format($serviceFee, 0, ',', '.'), 'Dibebankan pada pesanan'],
                ['Total dibayar', 'Rp'.number_format($grossTotal, 0, ',', '.'), 'Nilai total pesanan lunas'],
            ] as [$label, $value, $hint])
                <article class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                    <p class="text-sm font-medium text-gray-500">{{ $label }}</p>
                    <p class="mt-3 text-2xl font-bold tracking-tight text-gray-950 dark:text-white">{{ $value }}</p>
                    <p class="mt-2 text-xs text-gray-500">{{ $hint }}</p>
                </article>
            @endforeach
        </section>

        <section class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900 sm:p-6">
            <div class="mb-4">
                <h3 class="text-lg font-semibold">Ekspor peserta per event</h3>
                <p class="mt-1 text-sm text-gray-500">Pilih satu event untuk mengunduh daftar pesertanya.</p>
            </div>
            @if($events->isNotEmpty())
                <form action="{{ route('admin.reports.export') }}" method="GET" class="flex flex-col gap-3 sm:max-w-2xl sm:flex-row">
                    <x-filament::input.wrapper class="flex-1">
                        <x-filament::input.select id="report-event" name="event_id" aria-label="Pilih event" required>
                            <option value="">Pilih event…</option>
                            @foreach($events as $event)
                                <option value="{{ $event->id }}">{{ $event->name }}</option>
                            @endforeach
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                    <button class="fi-btn fi-btn-color-gray fi-btn-size-md" type="submit">
                        <span class="fi-btn-label">Unduh Excel event</span>
                    </button>
                </form>
            @else
                <p class="rounded-xl bg-gray-50 p-4 text-sm text-gray-500 dark:bg-gray-800">Belum ada event untuk diekspor.</p>
            @endif
        </section>

        <section class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
            <div class="border-b border-gray-200 p-5 dark:border-gray-800 sm:p-6">
                <h3 class="text-lg font-semibold">Rincian penjualan per metode pembayaran</h3>
                <p class="mt-1 text-sm text-gray-500">Estimasi biaya gateway hanya tersedia setelah tarif dikonfigurasi.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[760px] text-left text-sm">
                    <thead class="bg-gray-50 text-xs uppercase tracking-wide text-gray-500 dark:bg-gray-800/70">
                        <tr><th class="px-5 py-3">Metode</th><th class="px-5 py-3 text-right">Pesanan</th><th class="px-5 py-3 text-right">Nilai tiket</th><th class="px-5 py-3 text-right">Biaya layanan</th><th class="px-5 py-3 text-right">Total</th><th class="px-5 py-3 text-right">Estimasi gateway</th></tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse($byMethod as $method)
                            <tr>
                                <td class="px-5 py-4 font-medium">{{ $method->payment_type ?: 'Belum tercatat' }}</td>
                                <td class="px-5 py-4 text-right tabular-nums">{{ number_format($method->ticket_count, 0, ',', '.') }}</td>
                                <td class="px-5 py-4 text-right tabular-nums">Rp{{ number_format($method->ticket_revenue, 0, ',', '.') }}</td>
                                <td class="px-5 py-4 text-right tabular-nums">Rp{{ number_format($method->service_fee, 0, ',', '.') }}</td>
                                <td class="px-5 py-4 text-right font-semibold tabular-nums">Rp{{ number_format($method->gross_total, 0, ',', '.') }}</td>
                                <td class="px-5 py-4 text-right text-gray-500">{{ $method->gateway_estimate === null ? 'Belum dikonfigurasi' : 'Rp'.number_format($method->gateway_estimate, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td class="px-5 py-10 text-center text-gray-500" colspan="6">Belum ada transaksi lunas.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
            <div class="border-b border-gray-200 p-5 dark:border-gray-800 sm:p-6">
                <h3 class="text-lg font-semibold">Penjualan per event dan kategori</h3>
                <p class="mt-1 text-sm text-gray-500">Gunakan rincian ini untuk melihat kategori yang paling banyak terjual.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[720px] text-left text-sm">
                    <thead class="bg-gray-50 text-xs uppercase tracking-wide text-gray-500 dark:bg-gray-800/70">
                        <tr><th class="px-5 py-3">Event</th><th class="px-5 py-3">Kategori</th><th class="px-5 py-3 text-right">Tiket lunas</th><th class="px-5 py-3 text-right">Nilai tiket</th><th class="px-5 py-3 text-right">Biaya layanan</th><th class="px-5 py-3 text-right">Total</th></tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse($rows as $row)
                            <tr>
                                <td class="px-5 py-4 font-medium">{{ $row->event_name }}</td>
                                <td class="px-5 py-4">{{ $row->category_name }}</td>
                                <td class="px-5 py-4 text-right tabular-nums">{{ number_format($row->ticket_count, 0, ',', '.') }}</td>
                                <td class="px-5 py-4 text-right tabular-nums">Rp{{ number_format($row->ticket_revenue, 0, ',', '.') }}</td>
                                <td class="px-5 py-4 text-right tabular-nums">Rp{{ number_format($row->service_fee, 0, ',', '.') }}</td>
                                <td class="px-5 py-4 text-right font-semibold tabular-nums">Rp{{ number_format($row->gross_total, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td class="px-5 py-10 text-center text-gray-500" colspan="6">Belum ada transaksi lunas.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <p class="text-xs leading-5 text-gray-500">Biaya gateway merupakan estimasi berdasarkan tarif yang dikonfigurasi. Biaya final mengikuti laporan transaksi Midtrans.</p>
    </div>
</x-filament-panels::page>
