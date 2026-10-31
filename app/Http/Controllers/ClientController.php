<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Client;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

final class ClientController extends Controller
{
    public function index(): View
    {
        $company = Auth::user()->currentCompany();

        $clients = Client::query()
            ->when($company, fn ($q) => $q->where('company_id', $company->id)->orWhereNull('company_id'))
            ->withCount('invoices')
            ->latest()
            ->paginate(15);

        return view('clients.index', [
            'clients' => $clients,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $company = Auth::user()->currentCompany();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'vat_number' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:1000'],
            'city' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'pic_name' => ['nullable', 'string', 'max:255'],
        ]);

        $validated['company_id'] = $company?->id;

        Client::create($validated);

        return back()->with('success', 'Klien berhasil ditambahkan!');
    }

    public function update(Request $request, Client $client): RedirectResponse
    {
        // Otorisasi Tenant (Anti-IDOR)
        Gate::authorize('update', $client);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'vat_number' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:1000'],
            'city' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'pic_name' => ['nullable', 'string', 'max:255'],
        ]);

        $client->update($validated);

        return back()->with('success', 'Data klien berhasil diperbarui!');
    }

    public function destroy(Client $client): RedirectResponse
    {
        // Otorisasi Tenant (Anti-IDOR)
        Gate::authorize('delete', $client);

        // Integritas Relasi: Jangan hapus klien yang memiliki riwayat faktur aktif
        if ($client->invoices()->exists()) {
            return back()->with('error', 'Klien ini memiliki riwayat faktur terkait dan tidak dapat dihapus.');
        }

        $client->delete();

        return back()->with('success', 'Klien berhasil dihapus.');
    }
}
