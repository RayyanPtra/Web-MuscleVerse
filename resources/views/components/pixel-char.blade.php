@props([
    'hair' => '#2b1d12',
    'skin' => '#f5cba0',
    'shirt' => '#3f86ff',
    'pants' => '#34406b',
    'size' => 64,
])
<svg {{ $attributes->merge(['class' => 'pixel-char']) }} width="{{ $size * 0.75 }}" height="{{ $size }}" viewBox="0 0 24 32" shape-rendering="crispEdges" aria-hidden="true">
    <rect x="5" y="1" width="14" height="4" fill="{{ $hair }}"/>
    <rect x="7" y="4" width="10" height="7" fill="{{ $skin }}"/>
    <rect x="9" y="6" width="2" height="2" fill="#1d1a22"/>
    <rect x="13" y="6" width="2" height="2" fill="#1d1a22"/>
    <rect x="4" y="11" width="3" height="7" fill="{{ $skin }}"/>
    <rect x="17" y="11" width="3" height="7" fill="{{ $skin }}"/>
    <rect x="7" y="11" width="10" height="9" fill="{{ $shirt }}"/>
    <rect x="8" y="20" width="3" height="7" fill="{{ $pants }}"/>
    <rect x="13" y="20" width="3" height="7" fill="{{ $pants }}"/>
</svg>
