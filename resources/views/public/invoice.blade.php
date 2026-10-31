<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Dokumen Resmi - Invoice {{ $invoice->invoice_number }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        .font-mono { font-family: 'JetBrains Mono', monospace; }
    </style>
</head>
<body class="bg-slate-950 flex items-center justify-center min-h-screen p-4 antialiased text-slate-900">
    <div class="bg-white border border-slate-200 rounded-xl w-full max-w-lg p-8 sm:p-10 relative">
        
        <!-- Header Verification Mark -->
        <div class="flex items-start justify-between pb-6 border-b border-slate-200">
            <div>
                <div class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded border border-emerald-300 bg-emerald-50 text-emerald-800 text-[11px] font-mono font-medium tracking-wide uppercase mb-2">
                    <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                    Dokumen Resmi Terverifikasi
                </div>
                <h1 class="text-xl font-bold text-slate-900 tracking-tight">Autentikasi Dokumen Faktur</h1>
                <p class="text-xs text-slate-600 mt-0.5">Dokumen terdaftar sah pada pangkalan data penagihan korporat.</p>
            </div>
            <div class="w-10 h-10 border border-slate-200 bg-slate-50 flex items-center justify-center font-mono text-xs font-bold text-slate-700 rounded">
                SEC
            </div>
        </div>

        <!-- Ledger Information Card -->
        <div class="mt-6 rounded-lg border border-slate-200 divide-y divide-slate-100 bg-slate-50 text-xs">
            <div class="flex justify-between items-center py-2.5 px-4">
                <span class="text-slate-500">Nomor Faktur</span>
                <span class="font-mono font-bold text-slate-900">{{ $invoice->invoice_number }}</span>
            </div>
            <div class="flex justify-between items-center py-2.5 px-4">
                <span class="text-slate-500">Penerbit (Issuer)</span>
                <span class="font-medium text-slate-900">{{ $invoice->company?->name ?? ($invoice->metadata['company_snapshot']['name'] ?? config('app.name')) }}</span>
            </div>
            <div class="flex justify-between items-center py-2.5 px-4">
                <span class="text-slate-500">Ditujukan Kepada</span>
                <span class="font-medium text-slate-900">{{ $client['name'] ?? '-' }}</span>
            </div>
            <div class="flex justify-between items-center py-2.5 px-4">
                <span class="text-slate-500">Tanggal Terbit</span>
                <span class="font-medium text-slate-900">{{ $invoice->issue_date ? $invoice->issue_date->format('d F Y') : '-' }}</span>
            </div>
            <div class="flex justify-between items-center py-2.5 px-4 bg-white">
                <span class="text-slate-600 font-medium">Total Nilai Tagihan</span>
                <span class="font-mono font-bold tabular-nums text-sm text-slate-900">{{ \App\Support\MoneyHelper::format($invoice->total_amount) }}</span>
            </div>
            <div class="flex justify-between items-center py-2.5 px-4">
                <span class="text-slate-500">Status Pembayaran</span>
                @php
                    $badgeStyle = match($invoice->status->value) {
                        'Paid' => 'border-emerald-300 bg-emerald-50 text-emerald-800',
                        'Sent' => 'border-blue-300 bg-blue-50 text-blue-800',
                        'Overdue' => 'border-rose-300 bg-rose-50 text-rose-800',
                        default => 'border-slate-300 bg-slate-100 text-slate-700',
                    };
                @endphp
                <span class="px-2 py-0.5 text-[11px] font-mono font-semibold uppercase rounded border {{ $badgeStyle }}">
                    {{ $invoice->status->value }}
                </span>
            </div>
        </div>

        <!-- Security Ledger Footnote -->
        <div class="mt-6 pt-6 border-t border-slate-200 flex items-center justify-between text-[11px] text-slate-500 font-mono">
            <span>Sistem Audit Dokumen &copy; {{ date('Y') }}</span>
            <span class="text-slate-400">ID: {{ substr(md5($invoice->id . $invoice->invoice_number), 0, 12) }}</span>
        </div>
    </div>
</body>
</html>
