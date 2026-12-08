{{--
    Un dato con su nombre: el rótulo pequeño encima, el valor debajo y, si hace
    falta, una nota que lo matiza.

    El valor va en el slot porque es lo único que no se puede describir con un
    prop: a veces es una cifra, a veces lleva su propio formato, y a veces es
    un enlace.
--}}
@props([
    'label',
    'note' => null,
    // Los cuatro tonos de siempre. Sin tono, el valor va en el color del
    // texto: un dato que no es bueno ni malo no se tiñe.
    'tone' => null,
    'size' => 'md',
    // Las cifras van en monoespaciada y con cifras de ancho fijo, que es lo
    // que las alinea en una fila y evita que bailen al cambiar. Un valor de
    // texto pide `:mono="false"`.
    'mono' => true,
])

@php
    // Cadenas completas: Tailwind arma el CSS leyendo el código fuente.
    $medida = match ($size) {
        'sm' => 'text-sm',
        'lg' => 'text-lg',
        'xl' => 'text-2xl tracking-tight',
        default => 'text-base',
    };

    $color = match ($tone) {
        'success' => 'text-success',
        'warning' => 'text-warning',
        'danger' => 'text-danger',
        'info' => 'text-info',
        default => null,
    };
@endphp

@assets
<style>{!! app('zygma-ui.stat-styles') !!}</style>
@endassets

<div {{ $attributes }}>
    <p class="zygma-stat-rotulo">{{ $label }}</p>

    {{-- Un `<div>` y no un `<p>`: un bloque en el slot cerraba el párrafo
         antes de tiempo (DUI-67). --}}
    <div @class(['zygma-stat-valor', $medida, 'font-mono tabular-nums' => $mono, ...array_filter([$color])])>
        {{ $slot }}
    </div>

    @isset($note)
        <p class="zygma-stat-nota mt-0.5">{{ $note }}</p>
    @endisset
</div>
