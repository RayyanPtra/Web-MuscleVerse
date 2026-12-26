<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Models\KategoriFaq;
use App\Models\TeamMember;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('admin.dashboard', [
            'faqCount' => Faq::count(),
            'faqHidden' => Faq::where('tampil', false)->count(),
            'faqEmpty' => Faq::whereNull('jawaban')->orWhere('jawaban', '')->count(),
            'teamCount' => TeamMember::count(),
            'kategoriCount' => KategoriFaq::count(),
            'faqTanpaKategori' => Faq::whereNull('kategori_faq_id')->count(),
        ]);
    }
}
