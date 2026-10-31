@extends('layouts.app')

@section('title', 'Buat Invoice Baru')

@section('content')
<div class="max-w-[1500px] mx-auto" x-data="invoiceBuilder()">

    <!-- Top Action Bar -->
    <div class="flex items-center justify-between pb-6 mb-6 border-b border-slate-200">
        <div>
            <div class="flex items-center gap-2 text-xs text-slate-500 mb-1">
                <a href="{{ route('invoices.index') }}" class="hover:underline">Invoices</a>
                <span>&rsaquo;</span>
                <span>Buat Baru</span>
            </div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Invoice Builder</h1>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('invoices.index') }}" class="px-4 py-2.5 rounded-lg border border-slate-300 text-slate-700 font-semibold text-xs hover:bg-slate-100 transition-colors">
                Batal
            </a>
            <button type="button" @click="submitForm()" class="px-4 py-2.5 rounded-lg bg-blue-700 hover:bg-blue-800 text-white font-semibold text-xs transition-colors flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"></path></svg>
                Simpan Sebagai Draft
            </button>
        </div>
    </div>

    <!-- Split Screen Container: Form (Left) & Live Preview (Right) -->
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-8 items-start">
        
        <!-- LEFT: INPUT FORM (6 Cols on XL) -->
        <div class="xl:col-span-6 space-y-6">
            <form id="invoiceForm" action="{{ route('invoices.store') }}" method="POST">
                @csrf

                <!-- Section 1: Klien & Dokumen -->
                <div class="bg-white p-6 rounded-xl border border-slate-200 space-y-5">
                    <h2 class="text-sm font-bold text-slate-900 border-b border-slate-100 pb-3">
                        Identitas Klien & Tanggal Dokumen
                    </h2>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="md:col-span-2">
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Pilih Klien / Customer <span class="text-red-600">*</span></label>
                            <select name="client_id" x-model="selectedClientId" @change="onClientChange()" required
                                class="w-full px-3.5 py-2 rounded-lg bg-white border border-slate-300 text-xs text-slate-900 focus:outline-none focus:border-blue-700 transition-colors">
                                <option value="">-- Pilih Klien --</option>
                                @foreach($clients as $c)
                                    <option value="{{ $c->id }}" data-name="{{ $c->name }}" data-email="{{ $c->email }}" data-address="{{ $c->address }}" data-npwp="{{ $c->vat_number }}">
                                        {{ $c->name }} ({{ $c->email ?: 'No email' }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Tanggal Terbit</label>
                            <input type="date" name="issue_date" x-model="issueDate" required
                                class="w-full px-3.5 py-2 rounded-lg bg-white border border-slate-300 text-xs text-slate-900 focus:outline-none focus:border-blue-700">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Jatuh Tempo</label>
                            <input type="date" name="due_date" x-model="dueDate" required
                                class="w-full px-3.5 py-2 rounded-lg bg-white border border-slate-300 text-xs text-slate-900 focus:outline-none focus:border-blue-700">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">No. Referensi PO (Opsional)</label>
                            <input type="text" name="po_number" x-model="poNumber" placeholder="Contoh: PO-2026/04/001"
                                class="w-full px-3.5 py-2 rounded-lg bg-white border border-slate-300 text-xs text-slate-900 focus:outline-none focus:border-blue-700">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Tarif PPN (%)</label>
                            <input type="number" step="0.1" name="tax_rate" x-model.number="taxRate" required
                                class="w-full px-3.5 py-2 rounded-lg bg-white border border-slate-300 text-xs text-slate-900 focus:outline-none focus:border-blue-700">
                        </div>
                    </div>
                </div>

                <!-- Section 2: Line Items Repeater -->
                <div class="bg-white p-6 rounded-xl border border-slate-200 space-y-4 mt-6">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                        <h2 class="text-sm font-bold text-slate-900">
                            Rincian Barang & Jasa
                        </h2>
                        <button type="button" @click="addItem()" class="px-3 py-1.5 rounded-lg border border-slate-300 text-slate-700 hover:bg-slate-50 font-semibold text-xs flex items-center gap-1 transition-colors">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                            Tambah Baris
                        </button>
                    </div>

                    <div class="space-y-3">
                        <template x-for="(item, index) in items" :key="index">
                            <div class="p-4 rounded-lg border border-slate-200 bg-slate-50/50 space-y-3">
                                <div class="flex items-center justify-between">
                                    <div class="text-xs font-bold text-slate-700">Baris #<span x-text="index + 1"></span></div>
                                    <button type="button" @click="removeItem(index)" class="text-red-700 hover:text-red-900 text-xs font-semibold" x-show="items.length > 1">
                                        Hapus Baris
                                    </button>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
                                    <!-- Pilih Produk Cepat -->
                                    <div class="md:col-span-5">
                                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">Ambil dari Katalog (Opsional)</label>
                                        <select @change="selectProduct(index, $event.target.value)"
                                            class="w-full px-2.5 py-1.5 rounded-md bg-white border border-slate-300 text-xs focus:outline-none focus:border-blue-700">
                                            <option value="">-- Ketik Bebas / Pilih --</option>
                                            @foreach($products as $p)
                                                <option value="{{ $p->id }}" data-name="{{ $p->name }}" data-price="{{ $p->price ? $p->price->getMinorAmount()->toInt() / 100 : 0 }}" data-unit="{{ $p->unit ?? 'Unit' }}">
                                                    {{ $p->name }} ({{ \App\Support\MoneyHelper::format($p->price) }})
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <!-- Deskripsi -->
                                    <div class="md:col-span-7">
                                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">Deskripsi Item / Jasa <span class="text-red-600">*</span></label>
                                        <input type="text" :name="'items['+index+'][description]'" x-model="item.description" placeholder="Deskripsi pekerjaan atau barang..." required
                                            class="w-full px-3 py-1.5 rounded-md bg-white border border-slate-300 text-xs text-slate-900 focus:outline-none focus:border-blue-700">
                                    </div>

                                    <!-- Qty -->
                                    <div class="md:col-span-2">
                                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">Qty</label>
                                        <input type="number" min="1" :name="'items['+index+'][quantity]'" x-model.number="item.quantity" required
                                            class="w-full px-2.5 py-1.5 rounded-md bg-white border border-slate-300 text-xs text-center font-mono tabular-nums focus:outline-none focus:border-blue-700">
                                    </div>

                                    <!-- Satuan -->
                                    <div class="md:col-span-2">
                                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">Satuan</label>
                                        <input type="text" :name="'items['+index+'][unit]'" x-model="item.unit" placeholder="Unit, Pcs, Bln"
                                            class="w-full px-2.5 py-1.5 rounded-md bg-white border border-slate-300 text-xs text-center focus:outline-none focus:border-blue-700">
                                    </div>

                                    <!-- Harga Satuan -->
                                    <div class="md:col-span-4">
                                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">Harga Satuan (Rp) <span class="text-red-600">*</span></label>
                                        <input type="number" min="0" :name="'items['+index+'][unit_price]'" x-model.number="item.unit_price" required
                                            class="w-full px-3 py-1.5 rounded-md bg-white border border-slate-300 text-xs text-right font-mono tabular-nums font-semibold text-slate-900 focus:outline-none focus:border-blue-700">
                                    </div>

                                    <!-- Diskon -->
                                    <div class="md:col-span-2">
                                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">Diskon (%)</label>
                                        <input type="number" min="0" max="100" :name="'items['+index+'][discount_percent]'" x-model.number="item.discount_percent"
                                            class="w-full px-2.5 py-1.5 rounded-md bg-white border border-slate-300 text-xs text-center font-mono tabular-nums focus:outline-none focus:border-blue-700">
                                    </div>

                                    <!-- Subtotal Baris -->
                                    <div class="md:col-span-2 flex flex-col justify-end">
                                        <div class="text-[10px] text-slate-500 font-semibold mb-1 text-right">Subtotal</div>
                                        <div class="text-xs font-bold text-slate-900 font-mono tabular-nums text-right py-1.5 truncate" x-text="formatRupiah(calculateItemSubtotal(item))"></div>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                <!-- Section 3: Catatan & Terms -->
                <div class="bg-white p-6 rounded-xl border border-slate-200 space-y-4 mt-6">
                    <h2 class="text-sm font-bold text-slate-900 border-b border-slate-100 pb-3">
                        Catatan & Ketentuan
                    </h2>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Catatan Tambahan (Notes)</label>
                            <textarea name="notes" x-model="notes" rows="3" placeholder="Contoh: Terima kasih atas kerjasamanya."
                                class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-xs text-slate-900 focus:outline-none focus:border-blue-700"></textarea>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Ketentuan Pembayaran (Terms)</label>
                            <textarea name="terms" x-model="terms" rows="3" placeholder="Contoh: Pembayaran jatuh tempo 14 hari sejak faktur diterima."
                                class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-xs text-slate-900 focus:outline-none focus:border-blue-700"></textarea>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        <!-- RIGHT: LIVE REAL-TIME PREVIEW SHEET (6 Cols on XL) -->
        <div class="xl:col-span-6 sticky top-6">
            <div class="flex items-center justify-between mb-3 px-1">
                <div class="text-xs font-bold text-slate-800">
                    Pratinjau Kertas Faktur Resmi
                </div>
                <div class="text-[11px] text-slate-500">Live Preview</div>
            </div>

            <!-- The Paper Document Mockup (Crisp Flat Borders, No Resting Shadows) -->
            <div class="bg-white rounded-xl border border-slate-300 p-8 sm:p-10 text-slate-900 text-xs">
                
                <!-- Header -->
                <div class="flex justify-between items-start pb-6 border-b border-slate-200">
                    <div>
                        <div class="text-lg font-bold text-slate-900">{{ $company?->name }}</div>
                        <div class="text-xs text-slate-600 mt-0.5">{{ $company?->address ?? 'Jakarta, Indonesia' }}</div>
                        @if($company?->npwp)
                            <div class="text-[11px] text-slate-600 font-semibold mt-1">NPWP: {{ $company->npwp }}</div>
                        @endif
                    </div>
                    <div class="text-right">
                        <div class="text-2xl font-bold text-slate-900">INVOICE</div>
                        <div class="text-xs font-mono font-bold text-slate-700 mt-0.5">#{{ $company?->invoice_prefix ?? 'INV' }}/{{ date('Y') }}/DRAFT</div>
                        <span class="inline-block mt-2 px-2 py-0.5 text-[10px] font-bold rounded bg-slate-100 text-slate-700 border border-slate-300">
                            DRAFT
                        </span>
                    </div>
                </div>

                <!-- Client & Dates -->
                <div class="grid grid-cols-2 gap-6 my-6">
                    <div class="bg-slate-50 p-3.5 rounded-lg border border-slate-200">
                        <div class="text-[10px] font-semibold uppercase text-slate-500 mb-1">Ditujukan Kepada:</div>
                        <div class="font-bold text-xs text-slate-900" x-text="clientName || 'Pilih Klien...'"></div>
                        <div class="text-xs text-slate-600 mt-1" x-text="clientAddress"></div>
                        <div class="text-xs font-semibold text-slate-700 mt-1" x-show="clientNpwp">NPWP: <span x-text="clientNpwp"></span></div>
                    </div>
                    <div class="space-y-1.5 text-right">
                        <div class="flex justify-between text-xs">
                            <span class="text-slate-500">Tgl Terbit:</span>
                            <span class="font-bold text-slate-900" x-text="issueDate || '-'"></span>
                        </div>
                        <div class="flex justify-between text-xs">
                            <span class="text-slate-500">Jatuh Tempo:</span>
                            <span class="font-bold text-red-700" x-text="dueDate || '-'"></span>
                        </div>
                        <div class="flex justify-between text-xs" x-show="poNumber">
                            <span class="text-slate-500">No. PO:</span>
                            <span class="font-bold text-slate-900" x-text="poNumber"></span>
                        </div>
                    </div>
                </div>

                <!-- Items Table Preview -->
                <table class="w-full mb-6">
                    <thead>
                        <tr class="bg-slate-900 text-white text-[10px] uppercase font-bold">
                            <th class="py-2 px-3 text-left">Deskripsi</th>
                            <th class="py-2 px-2 text-center">Qty</th>
                            <th class="py-2 px-3 text-right">Harga</th>
                            <th class="py-2 px-3 text-right">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 text-xs">
                        <template x-for="(item, idx) in items" :key="idx">
                            <tr>
                                <td class="py-2.5 px-3">
                                    <div class="font-bold text-slate-900" x-text="item.description || 'Nama Barang / Jasa'"></div>
                                    <div class="text-[10px] text-emerald-700 font-semibold" x-show="item.discount_percent > 0">
                                        Diskon <span x-text="item.discount_percent"></span>%
                                    </div>
                                </td>
                                <td class="py-2.5 px-2 text-center text-slate-700 font-mono tabular-nums">
                                    <span x-text="item.quantity"></span> <span class="text-[10px] text-slate-500" x-text="item.unit"></span>
                                </td>
                                <td class="py-2.5 px-3 text-right font-mono tabular-nums text-slate-700" x-text="formatRupiah(item.unit_price)"></td>
                                <td class="py-2.5 px-3 text-right font-bold font-mono tabular-nums text-slate-900" x-text="formatRupiah(calculateItemSubtotal(item))"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>

                <!-- Summary Totals -->
                <div class="border-t border-slate-200 pt-4 flex justify-between items-start">
                    <div class="w-1/2 pr-4">
                        <div class="text-[10px] font-semibold uppercase text-slate-500 mb-1">Informasi Transfer Bank:</div>
                        <div class="text-xs font-bold text-slate-900">{{ $company?->bank_name ?? 'Bank Central Asia (BCA)' }}</div>
                        <div class="text-xs font-mono font-bold text-blue-900">{{ $company?->bank_account_number ?? '123-456-7890' }}</div>
                        <div class="text-[11px] text-slate-600">A.N. {{ $company?->bank_account_holder ?? $company?->name }}</div>
                    </div>

                    <div class="w-1/2 space-y-1.5 text-right">
                        <div class="flex justify-between text-xs">
                            <span class="text-slate-600">Subtotal</span>
                            <span class="font-bold font-mono tabular-nums text-slate-900" x-text="formatRupiah(subtotal)"></span>
                        </div>
                        <div class="flex justify-between text-xs">
                            <span class="text-slate-600">PPN (<span x-text="taxRate"></span>%)</span>
                            <span class="font-bold font-mono tabular-nums text-slate-900" x-text="formatRupiah(taxAmount)"></span>
                        </div>
                        <div class="flex justify-between text-sm font-bold border-t-2 border-slate-900 pt-2 text-slate-900">
                            <span>TOTAL TAGIHAN</span>
                            <span class="font-mono tabular-nums" x-text="formatRupiah(grandTotal)"></span>
                        </div>
                    </div>
                </div>

            </div>
        </div>

    </div>

</div>

<script>
function invoiceBuilder() {
    return {
        selectedClientId: '',
        clientName: '',
        clientEmail: '',
        clientAddress: '',
        clientNpwp: '',
        issueDate: '{{ date('Y-m-d') }}',
        dueDate: '{{ date('Y-m-d', strtotime('+14 days')) }}',
        poNumber: '',
        taxRate: {{ $company?->default_tax_rate ?? 11.00 }},
        notes: '',
        terms: '',
        items: [
            { description: 'Pengembangan Aplikasi / Layanan', quantity: 1, unit: 'Paket', unit_price: 5000000, discount_percent: 0, product_id: '' }
        ],

        onClientChange() {
            const select = document.querySelector('select[name="client_id"]');
            const selectedOpt = select.options[select.selectedIndex];
            if (selectedOpt && selectedOpt.value) {
                this.clientName = selectedOpt.getAttribute('data-name') || '';
                this.clientEmail = selectedOpt.getAttribute('data-email') || '';
                this.clientAddress = selectedOpt.getAttribute('data-address') || '';
                this.clientNpwp = selectedOpt.getAttribute('data-npwp') || '';
            } else {
                this.clientName = '';
                this.clientEmail = '';
                this.clientAddress = '';
                this.clientNpwp = '';
            }
        },

        addItem() {
            this.items.push({
                description: '',
                quantity: 1,
                unit: 'Unit',
                unit_price: 0,
                discount_percent: 0,
                product_id: ''
            });
        },

        removeItem(index) {
            if (this.items.length > 1) {
                this.items.splice(index, 1);
            }
        },

        selectProduct(index, productId) {
            if (!productId) return;
            const select = event.target;
            const opt = select.options[select.selectedIndex];
            if (opt) {
                this.items[index].description = opt.getAttribute('data-name');
                this.items[index].unit_price = parseFloat(opt.getAttribute('data-price') || 0);
                this.items[index].unit = opt.getAttribute('data-unit') || 'Unit';
                this.items[index].product_id = productId;
            }
        },

        calculateItemSubtotal(item) {
            const qty = item.quantity || 0;
            const price = item.unit_price || 0;
            const disc = item.discount_percent || 0;
            const gross = qty * price;
            return gross - (gross * (disc / 100));
        },

        get subtotal() {
            return this.items.reduce((acc, item) => acc + this.calculateItemSubtotal(item), 0);
        },

        get taxAmount() {
            return this.subtotal * ((this.taxRate || 0) / 100);
        },

        get grandTotal() {
            return this.subtotal + this.taxAmount;
        },

        formatRupiah(number) {
            return new Intl.NumberFormat('id-ID', {
                style: 'currency',
                currency: 'IDR',
                maximumFractionDigits: 0
            }).format(number || 0);
        },

        submitForm() {
            if (!this.selectedClientId) {
                alert('Silakan pilih klien terlebih dahulu.');
                return;
            }
            document.getElementById('invoiceForm').submit();
        }
    }
}
</script>
@endsection
