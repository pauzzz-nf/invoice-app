@extends('layouts.app')

@section('title', 'Dashboard Finansial')

@section('content')
<div class="space-y-8 max-w-7xl mx-auto">

    <!-- Header Section -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-6 border-b border-slate-200">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Dashboard Ringkasan Keuangan</h1>
            <p class="text-xs text-slate-600 mt-1">
                Ikhtisar keuangan dan penerbitan faktur untuk <strong class="text-slate-900">{{ $company?->name }}</strong>
            </p>
        </div>
        <div>
            <a href="{{ route('invoices.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-blue-700 hover:bg-blue-800 text-white font-semibold text-xs transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                Buat Faktur Baru
            </a>
        </div>
    </div>

    <!-- Stat Cards (Quiet Borders, Solid Tones, Tabular Numerals, No Pastel Icon Boxes) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Total Invoiced -->
        <div class="bg-white p-5 rounded-xl border border-slate-200">
            <div class="text-xs font-semibold text-slate-600">Total Faktur Diterbitkan</div>
            <div class="mt-3 text-2xl font-bold text-slate-900 tracking-tight tabular-nums">
                {{ \App\Support\MoneyHelper::fromInt($totalInvoicedCents) }}
            </div>
            <div class="mt-2 text-xs text-slate-600">
                <span class="font-semibold text-slate-900">{{ $counts['all'] }} dokumen</span> tercatat dalam sistem
            </div>
        </div>

        <!-- Total Paid / Received -->
        <div class="bg-white p-5 rounded-xl border border-slate-200">
            <div class="text-xs font-semibold text-slate-600">Pembayaran Diterima</div>
            <div class="mt-3 text-2xl font-bold text-emerald-700 tracking-tight tabular-nums">
                {{ \App\Support\MoneyHelper::fromInt($totalPaidCents) }}
            </div>
            <div class="mt-2 text-xs text-slate-600">
                <span class="font-semibold text-emerald-800">{{ $counts['paid'] }} faktur</span> telah berstatus lunas
            </div>
        </div>

        <!-- Total Pending / Balance Due -->
        <div class="bg-white p-5 rounded-xl border border-slate-200">
            <div class="text-xs font-semibold text-slate-600">Piutang Menunggu Pelunasan</div>
            <div class="mt-3 text-2xl font-bold text-amber-700 tracking-tight tabular-nums">
                {{ \App\Support\MoneyHelper::fromInt($pendingCents) }}
            </div>
            <div class="mt-2 text-xs text-slate-600">
                <span class="font-semibold text-amber-800">{{ $counts['sent'] }} faktur</span> berstatus aktif
            </div>
        </div>

        <!-- Draft Invoices -->
        <div class="bg-white p-5 rounded-xl border border-slate-200">
            <div class="text-xs font-semibold text-slate-600">Draft Belum Terbit</div>
            <div class="mt-3 text-2xl font-bold text-slate-800 tracking-tight tabular-nums">
                {{ $counts['draft'] }} Dokumen
            </div>
            <div class="mt-2 text-xs text-slate-600">
                Menunggu finalisasi nomor seri
            </div>
        </div>
    </div>

    <!-- Recent Invoices Table -->
    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
        <div class="p-5 border-b border-slate-200 flex items-center justify-between">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Aktivitas Invoice Terkini</h2>
                <p class="text-xs text-slate-600 mt-0.5">Daftar transaksi faktur komersial terbaru</p>
            </div>
            <a href="{{ route('invoices.index') }}" class="text-xs font-bold text-blue-700 hover:text-blue-900 flex items-center gap-1">
                Buka Semua Invoice
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-[11px] font-bold text-slate-600 uppercase tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="py-3 px-5">No. Invoice</th>
                        <th class="py-3 px-5">Klien / Customer</th>
                        <th class="py-3 px-5">Tgl Terbit</th>
                        <th class="py-3 px-5">Jatuh Tempo</th>
                        <th class="py-3 px-5 text-right">Total Tagihan</th>
                        <th class="py-3 px-5 text-center">Status</th>
                        <th class="py-3 px-5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($recentInvoices as $inv)
                    <tr class="hover:bg-slate-50 transition-colors">
                        <td class="py-3.5 px-5 font-bold text-slate-900 font-mono">
                            {{ $inv->invoice_number ?? 'DRAFT' }}
                        </td>
                        <td class="py-3.5 px-5 font-medium text-slate-900">
                            {{ $inv->client?->name ?? 'Guest Client' }}
                        </td>
                        <td class="py-3.5 px-5 text-slate-600">
                            {{ $inv->issue_date ? $inv->issue_date->format('d M Y') : '-' }}
                        </td>
                        <td class="py-3.5 px-5 text-slate-600">
                            {{ $inv->due_date ? $inv->due_date->format('d M Y') : '-' }}
                        </td>
                        <td class="py-3.5 px-5 text-right font-bold text-slate-900 font-mono tabular-nums">
                            {{ \App\Support\MoneyHelper::format($inv->total_amount) }}
                        </td>
                        <td class="py-3.5 px-5 text-center">
                            @php
                                $badgeStyle = match($inv->status->value) {
                                    'Paid' => 'bg-emerald-50 text-emerald-800 border-emerald-300',
                                    'Sent' => 'bg-blue-50 text-blue-800 border-blue-300',
                                    'Overdue' => 'bg-red-50 text-red-800 border-red-300',
                                    default => 'bg-slate-100 text-slate-700 border-slate-300',
                                };
                            @endphp
                            <span class="inline-flex px-2 py-0.5 text-[10px] font-bold rounded border {{ $badgeStyle }}">
                                {{ $inv->status->value }}
                            </span>
                        </td>
                        <td class="py-3.5 px-5 text-right">
                            <a href="{{ route('invoices.show', $inv) }}" class="inline-flex items-center text-xs font-semibold text-blue-700 hover:text-blue-900">
                                Rincian &rarr;
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="py-8 text-center text-slate-500">
                            Belum ada invoice yang dicatat.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
