@extends('layouts.app')

@section('title', 'Daftar Invoice')

@section('content')
<div class="space-y-6 max-w-7xl mx-auto">

    <!-- Top Header -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-6 border-b border-slate-200">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Manajemen Invoice</h1>
            <p class="text-xs text-slate-600 mt-1">Daftar arsip faktur resmi, status penagihan, dan unduhan dokumen PDF</p>
        </div>
        <a href="{{ route('invoices.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-blue-700 hover:bg-blue-800 text-white font-semibold text-xs transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
            Buat Invoice Baru
        </a>
    </div>

    <!-- Filters & Search Bar -->
    <div class="bg-white p-3.5 rounded-xl border border-slate-200 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <!-- Status Tabs -->
        <div class="flex items-center gap-1 overflow-x-auto pb-1 md:pb-0">
            @php
                $tabs = [
                    'all' => 'Semua',
                    'Draft' => 'Draft',
                    'Sent' => 'Sent (Aktif)',
                    'Paid' => 'Lunas',
                    'Overdue' => 'Jatuh Tempo',
                ];
            @endphp
            @foreach($tabs as $val => $label)
                <a href="{{ route('invoices.index', ['status' => $val, 'search' => $search]) }}"
                   class="px-3 py-1.5 rounded-lg text-xs font-semibold whitespace-nowrap transition-colors {{ $currentStatus === $val ? 'bg-slate-900 text-white' : 'text-slate-700 hover:bg-slate-100' }}">
                   {{ $label }}
                </a>
            @endforeach
        </div>

        <!-- Search Form -->
        <form action="{{ route('invoices.index') }}" method="GET" class="flex items-center gap-2">
            <input type="hidden" name="status" value="{{ $currentStatus }}">
            <div class="relative w-full md:w-64">
                <input type="text" name="search" value="{{ $search }}" placeholder="Cari no. faktur / klien..."
                    class="w-full pl-8 pr-3 py-1.5 rounded-lg bg-slate-50 border border-slate-300 text-xs text-slate-900 placeholder-slate-500 focus:outline-none focus:bg-white focus:border-blue-600 transition-colors">
                <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
            </div>
            @if($search)
                <a href="{{ route('invoices.index', ['status' => $currentStatus]) }}" class="px-2 py-1.5 text-xs text-slate-600 hover:text-slate-900">Reset</a>
            @endif
        </form>
    </div>

    <!-- Invoices Table -->
    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-[11px] font-bold text-slate-600 uppercase tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="py-3 px-5">No. Invoice</th>
                        <th class="py-3 px-5">Klien / Customer</th>
                        <th class="py-3 px-5">Tgl Terbit</th>
                        <th class="py-3 px-5">Jatuh Tempo</th>
                        <th class="py-3 px-5 text-right">Total Tagihan</th>
                        <th class="py-3 px-5 text-right">Sisa Piutang</th>
                        <th class="py-3 px-5 text-center">Status</th>
                        <th class="py-3 px-5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($invoices as $inv)
                    <tr class="hover:bg-slate-50 transition-colors">
                        <td class="py-3.5 px-5 font-bold text-slate-900 font-mono">
                            {{ $inv->invoice_number ?? 'DRAFT' }}
                            @if($inv->po_number)
                                <div class="text-[10px] text-slate-500 font-normal">PO: {{ $inv->po_number }}</div>
                            @endif
                        </td>
                        <td class="py-3.5 px-5">
                            <div class="font-bold text-slate-900">{{ $inv->client?->name ?? 'Guest Client' }}</div>
                            <div class="text-[11px] text-slate-500">{{ $inv->client?->email ?? '' }}</div>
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
                        <td class="py-3.5 px-5 text-right font-bold font-mono tabular-nums {{ $inv->balance->getMinorAmount()->toInt() > 0 ? 'text-amber-800' : 'text-emerald-800' }}">
                            {{ \App\Support\MoneyHelper::format($inv->balance) }}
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
                        <td class="py-3.5 px-5 text-right space-x-1.5 whitespace-nowrap">
                            <a href="{{ route('invoices.show', $inv) }}" class="p-1.5 text-slate-600 hover:text-blue-700 hover:bg-slate-100 rounded inline-flex items-center" title="Buka Detail">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                            </a>
                            <a href="{{ route('invoices.pdf.download', $inv) }}" target="_blank" class="p-1.5 text-slate-600 hover:text-emerald-700 hover:bg-slate-100 rounded inline-flex items-center" title="Unduh PDF Resmi">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2-2z"></path></svg>
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="py-10 text-center text-slate-500">
                            Tidak ada invoice yang ditemukan.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($invoices->hasPages())
            <div class="p-4 border-t border-slate-200">
                {{ $invoices->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
