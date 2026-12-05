@php
    $photos = [
        'HEG-001' => 'HEG-001.jpg',
        'HEG-002' => 'HEG-002.jpg',
        'HEG-003' => 'HEG-003.webp',
        'HEG-004' => 'HEG-004.jpg',
        'HEG-005' => 'HEG-005.jpg',
        'HEG-006' => 'HEG-006.jpg',
        'HEG-007' => 'HEG-007.webp',
        'HEG-008' => 'HEG-008.jpg',
        'HEG-009' => 'HEG-009.jpg',
        'HEG-010' => 'HEG-010.jpg',
        'HEG-011' => 'HEG-011.jpg',
        'HEG-012' => 'HEG-012.jpg',
        'HEG-013' => 'HEG-013.jpg',
        'HEG-014' => 'HEG-014.jpg',
        'HEG-015' => 'HEG-015.jpg',
        'HEG-016' => 'HEG-016.webp',
        'HEG-017' => 'HEG-017.jpg',
        'HEG-018' => 'HEG-018.jpg',
        'HEG-019' => 'HEG-019.jpg',
        'HEG-020' => 'HEG-020.jpg',
    ];
    $illustrations = [
        'HEG-001' => 'cement',
        'HEG-002' => 'brick',
        'HEG-003' => 'drill',
        'HEG-004' => 'cable',
        'HEG-005' => 'hammer',
        'HEG-006' => 'sand',
        'HEG-007' => 'rebar',
        'HEG-008' => 'pipe',
        'HEG-009' => 'paint',
        'HEG-010' => 'pliers',
        'HEG-011' => 'screwdriver',
        'HEG-012' => 'wrench',
        'HEG-013' => 'disc',
        'HEG-014' => 'screw',
        'HEG-015' => 'nails',
        'HEG-016' => 'switch',
        'HEG-017' => 'outlet',
        'HEG-018' => 'tape',
        'HEG-019' => 'silicone',
        'HEG-020' => 'helmet',
    ];
    $photo = $photos[strtoupper($sku)] ?? null;
    $illustration = $illustrations[strtoupper($sku)] ?? 'box';
    $sizeClass = isset($size) && $size === 'large' ? ' product-art--large' : '';
@endphp

