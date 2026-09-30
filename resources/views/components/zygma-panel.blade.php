{{--
    Un panel de contenido: el marco donde vive casi todo. Borde, fondo y
    redondeo, con cabecera y pie opcionales separados por su filete.

    NO trae relleno por defecto, y eso sale de contar: de los 231 paneles que
    la app de origen escribe a mano, 176 no lo llevan. Lo que hay dentro suele ser una
    lista o una tabla cuyos filetes tienen que llegar de borde a borde, y un
    relleno en el marco los dejaría cortos. Quien quiera la caja acolchada pide
    `padded`.

    Sin `glow` no lleva hoja: todo lo que hace son utilidades. La hoja sólo
    se inyecta con la luz de cabecera, así que un panel de lista o de tabla
    —casi todos— no paga un `@once` que no usa.

    Se llama `panel` y no `card` porque `<x-zygma-card>` es una tarjeta bancaria
    —con su chip, su banda y su geometría ISO— y son cosas distintas. El nombre
    sale del token sobre el que se pinta: `--ui-panel`.
--}}
@props([
    // Atajo para una cabecera de solo título. Con el slot `header` mandas tú.
    'title' => null,
    'size' => 'md',
    // Acolcha el contenido. Sin él, lo reparte quien lo mete.
    'padded' => false,
    // Luz de cabecera: dawn, corner o edge. `glow` a secas es dawn. Para un
    // panel que abre algo —una tarjeta, un resumen—, no para una lista.
    'glow' => null,
    // El color de la luz, cualquier color CSS. Sin él, el acento.
    'tint' => null,
])

@php
    // Cadenas completas: Tailwind arma el CSS leyendo el código fuente.
    [$radio, $sangria, $relleno] = match ($size) {
        'sm' => ['rounded-lg', 'px-3 py-2', 'p-3'],
        'lg' => ['rounded-2xl', 'px-5 py-4', 'p-5'],
        default => ['rounded-xl', 'px-4 py-3', 'p-4'],
    };

    $conCabecera = $title !== null || isset($header);

    $luz = match ($glow) {
        true, 'dawn' => 'dawn',
        'corner', 'edge' => $glow,
        default => null,
    };
@endphp

<div {{ $attributes->class(['border border-line bg-panel', $radio, "zygma-panel-glow zygma-panel-{$luz}" => $luz !== null])->style(["--zygma-panel-tinta: {$tint}" => $luz !== null && $tint !== null]) }}>
    {{-- La hoja va dentro del marco y no antes: fuera serían dos elementos
         raíz, y un componente Livewire cuya vista sea sólo este panel
         reventaría. Un `<style>` no genera caja, así que tampoco cuenta como
         hijo de un `grid` o un `flex` que se monte sobre el panel. --}}
    @if ($luz)
        @once
            <style>{!! app('zygma-ui.panel-styles') !!}</style>
        @endonce
    @endif

    @if ($conCabecera)
        <div class="flex items-center justify-between gap-3 border-b border-line {{ $sangria }}">
            @isset($header)
                {{ $header }}
            @else
                <h3 class="text-sm font-semibold text-content">{{ $title }}</h3>
            @endisset
        </div>
    @endif

    {{-- Sin `padded` el slot va a pelo, sin un `<div>` de más: un envoltorio
         que no hace nada rompe un `grid` o un `flex` que quien lo use monte
         sobre el panel. --}}
    @if ($padded)
        <div class="{{ $relleno }}">{{ $slot }}</div>
    @else
        {{ $slot }}
    @endif

    @isset($footer)
        {{-- Las acciones a la derecha, que es donde acaba de leerse la caja.
             Otro reparto se monta con un `flex` propio dentro del slot. --}}
        <div class="flex items-center justify-end gap-2 border-t border-line {{ $sangria }}">
            {{ $footer }}
        </div>
    @endisset
</div>
