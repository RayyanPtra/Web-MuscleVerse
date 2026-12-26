{{-- Maskot aplikasi Muscle Verse (otot + tulang + resource), gaya UI aplikasi v0.3 --}}
@props(['resources' => true])
@php($u = 'mv' . \Illuminate\Support\Str::random(6))
<svg {{ $attributes->merge(['class' => 'mascot']) }} viewBox="0 0 320 230" aria-hidden="true">
    <defs>
        <linearGradient id="{{ $u }}-bone" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0" stop-color="#fbf3df"/><stop offset="1" stop-color="#ead9b3"/>
        </linearGradient>
        <linearGradient id="{{ $u }}-pink" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0" stop-color="#fa8ea2"/><stop offset="1" stop-color="#e5436a"/>
        </linearGradient>
        <linearGradient id="{{ $u }}-atp" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0" stop-color="#ffbe4d"/><stop offset="1" stop-color="#f0782a"/>
        </linearGradient>
        <linearGradient id="{{ $u }}-ca" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0" stop-color="#35d0ea"/><stop offset="1" stop-color="#4b7cf5"/>
        </linearGradient>
        <linearGradient id="{{ $u }}-glu" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0" stop-color="#3fd99a"/><stop offset="1" stop-color="#14a374"/>
        </linearGradient>
    </defs>

    <ellipse cx="160" cy="212" rx="112" ry="12" fill="#3b2a9e" opacity=".28"/>

    {{-- tulang kiri & kanan --}}
    <g fill="url(#{{ $u }}-bone)">
        <rect x="26" y="96" width="96" height="54" rx="27"/>
        <circle cx="42" cy="92" r="20"/><circle cx="42" cy="154" r="20"/>
        <rect x="198" y="96" width="96" height="54" rx="27"/>
        <circle cx="278" cy="92" r="20"/><circle cx="278" cy="154" r="20"/>
    </g>

    {{-- otot --}}
    <circle cx="160" cy="123" r="74" fill="url(#{{ $u }}-pink)"/>
    <ellipse cx="146" cy="70" rx="28" ry="10" fill="#fff" opacity=".3" transform="rotate(-12 146 70)"/>
    <g fill="none" stroke="#fff" stroke-opacity=".55" stroke-width="4" stroke-linecap="round">
        <path d="M99 123 Q160 62 221 123 Q160 184 99 123 Z"/>
        <line x1="114" y1="123" x2="206" y2="123"/>
    </g>

    @if ($resources)
        <circle cx="62" cy="36" r="25" fill="url(#{{ $u }}-atp)"/>
        <path d="M66 20 L52 40 H62 L58 54 L73 32 H63 Z" fill="#fff"/>
        <circle cx="264" cy="40" r="27" fill="url(#{{ $u }}-ca)"/>
        <text x="262" y="46" text-anchor="middle" font-size="17" font-weight="800" fill="#fff" font-family="'Plus Jakarta Sans', sans-serif">Ca<tspan font-size="10" dy="-7">2+</tspan></text>
        <path d="M256 158 l17 10 v20 l-17 10 l-17 -10 v-20 Z" fill="url(#{{ $u }}-glu)"/>
        <path d="M160 6 l4 11 l11 4 l-11 4 l-4 11 l-4 -11 l-11 -4 l11 -4 Z" fill="#fff"/>
    @endif
</svg>
