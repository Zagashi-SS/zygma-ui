{{--
    Un dato de una sección del inspector: su nombre y su valor entero, que se
    parte por donde haga falta. Se pinta según el `layout` de su sección.

    `mono` para lo que se compara —una IP, un hash—; `muted` para lo que
    falta, como una ubicación que sólo existe en producción; `wide` para que
    una celda ocupe su fila.

    Los bordes de fuera llevan la sangría de la sección (`--zygma-gutter`), y
    la columna de los nombres mide lo que pida la sección más esa sangría y
    el hueco de en medio.
--}}
@aware(['layout' => 'rows'])

@props([
    'label' => null,
    'mono' => false,
    'muted' => false,
    'wide' => false,
])

@php
    $valor = [
        'min-w-0 leading-5 [overflow-wrap:anywhere]',
        'font-mono text-xs' => $mono,
        'text-[0.8125rem]' => ! $mono,
        'italic text-content-subtle' => $muted,
        'text-content' => ! $muted,
    ];
@endphp

@if ($layout === 'cells')
    <div {{ $attributes->class(['bg-panel px-(--zygma-gutter,0.75rem) py-2', 'col-span-2' => $wide]) }}>
        <dt class="text-xs leading-5 text-content-subtle">{{ $label }}</dt>
        <dd @class(array_merge($valor, ['flex flex-wrap items-center gap-x-2 gap-y-1']))>{{ $slot }}</dd>
    </div>
@else
    <div {{ $attributes->class('grid grid-cols-[calc(var(--zygma-inspector-label,5rem)_+_var(--zygma-gutter,0.75rem)_+_0.75rem)_minmax(0,1fr)] border-b border-line') }}>
        <dt class="border-r border-line py-2 pr-3 pl-(--zygma-gutter,0.75rem) text-xs leading-5 text-content-subtle">{{ $label }}</dt>
        <dd @class(array_merge($valor, ['flex flex-wrap items-center gap-x-2 gap-y-1 py-2 pr-(--zygma-gutter,0.75rem) pl-3']))>{{ $slot }}</dd>
    </div>
@endif
