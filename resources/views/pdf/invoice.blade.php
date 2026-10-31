<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Invoice {{ $invoice->invoice_number ?? 'DRAFT' }}</title>
    <style>
        @page {
            margin: 25mm 20mm;
            size: A4 portrait;
        }
        * {
            box-sizing: border-box;
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            color: #1f2937;
        }
        body {
            font-size: 11px;
            line-height: 1.45;
            margin: 0;
            padding: 0;
            background: #ffffff;
        }
        .header-table, .meta-table, .items-table, .totals-table, .footer-table {
            width: 100%;
            border-collapse: collapse;
        }
        .text-left { text-align: left; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .text-muted { color: #6b7280; }
        .font-bold { font-weight: bold; }
        .uppercase { text-transform: uppercase; }
        
        /* Header */
        .company-name {
            font-size: 18px;
            font-weight: 800;
            color: #111827;
            letter-spacing: -0.5px;
            margin-bottom: 3px;
        }
        .invoice-title {
            font-size: 26px;
            font-weight: 900;
            color: #1e3a8a;
            letter-spacing: 1px;
            margin-bottom: 4px;
        }
        .invoice-num {
            font-size: 13px;
            font-weight: bold;
            color: #374151;
        }

        /* Status Badge */
        .badge {
            display: inline-block;
            padding: 3px 10px;
            font-size: 10px;
            font-weight: bold;
            border-radius: 4px;
            text-transform: uppercase;
        }
        .badge-draft { background: #f3f4f6; color: #4b5563; border: 1px solid #d1d5db; }
        .badge-sent { background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }
        .badge-paid { background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
        .badge-overdue { background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }

        /* Sections */
        .divider {
            border-bottom: 2px solid #e5e7eb;
            margin: 15px 0 20px 0;
        }
        .box-bill {
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 6px;
            padding: 12px 14px;
        }
        .section-label {
            font-size: 9px;
            font-weight: bold;
            color: #9ca3af;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 5px;
        }

        /* Items Table */
        .items-table {
            margin: 20px 0 15px 0;
        }
        .items-table th {
            background-color: #1e3a8a;
            color: #ffffff;
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 9px 10px;
            border: none;
        }
        .items-table td {
            padding: 9px 10px;
            border-bottom: 1px solid #e5e7eb;
            font-size: 10.5px;
        }
        .items-table tr:nth-child(even) td {
            background-color: #f9fafb;
        }

        /* Totals */
        .totals-table td {
            padding: 5px 8px;
            font-size: 11px;
        }
        .grand-total-row td {
            border-top: 2px solid #1e3a8a;
            border-bottom: 2px solid #1e3a8a;
            padding: 8px 8px;
            font-size: 13px;
            font-weight: bold;
            color: #1e3a8a;
            background: #f8fafc;
        }

        /* Terbilang Box */
        .terbilang-box {
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            border-radius: 5px;
            padding: 9px 12px;
            margin-top: 15px;
            font-style: italic;
            font-size: 10.5px;
            color: #1e40af;
        }

        /* Bank & QR Box */
        .payment-box {
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 6px;
            padding: 12px;
        }

        /* Signatory */
        .signatory-box {
            text-align: center;
            width: 180px;
            float: right;
            margin-top: 20px;
        }
        .signature-line {
            margin-top: 55px;
            border-bottom: 1px solid #9ca3af;
            padding-bottom: 2px;
            font-weight: bold;
        }
    </style>
</head>
<body>

    <!-- Header Perusahaan & Judul Invoice -->
    <table class="header-table">
        <tr>
            <td style="width: 58%; vertical-align: top;">
                <div class="company-name">{{ $company['name'] ?? config('app.name', 'PT Solusi Teknologi') }}</div>
                @if(!empty($company['legal_name']))
                    <div style="font-size: 10px; color: #4b5563;">{{ $company['legal_name'] }}</div>
                @endif
                <div class="text-muted" style="margin-top: 4px;">
                    {{ $company['address'] ?? 'Jakarta, Indonesia' }}<br>
                    @if(!empty($company['phone'])) Telp: {{ $company['phone'] }} | @endif
                    @if(!empty($company['email'])) Email: {{ $company['email'] }} @endif
                </div>
                @if(!empty($company['npwp']))
                    <div style="margin-top: 3px; font-weight: 600; font-size: 10px;">
                        NPWP: {{ $company['npwp'] }}
                    </div>
                @endif
            </td>
            <td style="width: 42%; vertical-align: top;" class="text-right">
                <div class="invoice-title">INVOICE</div>
                <div class="invoice-num">#{{ $invoice->invoice_number ?? 'DRAFT' }}</div>
                <div style="margin-top: 6px;">
                    @php
                        $statusClass = match($invoice->status->value ?? 'Draft') {
                            'Paid' => 'badge-paid',
                            'Sent' => 'badge-sent',
                            'Overdue' => 'badge-overdue',
                            default => 'badge-draft',
                        };
                    @endphp
                    <span class="badge {{ $statusClass }}">Status: {{ $invoice->status->value ?? 'DRAFT' }}</span>
                </div>
            </td>
        </tr>
    </table>

    <div class="divider"></div>

    <!-- Informasi Penagihan (Bill To) & Metadata Dokumen -->
    <table class="meta-table">
        <tr>
            <!-- Bill To -->
            <td style="width: 54%; vertical-align: top; padding-right: 15px;">
                <div class="box-bill">
                    <div class="section-label">DITUJUKAN KEPADA:</div>
                    <div style="font-size: 13px; font-weight: bold; color: #111827;">
                        {{ $client['name'] ?? 'Guest Client' }}
                    </div>
                    @if(!empty($client['pic_name']))
                        <div style="font-size: 10.5px; color: #374151; font-weight: 500;">
                            Attn: {{ $client['pic_name'] }}
                        </div>
                    @endif
                    <div class="text-muted" style="margin-top: 3px;">
                        {{ $client['address'] ?? '' }}
                        @if(!empty($client['city'])), {{ $client['city'] }}@endif
                        @if(!empty($client['postal_code'])) {{ $client['postal_code'] }}@endif
                    </div>
                    @if(!empty($client['phone']) || !empty($client['email']))
                        <div class="text-muted" style="margin-top: 2px;">
                            {{ $client['phone'] ?? '' }} 
                            @if(!empty($client['email'])) | {{ $client['email'] }} @endif
                        </div>
                    @endif
                    @if(!empty($client['vat_number'] ?? ($client['npwp'] ?? null)))
                        <div style="margin-top: 4px; font-size: 10px; font-weight: 600;">
                            NPWP: {{ $client['vat_number'] ?? $client['npwp'] }}
                        </div>
                    @endif
                </div>
            </td>

            <!-- Document Details -->
            <td style="width: 46%; vertical-align: top;">
                <table style="width: 100%; border-collapse: collapse;">
                    <tr>
                        <td class="section-label" style="padding-bottom: 5px;">Tanggal Terbit</td>
                        <td class="text-right font-bold" style="padding-bottom: 5px;">{{ $invoice->issue_date ? $invoice->issue_date->format('d F Y') : '-' }}</td>
                    </tr>
                    <tr>
                        <td class="section-label" style="padding-bottom: 5px;">Jatuh Tempo</td>
                        <td class="text-right font-bold" style="padding-bottom: 5px; color: #b91c1c;">{{ $invoice->due_date ? $invoice->due_date->format('d F Y') : '-' }}</td>
                    </tr>
                    @if($invoice->po_number)
                    <tr>
                        <td class="section-label" style="padding-bottom: 5px;">No. PO / Kontrak</td>
                        <td class="text-right font-bold" style="padding-bottom: 5px;">{{ $invoice->po_number }}</td>
                    </tr>
                    @endif
                    <tr>
                        <td class="section-label" style="padding-bottom: 5px;">Mata Uang</td>
                        <td class="text-right font-bold" style="padding-bottom: 5px;">{{ $invoice->currency ?? 'IDR' }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <!-- Tabel Rincian Barang / Jasa -->
    <table class="items-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 5%;">No</th>
                <th class="text-left" style="width: 47%;">Deskripsi Barang / Jasa</th>
                <th class="text-center" style="width: 8%;">Qty</th>
                <th class="text-center" style="width: 9%;">Satuan</th>
                <th class="text-right" style="width: 16%;">Harga Satuan</th>
                <th class="text-right" style="width: 15%;">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @forelse($invoice->items as $idx => $item)
            <tr>
                <td class="text-center text-muted">{{ $idx + 1 }}</td>
                <td>
                    <span class="font-bold">{{ $item->description }}</span>
                    @if($item->discount_percent > 0)
                        <div style="font-size: 9px; color: #059669;">(Diskon {{ $item->discount_percent }}%)</div>
                    @endif
                </td>
                <td class="text-center">{{ $item->quantity }}</td>
                <td class="text-center text-muted">{{ $item->unit ?? 'Unit' }}</td>
                <td class="text-right">{{ \App\Support\MoneyHelper::format($item->unit_price) }}</td>
                <td class="text-right font-bold">{{ \App\Support\MoneyHelper::format($item->subtotal) }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="6" class="text-center text-muted" style="padding: 15px;">Tidak ada item.</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <!-- Ringkasan Finansial & Instruksi Pembayaran -->
    <table class="totals-table">
        <tr>
            <!-- Bagian Kiri: Instruksi Transfer & QR Code -->
            <td style="width: 54%; vertical-align: top; padding-right: 20px;">
                <div class="payment-box">
                    <div class="section-label">INSTRUKSI PEMBAYARAN:</div>
                    <table style="width: 100%; margin-top: 4px; font-size: 10.5px;">
                        <tr>
                            <td class="text-muted" style="width: 32%;">Bank:</td>
                            <td class="font-bold">{{ $company['bank_name'] ?? 'Bank Central Asia (BCA)' }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted">No. Rekening:</td>
                            <td class="font-bold" style="font-size: 12px; color: #1e3a8a;">
                                {{ $company['bank_account_number'] ?? '123-456-7890' }}
                            </td>
                        </tr>
                        <tr>
                            <td class="text-muted">Atas Nama:</td>
                            <td class="font-bold">{{ $company['bank_account_holder'] ?? ($company['name'] ?? 'PT Solusi Teknologi') }}</td>
                        </tr>
                        @if(!empty($company['bank_branch']))
                        <tr>
                            <td class="text-muted">Cabang:</td>
                            <td>{{ $company['bank_branch'] }}</td>
                        </tr>
                        @endif
                    </table>
                    <div style="margin-top: 8px; font-size: 9.5px; color: #6b7280;">
                        * Harap sertakan nomor invoice <strong>#{{ $invoice->invoice_number ?? 'DRAFT' }}</strong> pada keterangan transfer.
                    </div>
                </div>

                <!-- Box Terbilang -->
                <div class="terbilang-box">
                    <strong>Terbilang:</strong> {{ $terbilang ?? '-' }}
                </div>
            </td>

            <!-- Bagian Kanan: Kalkulasi Subtotal, PPN, Total -->
            <td style="width: 46%; vertical-align: top;">
                <table style="width: 100%;">
                    <tr>
                        <td class="text-muted">Subtotal</td>
                        <td class="text-right font-bold">
                            {{ \App\Support\MoneyHelper::format($invoice->subtotal_amount && $invoice->subtotal_amount->getMinorAmount()->toInt() > 0 ? $invoice->subtotal_amount : $invoice->total_amount) }}
                        </td>
                    </tr>
                    @if($invoice->discount_amount && $invoice->discount_amount->getMinorAmount()->toInt() > 0)
                    <tr>
                        <td class="text-muted">Diskon</td>
                        <td class="text-right" style="color: #dc2626;">- {{ \App\Support\MoneyHelper::format($invoice->discount_amount) }}</td>
                    </tr>
                    @endif
                    @if($invoice->tax_amount && $invoice->tax_amount->getMinorAmount()->toInt() > 0)
                    <tr>
                        <td class="text-muted">PPN ({{ $invoice->tax_rate }}%)</td>
                        <td class="text-right font-bold">{{ \App\Support\MoneyHelper::format($invoice->tax_amount) }}</td>
                    </tr>
                    @endif
                    <tr class="grand-total-row">
                        <td>TOTAL TAGIHAN</td>
                        <td class="text-right">{{ \App\Support\MoneyHelper::format($invoice->total_amount) }}</td>
                    </tr>
                    @if($invoice->payments && $invoice->payments->count() > 0)
                    <tr>
                        <td class="text-muted" style="padding-top: 6px;">Total Dibayar</td>
                        <td class="text-right font-bold" style="color: #059669; padding-top: 6px;">
                            {{ \App\Support\MoneyHelper::fromInt((int)$invoice->payments()->sum('amount')) }}
                        </td>
                    </tr>
                    <tr>
                        <td class="font-bold" style="color: #b91c1c;">Sisa Tagihan</td>
                        <td class="text-right font-bold" style="color: #b91c1c;">{{ \App\Support\MoneyHelper::format($invoice->balance) }}</td>
                    </tr>
                    @endif
                </table>
            </td>
        </tr>
    </table>

    <!-- Footer: QR Code Keabsahan & Otorisasi / Tanda Tangan -->
    <div style="margin-top: 30px; border-top: 1px solid #e5e7eb; padding-top: 15px;">
        <table style="width: 100%;">
            <tr>
                <td style="width: 60%; vertical-align: top;">
                    <table>
                        <tr>
                            <td style="vertical-align: middle; width: 85px;">
                                <div style="border: 1px solid #d1d5db; padding: 4px; display: inline-block; border-radius: 4px; background: #fff;">
                                    {!! $qrSvg !!}
                                </div>
                            </td>
                            <td style="vertical-align: middle; padding-left: 10px;">
                                <div style="font-size: 10px; font-weight: bold; color: #111827;">Verifikasi Keabsahan Dokumen</div>
                                <div style="font-size: 9px; color: #6b7280; max-width: 250px; margin-top: 2px;">
                                    Pindai QR Code untuk memeriksa keaslian dokumen resmi ini pada portal online kami.
                                </div>
                            </td>
                        </tr>
                    </table>
                    @if(!empty($company['invoice_footer_notes']))
                        <div style="font-size: 9px; color: #6b7280; margin-top: 10px;">
                            {{ $company['invoice_footer_notes'] }}
                        </div>
                    @endif
                </td>
                <td style="width: 40%; vertical-align: top;" class="text-right">
                    <div style="display: inline-block; text-align: center; width: 180px;">
                        <div style="font-size: 10px; color: #6b7280;">Hormat Kami,</div>
                        <div style="font-size: 11px; font-weight: bold; color: #111827;">
                            {{ $company['name'] ?? config('app.name') }}
                        </div>
                        <div style="margin-top: 55px; border-bottom: 1px solid #9ca3af;"></div>
                        <div style="font-size: 10px; font-weight: bold; margin-top: 3px;">Finance & Accounting Dept.</div>
                    </div>
                </td>
            </tr>
        </table>
    </div>

</body>
</html>
