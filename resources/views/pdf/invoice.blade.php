<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Invoice {{ $invoice->invoice_number }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { font-family: sans-serif; }
    </style>
</head>
<body class="bg-white p-10 text-gray-800">

    <!-- Header -->
    <div class="flex justify-between items-start mb-10">
        <div>
            <h1 class="text-4xl font-bold text-gray-900">INVOICE</h1>
            <p class="text-gray-500 mt-1">#{{ $invoice->invoice_number ?? 'DRAFT' }}</p>
        </div>
        <div class="text-right">
            <h2 class="font-bold text-lg">{{ config('app.name') }}</h2>
            <p class="text-sm text-gray-500">Jakarta, Indonesia</p>
        </div>
    </div>

    <!-- Info Client -->
    <div class="flex justify-between mb-10 border-t pt-8">
        <div>
            <span class="text-xs font-bold text-gray-400 uppercase tracking-wider">Bill To</span>
            <h3 class="font-bold text-lg mt-1">{{ $client['name'] ?? 'Guest' }}</h3>
            <p class="text-sm text-gray-500 mt-1">{{ $client['email'] ?? '' }}</p>
        </div>
        <div class="text-right">
            <div class="mb-2">
                <span class="text-xs font-bold text-gray-400 uppercase">Status</span>
                <span class="block font-bold {{ $invoice->status === \App\Domain\Invoices\Enums\InvoiceStatus::Paid ? 'text-green-600' : 'text-orange-600' }}">
                    {{ $invoice->status->value }}
                </span>
            </div>
            <div>
                <span class="text-xs font-bold text-gray-400 uppercase">Issue Date</span>
                <span class="block font-bold">{{ $invoice->issue_date->format('d M Y') }}</span>
            </div>
        </div>
    </div>

    <!-- Tabel Item -->
    <table class="w-full mb-10">
        <thead>
            <tr class="border-b-2 border-gray-200">
                <th class="text-left py-3 text-sm uppercase font-bold text-gray-600">Description</th>
                <th class="text-center py-3 text-sm uppercase font-bold text-gray-600">Qty</th>
                <th class="text-right py-3 text-sm uppercase font-bold text-gray-600">Unit Price</th>
                <th class="text-right py-3 text-sm uppercase font-bold text-gray-600">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($invoice->items as $item)
            <tr class="border-b border-gray-100">
                <td class="py-4">{{ $item->description }}</td>
                <td class="text-center py-4">{{ $item->quantity }}</td>
                <td class="text-right py-4">{{ \App\Support\MoneyHelper::format($item->unit_price) }}</td>
                <td class="text-right py-4 font-medium">{{ \App\Support\MoneyHelper::format($item->subtotal) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <!-- Total & QR -->
    <div class="flex justify-between items-end">
        <div class="w-32">
            <!-- QR Code Container -->
            <div class="border p-2 inline-block rounded">
                {!! $qrSvg !!}
            </div>
            <p class="text-[10px] text-gray-400 mt-1 text-center">Scan to Verify</p>
        </div>

        <div class="w-1/3">
            <div class="flex justify-between py-2 border-b border-gray-100">
                <span class="text-gray-600">Grand Total</span>
                <span class="font-bold text-xl">{{ \App\Support\MoneyHelper::format($invoice->total_amount) }}</span>
            </div>
        </div>
    </div>

</body>
</html>