<span class="product-art product-art--{{ $illustration }}{{ $sizeClass }}" aria-hidden="true">
    @if ($photo)
        <img src="{{ asset('images/products/' . $photo) }}" alt="" loading="lazy" decoding="async">
    @else
    <svg viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
        @switch($illustration)
            @case('cement')
                <path d="M22 12h20l5 8v32H17V20l5-8Z" fill="#CBD5E1" stroke="#64748B" stroke-width="2"/>
                <path d="M22 12h20l-4 9H18l4-9Z" fill="#94A3B8"/>
                <path d="M21 29h22v13H21z" fill="#F8FAFC" stroke="#94A3B8" stroke-width="2"/>
                <path d="M25 34h14m-14 4h9" stroke="#64748B" stroke-width="2" stroke-linecap="round"/>
                @break
            @case('brick')
                <path d="M13 25h18v13H13zM33 25h18v13H33zM23 40h18v13H23z" fill="#F97362" stroke="#9A3412" stroke-width="2"/>
                <path d="M22 25v6m20-6v6m-10 9v6" stroke="#FDBA74" stroke-width="2"/>
                @break
            @case('drill')
                <path d="M14 19h27q6 0 6 6v10H30l-5 16h-9l4-17h-6z" fill="#FBBF24" stroke="#92400E" stroke-width="2" stroke-linejoin="round"/>
                <path d="M47 24h7v7h-7m7 3h6" stroke="#475569" stroke-width="3" stroke-linecap="round"/>
                <path d="M33 36h9v12h-9z" fill="#334155"/>
                @break
            @case('cable')
                <circle cx="32" cy="33" r="20" stroke="#2563EB" stroke-width="6"/>
                <circle cx="32" cy="33" r="11" stroke="#60A5FA" stroke-width="4"/>
                <path d="M43 48c7 5 12 2 12-4v-5" stroke="#1D4ED8" stroke-width="4" stroke-linecap="round"/>
                @break
            @case('hammer')
                <path d="m27 28 8 6-15 21-8-6 15-21Z" fill="#B45309"/>
                <path d="m20 20 7-8 23 14-7 9-9-5-5 4-8-6 4-5-5-3Z" fill="#64748B" stroke="#334155" stroke-width="2" stroke-linejoin="round"/>
                @break
            @case('sand')
                <path d="M9 49c5-13 12-16 17-11 5-14 14-17 20-5 5-4 9 2 10 16H9Z" fill="#F4C66A" stroke="#B7791F" stroke-width="2"/>
                <circle cx="21" cy="44" r="1.5" fill="#B7791F"/><circle cx="35" cy="43" r="1.5" fill="#B7791F"/><circle cx="45" cy="48" r="1.5" fill="#B7791F"/>
                @break
            @case('rebar')
                <path d="M18 15v35m14-38v38m14-35v35" stroke="#64748B" stroke-width="5" stroke-linecap="round"/>
                <path d="m15 22 6-4m-6 12 6-4m-6 12 6-4m8-14 6-4m-6 12 6-4m-6 12 6-4m8-14 6-4m-6 12 6-4m-6 12 6-4" stroke="#CBD5E1" stroke-width="2" stroke-linecap="round"/>
                @break
            @case('pipe')
                <path d="M17 12h9v31h-9zM29 19h9v31h-9zM41 12h9v31h-9z" fill="#BAE6FD" stroke="#0284C7" stroke-width="2"/>
                <path d="M17 20h9m3 7h9m3-7h9" stroke="#E0F2FE" stroke-width="3"/>
                @break
            @case('paint')
                <path d="M21 19h22l-3 34H24l-3-34Z" fill="#F8FAFC" stroke="#475569" stroke-width="2"/>
                <path d="M20 26h24l-1 13H21z" fill="#60A5FA"/>
                <path d="M24 16q0-7 8-7t8 7m-20 3h24" stroke="#64748B" stroke-width="3" stroke-linecap="round"/>
                @break
            @case('pliers')
                <path d="m27 30-13 20m23-20 13 20" stroke="#EF4444" stroke-width="7" stroke-linecap="round"/>
                <path d="m26 29-8-11q-2-4 2-7l10 12m8 6 8-11q2-4-2-7L34 23" fill="#94A3B8" stroke="#475569" stroke-width="2" stroke-linejoin="round"/>
                <circle cx="32" cy="30" r="5" fill="#FBBF24" stroke="#92400E" stroke-width="2"/>
                @break
            @case('screwdriver')
                <path d="M27 34h10v20H27z" fill="#F97316" stroke="#9A3412" stroke-width="2"/>
                <path d="M29 34V15h6v19m-3-19v-7m0 45v4" stroke="#64748B" stroke-width="3" stroke-linecap="round"/>
                <path d="M28 42h8" stroke="#FDBA74" stroke-width="2"/>
                @break
            @case('wrench')
                <path d="M39 13a14 14 0 0 0-17 18L11 42a6 6 0 0 0 9 9l11-11a14 14 0 0 0 18-17l-9 9-9-9 8-10Z" fill="#94A3B8" stroke="#475569" stroke-width="2" stroke-linejoin="round"/>
                <circle cx="16" cy="46" r="2" fill="#E2E8F0"/>
                @break
            @case('disc')
                <circle cx="32" cy="32" r="22" fill="#FB7185" stroke="#9F1239" stroke-width="3"/>
                <circle cx="32" cy="32" r="7" fill="#F8FAFC" stroke="#9F1239" stroke-width="2"/>
                <path d="M32 10v8m22 14h-8M32 54v-8M10 32h8" stroke="#FDA4AF" stroke-width="2"/>
                @break
            @case('screw')
                <path d="m21 20 23 23m-6-28 11 11M17 24l23 23m-21-9 11 11" stroke="#64748B" stroke-width="5" stroke-linecap="round"/>
                <path d="m38 12 14 14M15 16l8 8m18 18 8 8" stroke="#CBD5E1" stroke-width="2"/>
                @break
            @case('nails')
                <path d="M20 16v34m12-39v39m12-34v34" stroke="#94A3B8" stroke-width="4" stroke-linecap="round"/>
                <path d="M16 16h8m4-5h8m4 5h8" stroke="#475569" stroke-width="3" stroke-linecap="round"/>
                @break
            @case('switch')
                <rect x="17" y="9" width="30" height="46" rx="6" fill="#F8FAFC" stroke="#94A3B8" stroke-width="2"/>
                <rect x="25" y="16" width="14" height="28" rx="5" fill="#DBEAFE" stroke="#2563EB" stroke-width="2"/>
                <path d="M32 20v17" stroke="#2563EB" stroke-width="4" stroke-linecap="round"/>
                <circle cx="32" cy="49" r="2" fill="#94A3B8"/>
                @break
            @case('outlet')
                <rect x="13" y="12" width="38" height="42" rx="9" fill="#F8FAFC" stroke="#94A3B8" stroke-width="2"/>
                <rect x="19" y="19" width="26" height="28" rx="8" fill="#E0F2FE" stroke="#38BDF8" stroke-width="2"/>
                <path d="M26 27v7m12-7v7m-6 7v2" stroke="#2563EB" stroke-width="3" stroke-linecap="round"/>
                @break
            @case('tape')
                <circle cx="32" cy="32" r="22" fill="#FDE047" stroke="#A16207" stroke-width="3"/>
                <circle cx="32" cy="32" r="10" fill="#F8FAFC" stroke="#A16207" stroke-width="3"/>
                <path d="M46 46 55 55" stroke="#FACC15" stroke-width="7" stroke-linecap="round"/>
                @break
            @case('silicone')
                <path d="M19 18h25v28H19z" fill="#E2E8F0" stroke="#64748B" stroke-width="2"/>
                <path d="m44 25 10 4v6l-10 4m-25-16h25v16H19z" fill="#F8FAFC" stroke="#64748B" stroke-width="2" stroke-linejoin="round"/>
                <path d="M23 23h17v18H23z" fill="#60A5FA"/>
                <path d="M54 29h5v6h-5" fill="#CBD5E1" stroke="#64748B" stroke-width="2"/>
                @break
            @case('helmet')
                <path d="M11 40a21 21 0 0 1 42 0v5H11v-5Z" fill="#FBBF24" stroke="#B45309" stroke-width="2"/>
                <path d="M32 19v21m-10-19 4 19m16-19-4 19M8 45h48v6H8z" fill="#FDE68A" stroke="#B45309" stroke-width="2" stroke-linejoin="round"/>
                @break
            @default
                <path d="m12 22 20-11 20 11v27L32 60 12 49V22Z" fill="#BFDBFE" stroke="#2563EB" stroke-width="2" stroke-linejoin="round"/>
                <path d="m12 22 20 12 20-12M32 34v26" stroke="#2563EB" stroke-width="2"/>
        @endswitch
    </svg>
    @endif
</span>
