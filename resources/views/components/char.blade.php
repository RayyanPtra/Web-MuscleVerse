{{-- Ikon karakter aplikasi: aktin, miosin, titin, troponin --}}
@props(['name' => 'aktin', 'size' => 48])
<span {{ $attributes->merge(['class' => 'char char--' . $name, 'style' => '--s: ' . (int) $size . 'px']) }} aria-hidden="true">
    <svg viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">
        @switch($name)
            @case('miosin')
                <circle cx="16.5" cy="7.5" r="3" fill="#fff" stroke="none"/><path d="M14.5 9.5 6 18"/>
                @break
            @case('titin')
                <path d="M3 12h4l2-5 3 10 2-5h7"/>
                @break
            @case('troponin')
                <path d="M12 4.5 18.5 8v8L12 19.5 5.5 16V8Z" fill="#fff" stroke="none"/>
                @break
            @default
                <circle cx="6" cy="13" r="2.6" fill="#fff" stroke="none"/><circle cx="12" cy="9.5" r="2.6" fill="#fff" stroke="none"/><circle cx="12" cy="15.5" r="2.6" fill="#fff" stroke="none"/><circle cx="18" cy="11" r="2.6" fill="#fff" stroke="none"/>
        @endswitch
    </svg>
</span>
