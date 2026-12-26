<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\FaqRequest;
use App\Models\Faq;
use App\Models\KategoriFaq;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FaqController extends Controller
{
    public function index(Request $request): View
    {
        $kategoriId = $request->integer('kategori') ?: null;

        return view('admin.faq.index', [
            'faqs' => Faq::with(['kategori', 'pembuat'])
                ->when($kategoriId, fn ($q) => $q->where('kategori_faq_id', $kategoriId))
                ->urut()->get(),
            'kategoriList' => KategoriFaq::urut()->get(),
            'kategoriId' => $kategoriId,
        ]);
    }

    public function create(): View
    {
        return view('admin.faq.form', [
            'faq' => new Faq(['tampil' => true, 'urutan' => (Faq::max('urutan') ?? 0) + 10]),
            'kategoriList' => KategoriFaq::urut()->get(),
        ]);
    }

    public function store(FaqRequest $request): RedirectResponse
    {
        $faq = new Faq($this->data($request));
        $faq->dibuat_oleh = $request->user()->id;
        $faq->save();

        return redirect()->route('admin.faq.index')->with('status', 'Pertanyaan "'.$faq->pertanyaan.'" ditambahkan.');
    }

    public function edit(Faq $faq): View
    {
        return view('admin.faq.form', ['faq' => $faq, 'kategoriList' => KategoriFaq::urut()->get()]);
    }

    public function update(FaqRequest $request, Faq $faq): RedirectResponse
    {
        $faq->update($this->data($request));

        return redirect()->route('admin.faq.index')->with('status', 'Pertanyaan "'.$faq->pertanyaan.'" diperbarui.');
    }

    public function destroy(Faq $faq): RedirectResponse
    {
        $faq->delete();

        return redirect()->route('admin.faq.index')->with('status', 'Pertanyaan "'.$faq->pertanyaan.'" dihapus.');
    }

    /** Checkbox yang tidak dicentang tidak terkirim, jadi "tampil" diambil dari ada/tidaknya. */
    private function data(FaqRequest $request): array
    {
        return ['tampil' => $request->boolean('tampil')] + $request->validated();
    }
}
