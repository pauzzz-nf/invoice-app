@extends('layouts.app')

@section('title', 'Invoice #' . ($invoice->invoice_number ?? 'DRAFT'))

@section('content')
<div class="max-w-5xl mx-auto space-y-6" x-data="{ paymentModal: false }">

    <!-- Top Action Bar -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-6 border-b border-slate-200">
        <div>
            <div class="flex items-center gap-2 text-xs text-slate-500 mb-1">
                <a href="{{ route('invoices.index') }}" class="hover:underline">Invoices</a>
                <span>&rsaquo;</span>
                <span class="font-mono font-semibold text-slate-700">#{{ $invoice->invoice_number ?? 'DRAFT' }}</span>
            </div>
            <div class="flex items-center gap-3">
                <h1 class="text-2xl font-bold text-slate-900 tracking-tight">
                    Invoice {{ $invoice->invoice_number ?? 'DRAFT' }}
                </h1>
                @php
                    $badgeStyle = match($invoice->status->value) {
                        'Paid' => 'bg-emerald-50 text-emerald-800 border-emerald-300',
                        'Sent' => 'bg-blue-50 text-blue-800 border-blue-300',
                        'Overdue' => 'bg-red-50 text-red-800 border-red-300',
                        default => 'bg-slate-100 text-slate-700 border-slate-300',
                    };
                @endphp
                <span class="px-2.5 py-0.5 text-xs font-bold rounded border {{ $badgeStyle }}">
                    {{ $invoice->status->value }}
                </span>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <!-- Download PDF Button -->
            <a href="{{ route('invoices.pdf.download', $invoice) }}" target="_blank"
               class="px-4 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white font-semibold text-xs flex items-center gap-2 transition-colors">
                <svg class="w-4 h-4 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2-2z"></path></svg>
                Unduh PDF Resmi
            </a>

            <!-- Finalize Action if Draft -->
            @if($invoice->isEditable())
                <form action="{{ route('invoices.finalize', $invoice) }}" method="POST" onsubmit="return confirm('Finalisasi faktur ini? Nomor resmi akan diterbitkan dan dokumen akan terkunci dari pengeditan.')">
                    @csrf
                    <button type="submit" class="px-4 py-2 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white font-semibold text-xs flex items-center gap-2 transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                        Finalisasi & Terbitkan
                    </button>
                </form>

                <form action="{{ route('invoices.destroy', $invoice) }}" method="POST" onsubmit="return confirm('Hapus draft invoice ini?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="p-2 rounded-lg text-red-700 hover:bg-red-50 border border-red-200 text-xs font-semibold" title="Hapus Draft">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                    </button>
                </form>
            @else
                <!-- Catat Pembayaran Button -->
                <button type="button" @click="paymentModal = true"
                    class="px-4 py-2 rounded-lg bg-blue-700 hover:bg-blue-800 text-white font-semibold text-xs flex items-center gap-2 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                    Catat Pembayaran
                </button>
            @endif
        </div>
    </div>

    <!-- Official Invoice Document Sheet (Solid Flat Border, High Ink Contrast) -->
    <div class="bg-white rounded-xl border border-slate-300 p-8 sm:p-12 text-slate-900 text-xs">
        
        <!-- Header Perusahaan -->
        <div class="flex flex-col sm:flex-row justify-between items-start pb-8 border-b border-slate-200 gap-6">
            <div>
                <div class="text-xl font-bold text-slate-900">
                    {{ $invoice->company?->name ?? 'PT Solusi Teknologi' }}
                </div>
                @if($invoice->company?->legal_name)
                    <div class="text-xs text-slate-600 font-medium">{{ $invoice->company->legal_name }}</div>
                @endif
                <div class="text-xs text-slate-600 mt-2 space-y-0.5">
                    <div>{{ $invoice->company?->address ?? 'Jakarta, Indonesia' }}</div>
                    <div>{{ $invoice->company?->phone }} | {{ $invoice->company?->email }}</div>
                    @if($invoice->company?->npwp)
                        <div class="font-semibold text-slate-800 mt-1">NPWP: {{ $invoice->company->npwp }}</div>
                    @endif
                </div>
            </div>

            <div class="sm:text-right">
                <div class="text-2xl font-bold text-slate-900">INVOICE</div>
                <div class="text-xs font-mono font-bold text-slate-700 mt-1">#{{ $invoice->invoice_number ?? 'DRAFT' }}</div>
                @if($invoice->po_number)
                    <div class="text-xs text-slate-600 font-medium">Ref PO: {{ $invoice->po_number }}</div>
                @endif
            </div>
        </div>

        <!-- Bill To & Metadata -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-8 py-8 border-b border-slate-200">
            <div class="bg-slate-50 p-4 rounded-lg border border-slate-200">
                <div class="text-[10px] font-semibold uppercase text-slate-500 mb-1.5">Ditujukan Kepada:</div>
                <div class="text-sm font-bold text-slate-900">{{ $invoice->client?->name ?? 'Guest Client' }}</div>
                @if($invoice->client?->pic_name)
                    <div class="text-xs text-slate-700 font-medium mt-0.5">Attn: {{ $invoice->client->pic_name }}</div>
                @endif
                <div class="text-xs text-slate-600 mt-1.5">
                    {{ $invoice->client?->address }}
                    @if($invoice->client?->city), {{ $invoice->client->city }}@endif
                    @if($invoice->client?->postal_code) {{ $invoice->client->postal_code }}@endif
                </div>
                @if($invoice->client?->vat_number)
                    <div class="text-xs font-semibold text-slate-700 mt-1.5">NPWP: {{ $invoice->client->vat_number }}</div>
                @endif
            </div>

            <div class="space-y-2 sm:text-right sm:pl-10">
                <div class="flex justify-between sm:justify-end gap-6 text-xs">
                    <span class="text-slate-500">Tanggal Terbit:</span>
                    <span class="font-bold text-slate-900">{{ $invoice->issue_date ? $invoice->issue_date->format('d F Y') : '-' }}</span>
                </div>
                <div class="flex justify-between sm:justify-end gap-6 text-xs">
                    <span class="text-slate-500">Jatuh Tempo:</span>
                    <span class="font-bold text-red-700">{{ $invoice->due_date ? $invoice->due_date->format('d F Y') : '-' }}</span>
                </div>
                <div class="flex justify-between sm:justify-end gap-6 text-xs">
                    <span class="text-slate-500">Mata Uang:</span>
                    <span class="font-bold text-slate-900">{{ $invoice->currency ?? 'IDR' }}</span>
                </div>
            </div>
        </div>

        <!-- Line Items Table -->
        <div class="py-6 overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="bg-slate-900 text-white text-[10px] font-bold uppercase">
                        <th class="py-2.5 px-3">No</th>
                        <th class="py-2.5 px-3">Deskripsi Barang / Jasa</th>
                        <th class="py-2.5 px-3 text-center">Qty</th>
                        <th class="py-2.5 px-3 text-center">Satuan</th>
                        <th class="py-2.5 px-3 text-right">Harga Satuan</th>
                        <th class="py-2.5 px-3 text-right">Subtotal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @foreach($invoice->items as $idx => $item)
                    <tr>
                        <td class="py-3 px-3 text-slate-500 font-mono">{{ $idx + 1 }}</td>
                        <td class="py-3 px-3">
                            <div class="font-bold text-slate-900">{{ $item->description }}</div>
                            @if($item->discount_percent > 0)
                                <div class="text-[10px] text-emerald-700 font-semibold">Diskon {{ $item->discount_percent }}%</div>
                            @endif
                        </td>
                        <td class="py-3 px-3 text-center font-mono tabular-nums text-slate-800">{{ $item->quantity }}</td>
                        <td class="py-3 px-3 text-center text-slate-600">{{ $item->unit ?? 'Unit' }}</td>
                        <td class="py-3 px-3 text-right font-mono tabular-nums text-slate-700">{{ \App\Support\MoneyHelper::format($item->unit_price) }}</td>
                        <td class="py-3 px-3 text-right font-bold font-mono tabular-nums text-slate-900">{{ \App\Support\MoneyHelper::format($item->subtotal) }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- Totals & Payment Details -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-8 pt-6 border-t border-slate-200">
            <!-- Left: Bank Info & Terbilang -->
            <div class="space-y-3">
                <div class="bg-slate-50 p-4 rounded-lg border border-slate-200 text-xs">
                    <div class="text-[10px] font-semibold uppercase text-slate-500 mb-1.5">Instruksi Pembayaran:</div>
                    <div class="font-bold text-slate-900">{{ $invoice->company?->bank_name ?? 'Bank Central Asia (BCA)' }}</div>
                    <div class="text-sm font-bold font-mono text-blue-900 mt-0.5">
                        {{ $invoice->company?->bank_account_number ?? '123-456-7890' }}
                    </div>
                    <div class="text-slate-600 mt-0.5">A.N. {{ $invoice->company?->bank_account_holder ?? $invoice->company?->name }}</div>
                </div>

                <div class="bg-blue-50 border border-blue-200 p-3 rounded-lg text-xs text-blue-950">
                    <strong>Terbilang:</strong> {{ $terbilang }}
                </div>
            </div>

            <!-- Right: Calculation Breakdown -->
            <div class="space-y-1.5 text-xs">
                <div class="flex justify-between py-1">
                    <span class="text-slate-600">Subtotal</span>
                    <span class="font-bold font-mono tabular-nums text-slate-900">{{ \App\Support\MoneyHelper::format($invoice->subtotal_amount) }}</span>
                </div>
                @if($invoice->discount_amount && $invoice->discount_amount->getMinorAmount()->toInt() > 0)
                <div class="flex justify-between py-1 text-red-700">
                    <span>Diskon</span>
                    <span class="font-mono tabular-nums">- {{ \App\Support\MoneyHelper::format($invoice->discount_amount) }}</span>
                </div>
                @endif
                @if($invoice->tax_amount && $invoice->tax_amount->getMinorAmount()->toInt() > 0)
                <div class="flex justify-between py-1">
                    <span class="text-slate-600">PPN ({{ $invoice->tax_rate }}%)</span>
                    <span class="font-bold font-mono tabular-nums text-slate-900">{{ \App\Support\MoneyHelper::format($invoice->tax_amount) }}</span>
                </div>
                @endif
                <div class="flex justify-between py-2 border-t-2 border-slate-900 text-sm font-bold text-slate-900">
                    <span>TOTAL TAGIHAN</span>
                    <span class="font-mono tabular-nums">{{ \App\Support\MoneyHelper::format($invoice->total_amount) }}</span>
                </div>

                @if($invoice->payments->count() > 0)
                <div class="flex justify-between py-1 text-emerald-800 font-semibold border-t border-slate-200">
                    <span>Total Telah Dibayar</span>
                    <span class="font-mono tabular-nums">{{ \App\Support\MoneyHelper::fromInt((int)$invoice->payments()->sum('amount')) }}</span>
                </div>
                <div class="flex justify-between py-1.5 text-red-800 font-bold text-xs bg-red-50 px-2.5 rounded">
                    <span>Sisa Tagihan</span>
                    <span class="font-mono tabular-nums">{{ \App\Support\MoneyHelper::format($invoice->balance) }}</span>
                </div>
                @endif
            </div>
        </div>

        <!-- Document Verification QR Stamp -->
        <div class="mt-8 pt-6 border-t border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                <div class="border border-slate-300 p-2 rounded bg-white">
                    {!! $qrSvg !!}
                </div>
                <div class="text-xs">
                    <div class="font-bold text-slate-900">Verifikasi Dokumen Resmi</div>
                    <div class="text-slate-600 text-[11px] mt-0.5">Pindai QR Code untuk memastikan keaslian dokumen di server.</div>
                    <a href="{{ $verifyUrl }}" target="_blank" class="text-blue-700 hover:underline text-[11px] font-semibold mt-1 inline-block">
                        Buka Halaman Verifikasi Publik &rarr;
                    </a>
                </div>
            </div>

            <div class="text-center sm:text-right">
                <div class="text-xs text-slate-500">Diterbitkan oleh:</div>
                <div class="text-xs font-bold text-slate-900 mt-0.5">{{ $invoice->company?->name }}</div>
                <div class="text-[10px] text-slate-500 mt-6">Finance & Billing Department</div>
            </div>
        </div>

    </div>

    <!-- Payments Section -->
    <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="text-sm font-bold text-slate-900">Riwayat Pembayaran Masuk</h2>
            <button type="button" @click="paymentModal = true" class="text-xs font-bold text-blue-700 hover:text-blue-900">
                + Tambah Pembayaran
            </button>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-[10px] font-bold uppercase text-slate-600 border-b border-slate-200">
                    <tr>
                        <th class="py-2.5 px-4">Tgl Pembayaran</th>
                        <th class="py-2.5 px-4">Metode</th>
                        <th class="py-2.5 px-4">Nomor Referensi</th>
                        <th class="py-2.5 px-4 text-right">Jumlah Dibayar</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($invoice->payments as $payment)
                    <tr>
                        <td class="py-3 px-4 font-medium text-slate-900">{{ $payment->paid_at ? $payment->paid_at->format('d M Y') : '-' }}</td>
                        <td class="py-3 px-4 text-slate-700">{{ $payment->method }}</td>
                        <td class="py-3 px-4 text-slate-500 font-mono">{{ $payment->reference ?: '-' }}</td>
                        <td class="py-3 px-4 text-right font-bold font-mono tabular-nums text-emerald-800">{{ \App\Support\MoneyHelper::format($payment->amount) }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" class="py-6 text-center text-slate-500">Belum ada pembayaran yang dicatat untuk invoice ini.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Catat Pembayaran (No Backdrop Blur, Solid Flat Container) -->
    <div x-show="paymentModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-900/60">
        <div class="bg-white rounded-xl max-w-md w-full p-6 border border-slate-200 relative" @click.away="paymentModal = false">
            <div class="flex items-center justify-between pb-3 border-b border-slate-200">
                <h3 class="text-sm font-bold text-slate-900">Catat Pembayaran Masuk</h3>
                <button type="button" @click="paymentModal = false" class="text-slate-400 hover:text-slate-700">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>

            <form action="{{ route('payments.store', $invoice) }}" method="POST" class="space-y-4 mt-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Jumlah Nominal (Rp) <span class="text-red-600">*</span></label>
                    <input type="number" name="amount" value="{{ $invoice->balance->getMinorAmount()->toInt() / 100 }}" required min="1"
                        class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-xs font-bold font-mono tabular-nums text-slate-900 focus:outline-none focus:border-blue-700">
                    <p class="text-[11px] text-slate-500 mt-1">Sisa tagihan: {{ \App\Support\MoneyHelper::format($invoice->balance) }}</p>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Pembayaran <span class="text-red-600">*</span></label>
                    <input type="date" name="paid_at" value="{{ date('Y-m-d') }}" required
                        class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-xs text-slate-900 focus:outline-none focus:border-blue-700">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Metode Pembayaran <span class="text-red-600">*</span></label>
                    <select name="method" required class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-xs text-slate-900 focus:outline-none focus:border-blue-700">
                        <option value="Transfer Bank">Transfer Bank</option>
                        <option value="Tunai / Cash">Tunai / Cash</option>
                        <option value="Giro / Cek">Giro / Cek</option>
                        <option value="QRIS / Payment Gateway">QRIS / Payment Gateway</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">No. Referensi / Bukti Transfer</label>
                    <input type="text" name="reference" placeholder="Contoh: TRF-20261031-889"
                        class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-xs font-mono text-slate-900 focus:outline-none focus:border-blue-700">
                </div>

                <div class="pt-4 flex items-center justify-end gap-2 border-t border-slate-200">
                    <button type="button" @click="paymentModal = false" class="px-3.5 py-1.5 rounded-lg border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-100">
                        Batal
                    </button>
                    <button type="submit" class="px-4 py-1.5 rounded-lg bg-blue-700 hover:bg-blue-800 text-white text-xs font-semibold">
                        Simpan Pembayaran
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
