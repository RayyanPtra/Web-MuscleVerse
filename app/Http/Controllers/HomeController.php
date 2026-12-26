<?php

namespace App\Http\Controllers;

use App\Models\Faq;
use App\Models\KategoriFaq;
use App\Models\TeamMember;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $faqs = Faq::tampil()->with('kategori')->urut()->get();

        // Kelompokkan FAQ per kategori (urutan kategori), FAQ tanpa kategori di akhir
        $urutKategori = KategoriFaq::urut()->pluck('id')->flip();
        $faqGroups = $faqs
            ->groupBy(fn (Faq $f) => $f->kategori_faq_id ?? 0)
            ->sortBy(fn ($group, $id) => $id ? $urutKategori[$id] ?? PHP_INT_MAX - 1 : PHP_INT_MAX)
            ->map(fn ($group) => ['nama' => $group->first()->kategori?->nama ?? 'Lainnya', 'faqs' => $group])
            ->values();

        return view('home', [
            'faqs' => $faqs,
            'faqGroups' => $faqGroups,
            'team' => TeamMember::urut()->get(),
        ]);
    }
}
