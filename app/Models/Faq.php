<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Faq extends Model
{
    use HasFactory;

    protected $fillable = ['kategori_faq_id', 'pertanyaan', 'jawaban', 'urutan', 'tampil'];

    protected function casts(): array
    {
        return ['tampil' => 'boolean', 'urutan' => 'integer', 'kategori_faq_id' => 'integer'];
    }

    /** FAQ termasuk dalam satu kategori (boleh kosong). */
    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriFaq::class, 'kategori_faq_id');
    }

    /** Admin yang menambahkan FAQ ini. */
    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    /** Urutan tampil di beranda & panel admin. */
    public function scopeUrut(Builder $query): Builder
    {
        return $query->orderBy('urutan')->orderBy('id');
    }

    public function scopeTampil(Builder $query): Builder
    {
        return $query->where('tampil', true);
    }
}
