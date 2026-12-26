<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Format JSON anggota tim. */
class TeamMemberResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nama' => $this->nama,
            'peran' => $this->peran,
            'nim' => $this->nim,
            'urutan' => $this->urutan,
            'dibuat_oleh' => $this->whenLoaded('pembuat', fn () => $this->pembuat?->name),
            'dibuat_at' => $this->created_at?->toIso8601String(),
            'diubah_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
