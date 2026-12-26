@props(['tired' => false])
<svg {{ $attributes->merge(['class' => 'muscle-svg']) }} viewBox="0 0 320 120" aria-hidden="true">
    <rect x="4" y="38" width="44" height="44" rx="10" fill="#f2e6c8" stroke="#8a7650" stroke-width="5"/>
    <rect x="272" y="38" width="44" height="44" rx="10" fill="#f2e6c8" stroke="#8a7650" stroke-width="5"/>
    <path d="M48 60 Q160 -10 272 60 Q160 130 48 60 Z" fill="{{ $tired ? '#8e3b3b' : '#de5a50' }}" stroke="{{ $tired ? '#4a1717' : '#7c1f1f' }}" stroke-width="5"/>
    <path d="M85 60 Q160 20 235 60 Q160 100 85 60 Z" fill="none" stroke="{{ $tired ? '#c07070' : '#f39c8f' }}" stroke-width="3"/>
    <line x1="100" y1="60" x2="220" y2="60" stroke="{{ $tired ? '#c07070' : '#f39c8f' }}" stroke-width="3"/>
</svg>
