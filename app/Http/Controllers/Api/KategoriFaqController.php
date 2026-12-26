<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\KategoriFaqRequest;
use App\Http\Resources\KategoriFaqResource;
use App\Models\KategoriFaq;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * REST API kategori FAQ (relasi one-to-many ke FAQ).
 * GET /api/kategori-faq/{id} ikut menampilkan daftar FAQ di kategori itu.
 */
class KategoriFaqController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $admin = auth('sanctum')->check();

        return KategoriFaqResource::collection(
            KategoriFaq::withCount(['faqs' => fn ($q) => $q->unless($admin, fn ($w) => $w->tampil())])->urut()->get()
        );
    }

    public function show(KategoriFaq $kategori): KategoriFaqResource
    {
        $admin = auth('sanctum')->check();

        return new KategoriFaqResource($kategori->load(['faqs' => fn ($q) => $q->unless($admin, fn ($w) => $w->tampil())->urut()]));
    }

    public function store(KategoriFaqRequest $request): JsonResponse
    {
        $kategori = KategoriFaq::create($request->validated());

        return (new KategoriFaqResource($kategori->refresh()))
            ->additional(['message' => 'Kategori berhasil ditambahkan.'])
            ->response()
            ->setStatusCode(201);
    }

    public function update(KategoriFaqRequest $request, KategoriFaq $kategori): KategoriFaqResource
    {
        $kategori->update($request->validated());

        return (new KategoriFaqResource($kategori))->additional(['message' => 'Kategori berhasil diperbarui.']);
    }

    public function destroy(KategoriFaq $kategori): JsonResponse
    {
        $jumlah = $kategori->faqs()->count();
        $kategori->delete(); // FAQ di dalamnya tidak ikut terhapus, kategorinya jadi kosong (nullOnDelete)

        return response()->json([
            'message' => 'Kategori "'.$kategori->nama.'" berhasil dihapus.',
            'faq_tanpa_kategori' => $jumlah,
        ]);
    }
}
