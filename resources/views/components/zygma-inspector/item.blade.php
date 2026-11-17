{{--
    Un dato de una sección del inspector: su nombre y su valor entero, que se
    parte por donde haga falta. Se pinta según el `layout` de su sección.

    `mono` para lo que se compara —una IP, un hash—; `muted` para lo que
    falta, como una ubicación que sólo existe en producción; `wide` para que
    una celda ocupe su fila.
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
    <div {{ $attributes->class(['bg-panel px-3 py-2', 'col-span-2' => $wide]) }}>
        <dt class="text-xs leading-5 text-content-subtle">{{ $label }}</dt>
        <dd @class(array_merge($valor, ['flex flex-wrap items-center gap-x-2 gap-y-1']))>{{ $slot }}</dd>
    </div>
@else
    <div {{ $attributes->class('grid grid-cols-[6.5rem_minmax(0,1fr)] border-b border-line') }}>
        <dt class="border-r border-line px-3 py-2 text-xs leading-5 text-content-subtle">{{ $label }}</dt>
        <dd @class(array_merge($valor, ['flex flex-wrap items-center gap-x-2 gap-y-1 px-3 py-2']))>{{ $slot }}</dd>
    </div>
@endif
