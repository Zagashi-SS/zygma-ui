{{--
    El rail: la columna de filtros o de navegación a la izquierda del
    contenido, como la de Bitácora › Registros (niveles y archivos). Es sólo la
    columna —su ancho, su filete y su scroll—; las secciones llegan por el slot.

    Desde `lg` va a la izquierda con `width` de ancho y un filete a la
    derecha; por debajo va arriba, a todo lo ancho, con el filete abajo.

    Con `resizable`, desde `lg` su borde derecho se arrastra para ensancharlo o
    estrecharlo entre `min` y `max` (en px, nunca más de media pantalla). Con
    `persist`, una clave por pantalla, el ancho se guarda en `localStorage`;
    sin ella dura hasta recargar. La misma manija que el inspector.

    Sin hoja propia, por lo mismo que el inspector: vive dentro de Livewire.
--}}
@props([
    // El nombre para un lector de pantalla: «Filtrar registros».
    'label' => null,
    // El ancho de partida desde `lg`, en cualquier unidad de CSS.
    'width' => '15rem',
    'resizable' => false,
    'min' => 192,
    'max' => 384,
    'persist' => null,
])

@php
    // El ancho vive en una variable de <html>: ver la manija.
    $variable = '--zygma-w-rail'.($persist ? '-'.\Illuminate\Support\Str::slug($persist) : '');
@endphp

<nav
    {{ $attributes->class([
        'zygma-rail relative flex min-h-0 flex-col border-line max-lg:w-full max-lg:border-b lg:shrink-0 lg:border-r',
        'lg:w-[min(var(--zygma-w),50vw)]',
        // El sitio de la franja de la manija: el contenido no queda debajo.
        'lg:pr-2' => $resizable,
    ]) }}
    style="--zygma-w: var({{ $variable }}, {{ $width }})"
    @if ($label) aria-label="{{ $label }}" @endif
>
    <div class="min-h-0 flex-1 overflow-y-auto overscroll-contain">
        {{ $slot }}
    </div>

    @if ($resizable)
        @include('zygma-ui::parts.resize-handle', [
            'side' => 'right',
            'var' => $variable,
            'persist' => $persist ? 'zygma-ui:rail:'.$persist : null,
            'min' => $min,
            'max' => $max,
            'label' => __('zygma-ui::rail.resize'),
        ])
    @endif
</nav>
