<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Verify Invoice</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 flex items-center justify-center min-h-screen">
    <div class="bg-white p-8 rounded-xl shadow-lg w-full max-w-md text-center">
        <div class="w-16 h-16 bg-green-100 text-green-600 rounded-full flex items-center justify-center mx-auto mb-4">
            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
        </div>

        <h1 class="text-2xl font-bold text-gray-800">Verified Invoice</h1>
        <p class="text-gray-500 mt-2">Dokumen ini asli dan terdaftar di sistem kami.</p>

        <div class="mt-6 border-t pt-6 text-left">
            <div class="flex justify-between mb-2">
                <span class="text-gray-500">Number</span>
                <span class="font-bold">{{ $invoice->invoice_number }}</span>
            </div>
            <div class="flex justify-between mb-2">
                <span class="text-gray-500">Client</span>
                <span class="font-bold">{{ $client['name'] ?? '-' }}</span>
            </div>
            <div class="flex justify-between mb-2">
                <span class="text-gray-500">Amount</span>
                <span class="font-bold text-green-600">{{ \App\Support\MoneyHelper::format($invoice->total_amount) }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-gray-500">Status</span>
                <span class="font-bold">{{ $invoice->status->value }}</span>
            </div>
        </div>
    </div>
</body>
</html>
