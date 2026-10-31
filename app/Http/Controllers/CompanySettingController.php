<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

final class CompanySettingController extends Controller
{
    public function edit(): View
    {
        $company = Auth::user()->currentCompany();

        return view('settings.company', [
            'company' => $company,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $company = Auth::user()->currentCompany();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'legal_name' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'npwp' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string'],
            'city' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'bank_name' => ['nullable', 'string', 'max:100'],
            'bank_account_number' => ['nullable', 'string', 'max:100'],
            'bank_account_holder' => ['nullable', 'string', 'max:255'],
            'bank_branch' => ['nullable', 'string', 'max:100'],
            'invoice_prefix' => ['required', 'string', 'max:10'],
            'default_tax_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'invoice_footer_notes' => ['nullable', 'string'],
        ]);

        $company->update($validated);

        return back()->with('success', 'Pengaturan identitas perusahaan berhasil diperbarui!');
    }
}

