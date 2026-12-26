<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\FaqRequest;
use App\Http\Resources\FaqResource;
use App\Models\Faq;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * REST API FAQ.
 * Publik  : GET /api/faq, GET /api/faq/{id}  (hanya FAQ yang tampil)
 * Admin   : POST, PUT/PATCH, DELETE          (wajib token)
 */
class FaqController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filter = $request->validate([
            'kategori' => ['nullable', 'integer'],
            'cari' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ], [], ['kategori' => 'Kategori', 'cari' => 'Kata kunci', 'per_page' => 'Jumlah per halaman']);

        $admin = $this->isAdmin($request);

        $faqs = Faq::query()
            ->with($admin ? ['kategori', 'pembuat'] : ['kategori'])
            ->unless($admin, fn ($q) => $q->tampil())
            ->when($filter['kategori'] ?? null, fn ($q, $id) => $q->where('kategori_faq_id', $id))
            ->when($filter['cari'] ?? null, fn ($q, $cari) => $q->where(fn ($w) => $w
                ->where('pertanyaan', 'like', '%'.$cari.'%')
                ->orWhere('jawaban', 'like', '%'.$cari.'%')))
            ->urut()
            ->paginate($filter['per_page'] ?? 15)
            ->withQueryString();

        return FaqResource::collection($faqs);
    }

    public function show(Request $request, Faq $faq): FaqResource
    {
        $admin = $this->isAdmin($request);
        abort_if(! $faq->tampil && ! $admin, 404);

        return new FaqResource($faq->load($admin ? ['kategori', 'pembuat'] : ['kategori']));
    }

    public function store(FaqRequest $request): JsonResponse
    {
        $faq = new Faq($request->validated());
        $faq->dibuat_oleh = $request->user()->id;
        $faq->save();

        return (new FaqResource($faq->refresh()->load(['kategori', 'pembuat'])))
            ->additional(['message' => 'FAQ berhasil ditambahkan.'])
            ->response()
            ->setStatusCode(201);
    }

    public function update(FaqRequest $request, Faq $faq): FaqResource
    {
        $faq->update($request->validated());

        return (new FaqResource($faq->load(['kategori', 'pembuat'])))
            ->additional(['message' => 'FAQ berhasil diperbarui.']);
    }

    public function destroy(Faq $faq): JsonResponse
    {
        $faq->delete();

        return response()->json(['message' => 'FAQ "'.$faq->pertanyaan.'" berhasil dihapus.']);
    }

    /** Endpoint publik tetap bisa membaca token: admin melihat FAQ yang disembunyikan juga. */
    private function isAdmin(Request $request): bool
    {
        return auth('sanctum')->check();
    }
}
