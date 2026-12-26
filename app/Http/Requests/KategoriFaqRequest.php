<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Validasi kategori FAQ — dipakai panel admin dan REST API. */
class KategoriFaqRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $wajib = $this->isMethod('patch') ? ['sometimes', 'required'] : ['required'];
        $kategori = $this->route('kategori');

        return [
            'nama' => [...$wajib, 'string', 'max:60', Rule::unique('kategori_faq', 'nama')->ignore($kategori)],
            'deskripsi' => ['nullable', 'string', 'max:200'],
            'urutan' => [...$wajib, 'integer', 'min:0', 'max:100000'],
        ];
    }

    public function messages(): array
    {
        return Pesan::umum() + ['nama.unique' => 'Kategori dengan nama ini sudah ada.'];
    }

    public function attributes(): array
    {
        return ['nama' => 'Nama kategori', 'deskripsi' => 'Deskripsi', 'urutan' => 'Urutan'];
    }
}
