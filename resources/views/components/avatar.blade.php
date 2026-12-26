{{-- Avatar bulat berisi inisial, gaya aplikasi --}}
@props(['name' => '?', 'size' => 46, 'tone' => 0])
@php($tones = ['pink', 'blue', 'orange', 'green'])
<span {{ $attributes->merge(['class' => 'avatar avatar--' . $tones[$tone % 4], 'style' => '--s: ' . (int) $size . 'px']) }} aria-hidden="true">{{ mb_strtoupper(mb_substr(trim($name) ?: '?', 0, 1)) }}</span>
