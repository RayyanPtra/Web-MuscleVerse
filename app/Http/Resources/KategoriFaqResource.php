<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Format JSON kategori FAQ. */
class KategoriFaqResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nama' => $this->nama,
            'deskripsi' => $this->deskripsi,
            'urutan' => $this->urutan,
            'jumlah_faq' => $this->whenCounted('faqs'),
            'faq' => FaqResource::collection($this->whenLoaded('faqs')),
            'dibuat_at' => $this->created_at?->toIso8601String(),
            'diubah_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
