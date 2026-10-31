@extends('layouts.app')

@section('title', 'Manajemen Klien')

@section('content')
<div class="max-w-6xl mx-auto space-y-6" x-data="{ createModal: false, editModal: false, activeClient: {} }">

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Data Klien & Customer</h1>
            <p class="text-xs text-slate-600 mt-1">Daftar entitas klien penagihan, kontak PIC, dan nomor pokok wajib pajak (NPWP)</p>
        </div>
        <button type="button" @click="createModal = true" class="px-4 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white font-semibold text-xs flex items-center gap-2 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
            Tambah Klien Baru
        </button>
    </div>

    <!-- Clients Table -->
    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-[11px] font-bold text-slate-600 uppercase tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="py-3 px-6">Nama Perusahaan / Klien</th>
                        <th class="py-3 px-6">PIC & Kontak</th>
                        <th class="py-3 px-6">NPWP</th>
                        <th class="py-3 px-6">Alamat</th>
                        <th class="py-3 px-6 text-center">Faktur Terbit</th>
                        <th class="py-3 px-6 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($clients as $c)
                    <tr class="hover:bg-slate-50 transition-colors">
                        <td class="py-3.5 px-6">
                            <div class="font-bold text-slate-900">{{ $c->name }}</div>
                            <div class="text-xs text-slate-500 font-mono">{{ $c->email ?: 'Tidak ada email' }}</div>
                        </td>
                        <td class="py-3.5 px-6 text-xs text-slate-700">
                            @if($c->pic_name)
                                <div class="font-medium text-slate-900">{{ $c->pic_name }}</div>
                            @endif
                            <div class="font-mono text-slate-500">{{ $c->phone ?: '-' }}</div>
                        </td>
                        <td class="py-3.5 px-6 text-xs font-mono text-slate-700">
                            {{ $c->vat_number ?: '-' }}
                        </td>
                        <td class="py-3.5 px-6 text-xs text-slate-600 max-w-xs truncate">
                            {{ $c->address ?: '-' }}
                        </td>
                        <td class="py-3.5 px-6 text-center">
                            <span class="inline-block px-2.5 py-0.5 text-xs font-mono font-medium rounded border border-slate-200 bg-slate-50 text-slate-800">
                                {{ $c->invoices_count }} Faktur
                            </span>
                        </td>
                        <td class="py-3.5 px-6 text-right space-x-2">
                            <button type="button" @click="activeClient = {{ json_encode($c) }}; editModal = true" class="text-xs font-semibold text-blue-700 hover:text-blue-900">
                                Edit
                            </button>
                            <form action="{{ route('clients.destroy', $c) }}" method="POST" class="inline" onsubmit="return confirm('Hapus klien ini?')">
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
                        <td colspan="6" class="py-12 text-center text-slate-500">
                            Belum ada klien yang terdaftar. Klik tombol "Tambah Klien Baru" untuk memulai.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($clients->hasPages())
            <div class="p-4 border-t border-slate-200">
                {{ $clients->links() }}
            </div>
        @endif
    </div>

    <!-- Modal Tambah Klien -->
    <div x-show="createModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-900/60">
        <div class="bg-white rounded-xl border border-slate-200 max-w-lg w-full p-6 shadow-xl relative" @click.away="createModal = false">
            <h3 class="text-base font-bold text-slate-900 pb-3 border-b border-slate-200">Tambah Klien Baru</h3>
            <form action="{{ route('clients.store') }}" method="POST" class="space-y-4 mt-4">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Nama Perusahaan / Klien <span class="text-red-500">*</span></label>
                    <input type="text" name="name" required class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-sm text-slate-900 focus:outline-none focus:border-slate-900">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Email Bisnis</label>
                        <input type="email" name="email" class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-sm text-slate-900 focus:outline-none focus:border-slate-900">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">No. Telepon</label>
                        <input type="text" name="phone" class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-sm text-slate-900 focus:outline-none focus:border-slate-900">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Nama PIC</label>
                        <input type="text" name="pic_name" placeholder="Person in Charge" class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-sm text-slate-900 focus:outline-none focus:border-slate-900">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">NPWP Klien</label>
                        <input type="text" name="vat_number" placeholder="00.000.000.0-000.000" class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-sm font-mono text-slate-900 focus:outline-none focus:border-slate-900">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Alamat Penagihan</label>
                    <textarea name="address" rows="2" class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-sm text-slate-900 focus:outline-none focus:border-slate-900"></textarea>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Kota</label>
                        <input type="text" name="city" class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-sm text-slate-900 focus:outline-none focus:border-slate-900">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Kode Pos</label>
                        <input type="text" name="postal_code" class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-sm font-mono text-slate-900 focus:outline-none focus:border-slate-900">
                    </div>
                </div>
                <div class="pt-4 flex items-center justify-end gap-3 border-t border-slate-200">
                    <button type="button" @click="createModal = false" class="px-4 py-2 rounded-lg border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition-colors">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold transition-colors">Simpan Klien</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Edit Klien -->
    <div x-show="editModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-900/60">
        <div class="bg-white rounded-xl border border-slate-200 max-w-lg w-full p-6 shadow-xl relative" @click.away="editModal = false">
            <h3 class="text-base font-bold text-slate-900 pb-3 border-b border-slate-200">Edit Data Klien</h3>
            <form :action="'/clients/' + activeClient.id" method="POST" class="space-y-4 mt-4">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Nama Perusahaan / Klien <span class="text-red-500">*</span></label>
                    <input type="text" name="name" x-model="activeClient.name" required class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-sm text-slate-900 focus:outline-none focus:border-slate-900">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Email Bisnis</label>
                        <input type="email" name="email" x-model="activeClient.email" class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-sm text-slate-900 focus:outline-none focus:border-slate-900">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">No. Telepon</label>
                        <input type="text" name="phone" x-model="activeClient.phone" class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-sm text-slate-900 focus:outline-none focus:border-slate-900">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Nama PIC</label>
                        <input type="text" name="pic_name" x-model="activeClient.pic_name" class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-sm text-slate-900 focus:outline-none focus:border-slate-900">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">NPWP Klien</label>
                        <input type="text" name="vat_number" x-model="activeClient.vat_number" class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-sm font-mono text-slate-900 focus:outline-none focus:border-slate-900">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Alamat Penagihan</label>
                    <textarea name="address" x-model="activeClient.address" rows="2" class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-sm text-slate-900 focus:outline-none focus:border-slate-900"></textarea>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Kota</label>
                        <input type="text" name="city" x-model="activeClient.city" class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-sm text-slate-900 focus:outline-none focus:border-slate-900">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Kode Pos</label>
                        <input type="text" name="postal_code" x-model="activeClient.postal_code" class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-sm font-mono text-slate-900 focus:outline-none focus:border-slate-900">
                    </div>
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
