@extends('layouts.app')

@section('title', 'Profil Perusahaan & Perbankan')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">

    <div>
        <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Profil Perusahaan & Rekening</h1>
        <p class="text-xs text-slate-600 mt-1">Identitas resmi yang akan tercantum pada kop faktur, NPWP perusahaan, dan petunjuk transfer bank</p>
    </div>

    <form action="{{ route('settings.company.update') }}" method="POST" class="space-y-6">
        @csrf
        @method('PUT')

        <!-- Identitas Legal Perusahaan -->
        <div class="bg-white p-6 rounded-xl border border-slate-200 space-y-4">
            <h2 class="text-xs font-bold text-slate-900 uppercase tracking-wider flex items-center gap-2">
                <span class="font-mono text-slate-400">01.</span>
                Identitas Resmi Badan Usaha / Perusahaan
            </h2>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Nama Brand / Bisnis <span class="text-red-500">*</span></label>
                    <input type="text" name="name" value="{{ old('name', $company?->name) }}" required
                        class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-sm text-slate-900 focus:outline-none focus:border-slate-900">
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Nama Legal Lengkap (PT / CV / Firma)</label>
                    <input type="text" name="legal_name" value="{{ old('legal_name', $company?->legal_name) }}" placeholder="Contoh: PT Solusi Teknologi Nusantara"
                        class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-sm text-slate-900 focus:outline-none focus:border-slate-900">
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Nomor Pokok Wajib Pajak (NPWP)</label>
                    <input type="text" name="npwp" value="{{ old('npwp', $company?->npwp) }}" placeholder="01.234.567.8-012.000"
                        class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-sm font-mono text-slate-900 focus:outline-none focus:border-slate-900">
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Email Resmi Penagihan</label>
                    <input type="email" name="email" value="{{ old('email', $company?->email) }}"
                        class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-sm text-slate-900 focus:outline-none focus:border-slate-900">
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">No. Telepon / Kontak Kantor</label>
                    <input type="text" name="phone" value="{{ old('phone', $company?->phone) }}"
                        class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-sm text-slate-900 focus:outline-none focus:border-slate-900">
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Kota Domisili</label>
                    <input type="text" name="city" value="{{ old('city', $company?->city) }}" placeholder="Jakarta Selatan"
                        class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-sm text-slate-900 focus:outline-none focus:border-slate-900">
                </div>

                <div class="md:col-span-2">
                    <label class="block text-xs font-medium text-slate-700 mb-1">Alamat Kantor / Domisili Legal</label>
                    <textarea name="address" rows="2" class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-sm text-slate-900 focus:outline-none focus:border-slate-900">{{ old('address', $company?->address) }}</textarea>
                </div>
            </div>
        </div>

        <!-- Rekening Bank Penampung -->
        <div class="bg-white p-6 rounded-xl border border-slate-200 space-y-4">
            <h2 class="text-xs font-bold text-slate-900 uppercase tracking-wider flex items-center gap-2">
                <span class="font-mono text-slate-400">02.</span>
                Informasi Rekening Bank Penagihan (Payment Instructions)
            </h2>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Nama Bank</label>
                    <input type="text" name="bank_name" value="{{ old('bank_name', $company?->bank_name ?? 'Bank Central Asia (BCA)') }}"
                        class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-sm text-slate-900 focus:outline-none focus:border-slate-900">
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Nomor Rekening</label>
                    <input type="text" name="bank_account_number" value="{{ old('bank_account_number', $company?->bank_account_number) }}" placeholder="Contoh: 883-098-1234"
                        class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-sm font-mono font-medium text-slate-900 focus:outline-none focus:border-slate-900">
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Nama Pemilik Rekening (A.N.)</label>
                    <input type="text" name="bank_account_holder" value="{{ old('bank_account_holder', $company?->bank_account_holder) }}" placeholder="Atas nama di buku tabungan / giro"
                        class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-sm text-slate-900 focus:outline-none focus:border-slate-900">
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Kantor Cabang Bank</label>
                    <input type="text" name="bank_branch" value="{{ old('bank_branch', $company?->bank_branch) }}" placeholder="KCP Sudirman"
                        class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-sm text-slate-900 focus:outline-none focus:border-slate-900">
                </div>
            </div>
        </div>

        <!-- Format & Penomoran Invoice -->
        <div class="bg-white p-6 rounded-xl border border-slate-200 space-y-4">
            <h2 class="text-xs font-bold text-slate-900 uppercase tracking-wider flex items-center gap-2">
                <span class="font-mono text-slate-400">03.</span>
                Pengaturan Format Faktur & Perpajakan
            </h2>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Prefix Kode Faktur <span class="text-red-500">*</span></label>
                    <input type="text" name="invoice_prefix" value="{{ old('invoice_prefix', $company?->invoice_prefix ?? 'INV') }}" required
                        class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-sm font-mono font-medium text-slate-900 focus:outline-none focus:border-slate-900">
                    <p class="text-[11px] text-slate-500 mt-1 font-mono">Format: {{ $company?->invoice_prefix ?? 'INV' }}/{{ date('Y') }}/0001</p>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Tarif Default PPN (%) <span class="text-red-500">*</span></label>
                    <input type="number" step="0.1" name="default_tax_rate" value="{{ old('default_tax_rate', $company?->default_tax_rate ?? 11.00) }}" required
                        class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-sm font-mono text-slate-900 focus:outline-none focus:border-slate-900">
                </div>

                <div class="md:col-span-2">
                    <label class="block text-xs font-medium text-slate-700 mb-1">Catatan Kaki Faktur (Footer Notes)</label>
                    <textarea name="invoice_footer_notes" rows="2" placeholder="Catatan legal atau instruksi tambahan di bagian bawah faktur..."
                        class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-sm text-slate-900 focus:outline-none focus:border-slate-900">{{ old('invoice_footer_notes', $company?->invoice_footer_notes) }}</textarea>
                </div>
            </div>
        </div>

        <div class="flex items-center justify-end">
            <button type="submit" class="px-6 py-2.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white font-semibold text-xs transition-colors">
                Simpan Profil Perusahaan
            </button>
        </div>
    </form>

</div>
@endsection
