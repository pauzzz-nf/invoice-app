<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

final class ProductController extends Controller
{
    public function index(): View
    {
        $company = Auth::user()->currentCompany();

        $products = Product::query()
            ->when($company, fn ($q) => $q->where('company_id', $company->id)->orWhereNull('company_id'))
            ->latest()
            ->paginate(15);

        return view('products.index', [
            'products' => $products,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $company = Auth::user()->currentCompany();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'sku' => ['nullable', 'string', 'max:100'],
            'unit' => ['required', 'string', 'max:50'],
            'price' => ['required', 'numeric', 'min:0', 'max:100000000000'], // In Rupiah
        ]);

        $priceCents = (int) round(((float) $validated['price']) * 100);

        Product::create([
            'company_id' => $company?->id,
            'name' => $validated['name'],
            'sku' => $validated['sku'] ?? null,
            'unit' => $validated['unit'],
            'price' => $priceCents,
        ]);

        return back()->with('success', 'Produk / Jasa berhasil ditambahkan!');
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        // Otorisasi Tenant (Anti-IDOR)
        Gate::authorize('update', $product);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'sku' => ['nullable', 'string', 'max:100'],
            'unit' => ['required', 'string', 'max:50'],
            'price' => ['required', 'numeric', 'min:0', 'max:100000000000'],
        ]);

        $priceCents = (int) round(((float) $validated['price']) * 100);

        $product->update([
            'name' => $validated['name'],
            'sku' => $validated['sku'] ?? null,
            'unit' => $validated['unit'],
            'price' => $priceCents,
        ]);

        return back()->with('success', 'Data produk berhasil diperbarui!');
    }

    public function destroy(Product $product): RedirectResponse
    {
        // Otorisasi Tenant (Anti-IDOR)
        Gate::authorize('delete', $product);

        $product->delete();

        return back()->with('success', 'Produk berhasil dihapus.');
    }
}
