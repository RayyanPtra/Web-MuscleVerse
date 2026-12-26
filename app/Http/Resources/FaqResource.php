<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Format JSON FAQ, termasuk data relasi kategori & admin pembuat. */
class FaqResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'pertanyaan' => $this->pertanyaan,
            'jawaban' => $this->jawaban,
            'urutan' => $this->urutan,
            'tampil' => $this->tampil,
            'kategori' => $this->whenLoaded('kategori', fn () => $this->kategori
                ? ['id' => $this->kategori->id, 'nama' => $this->kategori->nama]
                : null),
            'dibuat_oleh' => $this->whenLoaded('pembuat', fn () => $this->pembuat?->name),
            'dibuat_at' => $this->created_at?->toIso8601String(),
            'diubah_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
