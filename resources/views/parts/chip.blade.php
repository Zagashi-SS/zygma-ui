{{-- Chip EMV: placa dorada biselada con los ocho contactos grabados. El
     grabado es una línea oscura y otra clara desplazadas, que es lo que hace
     que parezca hundido. --}}
<svg class="absolute" style="left: {{ $left }}; top: {{ $top }}; width: {{ $width }}; height: {{ $height }};" viewBox="0 0 40 30" aria-hidden="true">
    <defs>
        <linearGradient id="{{ $gid }}-edge" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0" stop-color="#fff3c9"/><stop offset="1" stop-color="#6e4f14"/>
        </linearGradient>
        <linearGradient id="{{ $gid }}-face" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0" stop-color="#f7e4a6"/><stop offset="0.5" stop-color="#d6ae55"/><stop offset="1" stop-color="#9a7126"/>
        </linearGradient>
    </defs>
    <rect x="0.5" y="0.5" width="39" height="29" rx="4.6" fill="url(#{{ $gid }}-edge)"/>
    <rect x="1.5" y="1.5" width="37" height="27" rx="3.8" fill="url(#{{ $gid }}-face)"/>
    <g fill="none" stroke-linecap="round">
        <path d="M1.5 10.5H12.5 M1.5 19.5H12.5 M27.5 10.5H38.5 M27.5 19.5H38.5 M12.5 1.5V8.5 M12.5 21.5V28.5 M27.5 1.5V8.5 M27.5 21.5V28.5" stroke="#5f4210" stroke-width="0.9" opacity="0.75"/>
        <path d="M1.5 11.2H12.5 M1.5 20.2H12.5 M27.5 11.2H38.5 M27.5 20.2H38.5 M13.2 1.5V8.5 M13.2 21.5V28.5 M28.2 1.5V8.5 M28.2 21.5V28.5" stroke="#fff4cc" stroke-width="0.5" opacity="0.6"/>
        <rect x="12.5" y="8.5" width="15" height="13" rx="3.6" stroke="#5f4210" stroke-width="0.9" opacity="0.75"/>
        <rect x="13.2" y="9.2" width="15" height="13" rx="3.6" stroke="#fff4cc" stroke-width="0.5" opacity="0.55"/>
    </g>
    <path d="M2.5 7 Q20 -1 37.5 4.5 L37.5 8.5 Q20 4.5 2.5 11.5Z" fill="#fff" opacity="0.16"/>
</svg>
