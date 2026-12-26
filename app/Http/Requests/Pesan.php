<?php

namespace App\Http\Requests;

/** Pesan validasi berbahasa Indonesia yang dipakai semua FormRequest. */
final class Pesan
{
    public static function umum(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'string' => ':attribute harus berupa teks.',
            'max' => ':attribute maksimal :max karakter.',
            'urutan.max' => ':attribute maksimal :max.',
            'integer' => ':attribute harus berupa angka.',
            'min' => ':attribute minimal :min.',
            'boolean' => ':attribute harus true atau false.',
            'exists' => ':attribute yang dipilih tidak ditemukan.',
        ];
    }
}
