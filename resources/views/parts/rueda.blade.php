{{-- La rueda de una caja fuerte, a la derecha de la cabecera: 60 marcas y dos
     anillos que giran `$giro` grados (una expresión de Alpine), y un índice
     fijo del lado del texto. Con `$luz`, un color de CSS, el índice se
     enciende. `$clase` la coloca. Con movimiento reducido no gira. --}}
<svg viewBox="-100 -100 200 200" class="pointer-events-none absolute {{ $clase }}" aria-hidden="true" data-dial>
    <g class="text-content/[0.13] transition-transform duration-700 ease-[cubic-bezier(0.16,1,0.3,1)] motion-safe:rotate-(--giro)"
       x-bind:style="`--giro: ${ {{ $giro }} }deg`">
        <circle r="96" fill="none" stroke="currentColor" stroke-width="0.75" />
        @for ($marca = 0; $marca < 60; $marca++)
            <line x1="0" y1="-95" x2="0" y2="{{ $marca % 5 === 0 ? -84 : -90 }}" stroke="currentColor" stroke-width="{{ $marca % 5 === 0 ? 1.25 : 0.75 }}" transform="rotate({{ $marca * 6 }})" />
        @endfor
        <circle r="74" fill="none" stroke="currentColor" stroke-width="0.75" />
        @for ($radio = 0; $radio < 12; $radio++)
            <line x1="0" y1="-74" x2="0" y2="-58" stroke="currentColor" stroke-width="0.75" transform="rotate({{ $radio * 30 + 15 }})" />
        @endfor
    </g>
    <g class="text-content/[0.11]">
        <circle r="58" fill="none" stroke="currentColor" stroke-width="0.75" />
        <circle r="30" fill="currentColor" fill-opacity="0.25" stroke="currentColor" stroke-width="0.75" />
    </g>
    <path d="M-97.5 -14 A 98.5 98.5 0 0 0 -97.5 14" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"
          @class(['transition-[stroke,filter,color] duration-500', 'text-content/[0.22]' => ! $luz])
          @if ($luz) style="stroke: {{ $luz }}; filter: drop-shadow(0 0 5px color-mix(in oklab, {{ $luz }} 70%, transparent))" data-lit @endif />
</svg>
