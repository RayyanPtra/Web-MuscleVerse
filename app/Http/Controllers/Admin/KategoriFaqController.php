<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\KategoriFaqRequest;
use App\Models\KategoriFaq;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** CRUD kategori FAQ di panel admin (relasi: satu kategori punya banyak FAQ). */
class KategoriFaqController extends Controller
{
    public function index(): View
    {
        return view('admin.kategori.index', [
            'kategoriList' => KategoriFaq::withCount('faqs')->urut()->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.kategori.form', [
            'kategori' => new KategoriFaq(['urutan' => (KategoriFaq::max('urutan') ?? 0) + 10]),
        ]);
    }

    public function store(KategoriFaqRequest $request): RedirectResponse
    {
        $kategori = KategoriFaq::create($request->validated());

        return redirect()->route('admin.kategori.index')->with('status', 'Kategori "'.$kategori->nama.'" ditambahkan.');
    }

    public function edit(KategoriFaq $kategori): View
    {
        return view('admin.kategori.form', ['kategori' => $kategori->loadCount('faqs')]);
    }

    public function update(KategoriFaqRequest $request, KategoriFaq $kategori): RedirectResponse
    {
        $kategori->update($request->validated());

        return redirect()->route('admin.kategori.index')->with('status', 'Kategori "'.$kategori->nama.'" diperbarui.');
    }

    public function destroy(KategoriFaq $kategori): RedirectResponse
    {
        $jumlah = $kategori->faqs()->count();
        $kategori->delete(); // FAQ-nya tetap ada, hanya kategorinya dikosongkan

        $pesan = 'Kategori "'.$kategori->nama.'" dihapus.';
        if ($jumlah) {
            $pesan .= ' '.$jumlah.' FAQ di dalamnya sekarang tanpa kategori.';
        }

        return redirect()->route('admin.kategori.index')->with('status', $pesan);
    }
}
