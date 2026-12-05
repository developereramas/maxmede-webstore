<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tax;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TaxController extends Controller
{
    public function index(): View
    {
        return view('admin.taxes.index', ['taxes' => Tax::withCount('products')->orderBy('name')->paginate(20)]);
    }

    public function create(): View
    {
        return view('admin.taxes.form', ['tax' => new Tax(['is_active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        Tax::create($this->validated($request));

        return redirect()->route('admin.taxes.index')->with('success', 'Pajak berhasil ditambahkan.');
    }

    public function edit(Tax $tax): View
    {
        return view('admin.taxes.form', compact('tax'));
    }

    public function update(Request $request, Tax $tax): RedirectResponse
    {
        $tax->update($this->validated($request));

        return redirect()->route('admin.taxes.index')->with('success', 'Pajak berhasil diperbarui.');
    }

    public function destroy(Tax $tax): RedirectResponse
    {
        $tax->delete(); // tax_id produk otomatis jadi NULL

        return back()->with('success', 'Pajak berhasil dihapus.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'rate' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
