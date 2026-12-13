<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UmkmRequest;
use App\Models\Umkm;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UmkmController extends Controller
{
    public function index(Request $request): View
    {
        $umkms = Umkm::query()->withCount('products')
            ->when($request->filled('search'), fn ($q) => $q->where('name', 'like', '%'.$request->string('search').'%'))
            ->when(in_array($request->status, ['active', 'inactive']), fn ($q) => $q->where('is_active', $request->status === 'active'))
            ->orderBy('name')->paginate(10)->withQueryString();

        return view('admin.umkms.index', compact('umkms'));
    }

    public function create(): View
    {
        return view('admin.umkms.form', ['umkm' => new Umkm]);
    }

    public function store(UmkmRequest $request): RedirectResponse
    {
        Umkm::create($request->validated());

        return redirect()->route('admin.umkms.index')->with('success', 'UMKM berhasil ditambahkan.');
    }

    public function edit(Umkm $umkm): View
    {
        return view('admin.umkms.form', compact('umkm'));
    }

    public function update(UmkmRequest $request, Umkm $umkm): RedirectResponse
    {
        $umkm->update($request->validated());

        return redirect()->route('admin.umkms.index')->with('success', 'Data UMKM berhasil diperbarui.');
    }

    public function toggleStatus(Umkm $umkm): RedirectResponse
    {
        $umkm->update(['is_active' => ! $umkm->is_active]);

        return back()->with('success', $umkm->is_active ? 'UMKM berhasil diaktifkan.' : 'UMKM dinonaktifkan. Produknya tidak lagi tersedia bagi pembeli.');
    }
}
