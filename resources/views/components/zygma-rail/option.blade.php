{{--
    Una opción de una sección del riel: un botón con su rótulo en el slot y,
    a la derecha, `count`. `active` la marca como puesta y la anuncia con
    `aria-current`; `empty` la apaga cuando no hay nada con ese valor.

    Los atributos van al botón (`wire:click`, `data-tooltip`), salvo
    `wire:key`, que va al `<li>`: es el que Livewire compara en un bucle.
--}}
@props([
    'active' => false,
    'empty' => false,
    'count' => null,
])

<li @if ($attributes->has('wire:key')) wire:key="{{ $attributes->get('wire:key') }}" @endif>
    <button type="button" aria-current="{{ $active ? 'true' : 'false' }}"
        {{ $attributes->except('wire:key')->class([
            'zygma-rail-opcion',
            'zygma-rail-opcion-puesta' => $active,
            'zygma-rail-opcion-vacia' => $empty && ! $active,
        ]) }}>
        <span class="flex min-w-0 items-center gap-2">{{ $slot }}</span>
        @if ($count !== null)
            <span class="zygma-rail-cuenta">{{ $count }}</span>
        @endif
    </button>
</li>
