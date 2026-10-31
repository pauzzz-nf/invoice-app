@extends('layouts.app')

@section('title', 'Katalog Produk & Jasa')

@section('content')
<div class="max-w-6xl mx-auto space-y-6" x-data="{ createModal: false, editModal: false, activeProduct: {} }">

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Katalog Produk & Layanan</h1>
            <p class="text-xs text-slate-600 mt-1">Daftar item barang dan jasa standar untuk mempercepat proses pembuatan faktur</p>
        </div>
        <button type="button" @click="createModal = true" class="px-4 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white font-semibold text-xs flex items-center gap-2 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
            Tambah Produk / Jasa
        </button>
    </div>

    <!-- Products Table -->
    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-[11px] font-bold text-slate-600 uppercase tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="py-3 px-6">Nama Barang / Jasa</th>
                        <th class="py-3 px-6">SKU / Kode</th>
                        <th class="py-3 px-6">Satuan</th>
                        <th class="py-3 px-6 text-right">Harga Satuan Standar</th>
                        <th class="py-3 px-6 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($products as $p)
                    <tr class="hover:bg-slate-50 transition-colors">
                        <td class="py-3.5 px-6 font-semibold text-slate-900">
                            {{ $p->name }}
                        </td>
                        <td class="py-3.5 px-6 text-xs font-mono text-slate-600">
                            {{ $p->sku ?: '-' }}
                        </td>
                        <td class="py-3.5 px-6 text-xs text-slate-700">
                            {{ $p->unit ?? 'Unit' }}
                        </td>
                        <td class="py-3.5 px-6 text-right font-mono font-medium tabular-nums text-slate-900">
                            {{ \App\Support\MoneyHelper::format($p->price) }}
                        </td>
                        <td class="py-3.5 px-6 text-right space-x-2">
                            <button type="button"
                                @click="activeProduct = { id: {{ $p->id }}, name: '{{ addslashes($p->name) }}', sku: '{{ addslashes($p->sku ?? '') }}', unit: '{{ addslashes($p->unit ?? 'Unit') }}', price: {{ $p->price ? $p->price->getMinorAmount()->toInt() / 100 : 0 }} }; editModal = true"
                                class="text-xs font-semibold text-blue-700 hover:text-blue-900">
                                Edit
                            </button>
                            <form action="{{ route('products.destroy', $p) }}" method="POST" class="inline" onsubmit="return confirm('Hapus produk ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-xs font-semibold text-rose-700 hover:text-rose-900">
                                    Hapus
                                </button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="py-12 text-center text-slate-500">
                            Belum ada item produk atau layanan yang dicatat.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($products->hasPages())
            <div class="p-4 border-t border-slate-200">
                {{ $products->links() }}
            </div>
        @endif
    </div>

    <!-- Modal Tambah Produk -->
    <div x-show="createModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-900/60">
        <div class="bg-white rounded-xl border border-slate-200 max-w-md w-full p-6 shadow-xl relative" @click.away="createModal = false">
            <h3 class="text-base font-bold text-slate-900 pb-3 border-b border-slate-200">Tambah Produk / Jasa</h3>
            <form action="{{ route('products.store') }}" method="POST" class="space-y-4 mt-4">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Nama Item / Layanan <span class="text-red-500">*</span></label>
                    <input type="text" name="name" placeholder="Contoh: Jasa Konsultasi IT" required class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-sm text-slate-900 focus:outline-none focus:border-slate-900">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">SKU / Kode Item</label>
                        <input type="text" name="sku" placeholder="SRV-001" class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-sm font-mono text-slate-900 focus:outline-none focus:border-slate-900">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Satuan <span class="text-red-500">*</span></label>
                        <input type="text" name="unit" value="Unit" placeholder="Unit, Pcs, Bln" required class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-sm text-slate-900 focus:outline-none focus:border-slate-900">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Harga Satuan (Rp) <span class="text-red-500">*</span></label>
                    <input type="number" min="0" name="price" placeholder="Contoh: 1500000" required class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-sm font-mono font-medium text-slate-900 focus:outline-none focus:border-slate-900">
                </div>
                <div class="pt-4 flex items-center justify-end gap-3 border-t border-slate-200">
                    <button type="button" @click="createModal = false" class="px-4 py-2 rounded-lg border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition-colors">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold transition-colors">Simpan Produk</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Edit Produk -->
    <div x-show="editModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-900/60">
        <div class="bg-white rounded-xl border border-slate-200 max-w-md w-full p-6 shadow-xl relative" @click.away="editModal = false">
            <h3 class="text-base font-bold text-slate-900 pb-3 border-b border-slate-200">Edit Produk / Jasa</h3>
            <form :action="'/products/' + activeProduct.id" method="POST" class="space-y-4 mt-4">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Nama Item / Layanan <span class="text-red-500">*</span></label>
                    <input type="text" name="name" x-model="activeProduct.name" required class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-sm text-slate-900 focus:outline-none focus:border-slate-900">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">SKU / Kode Item</label>
                        <input type="text" name="sku" x-model="activeProduct.sku" class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-sm font-mono text-slate-900 focus:outline-none focus:border-slate-900">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Satuan <span class="text-red-500">*</span></label>
                        <input type="text" name="unit" x-model="activeProduct.unit" required class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-sm text-slate-900 focus:outline-none focus:border-slate-900">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Harga Satuan (Rp) <span class="text-red-500">*</span></label>
                    <input type="number" min="0" name="price" x-model.number="activeProduct.price" required class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-sm font-mono font-medium text-slate-900 focus:outline-none focus:border-slate-900">
                </div>
                <div class="pt-4 flex items-center justify-end gap-3 border-t border-slate-200">
                    <button type="button" @click="editModal = false" class="px-4 py-2 rounded-lg border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition-colors">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold transition-colors">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
