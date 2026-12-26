<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi FAQ — dipakai bersama oleh panel admin (form) dan REST API (JSON).
 * PATCH = ubah sebagian (field yang tidak dikirim tidak divalidasi wajib).
 */
class FaqRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // hak akses sudah dijaga middleware auth / auth:sanctum
    }

    public function rules(): array
    {
        $wajib = $this->isMethod('patch') ? ['sometimes', 'required'] : ['required'];

        return [
            'kategori_faq_id' => ['nullable', 'integer', 'exists:kategori_faq,id'],
            'pertanyaan' => [...$wajib, 'string', 'max:200'],
            'jawaban' => ['nullable', 'string', 'max:2000'],
            'urutan' => [...$wajib, 'integer', 'min:0', 'max:100000'],
            'tampil' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return Pesan::umum();
    }

    public function attributes(): array
    {
        return ['kategori_faq_id' => 'Kategori', 'pertanyaan' => 'Pertanyaan', 'jawaban' => 'Jawaban', 'urutan' => 'Urutan', 'tampil' => 'Tampil'];
    }
}
