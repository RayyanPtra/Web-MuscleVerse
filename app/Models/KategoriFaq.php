<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KategoriFaq extends Model
{
    use HasFactory;

    protected $table = 'kategori_faq';

    protected $fillable = ['nama', 'deskripsi', 'urutan'];

    protected function casts(): array
    {
        return ['urutan' => 'integer'];
    }

    /** Satu kategori punya banyak FAQ (one-to-many). */
    public function faqs(): HasMany
    {
        return $this->hasMany(Faq::class, 'kategori_faq_id');
    }

    public function scopeUrut(Builder $query): Builder
    {
        return $query->orderBy('urutan')->orderBy('id');
    }
}
