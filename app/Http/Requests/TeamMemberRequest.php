<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Validasi anggota tim — dipakai panel admin dan REST API. */
class TeamMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $wajib = $this->isMethod('patch') ? ['sometimes', 'required'] : ['required'];

        return [
            'nama' => [...$wajib, 'string', 'max:100'],
            'peran' => [...$wajib, 'string', 'max:100'],
            'nim' => ['nullable', 'string', 'max:30'],
            'urutan' => [...$wajib, 'integer', 'min:0', 'max:100000'],
        ];
    }

    public function messages(): array
    {
        return Pesan::umum();
    }

    public function attributes(): array
    {
        return ['nama' => 'Nama', 'peran' => 'Peran', 'nim' => 'NIM', 'urutan' => 'Urutan'];
    }
}
