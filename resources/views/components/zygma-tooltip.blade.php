{{--
    El «?» junto a un rótulo (DUI-85): lo que el campo quiere decir y no cabe
    en él, como «Visible en el detalle del producto». Es la burbuja de
    `<x-zygma-tooltips>`, que tiene que estar en el layout.

    Se abre al pasar el puntero o con el foco del teclado, y un clic o un
    toque la deja abierta hasta otro clic o Escape: en un celular no hay
    puntero que pase. Su nombre es el texto, porque su único trabajo es
    decirlo: el lector lo lee sin abrir nada. Con `label`, el nombre es ese y
    el texto queda de descripción.

    Para un botón de solo icono no hace falta esta pieza: `data-tooltip` en
    el botón le pone la burbuja y, si no tiene nombre, se lo da.
--}}
@props([
    'text',
    'label' => null,
    // `left` la pone al costado; sin él, arriba, o abajo si no cabe.
    'position' => null,
])

<button
    type="button"
    data-tooltip="{{ $text }}"
    data-tooltip-toggle
    aria-expanded="false"
    aria-label="{{ $label ?? $text }}"
    @if ($position) data-tooltip-position="{{ $position }}" @endif
    {{ $attributes->class('inline-flex size-4 shrink-0 cursor-help items-center justify-center rounded-full text-content-subtle transition-colors hover:text-content focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 aria-expanded:text-content dark:focus-visible:outline-primary-500') }}
>
    <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><path d="M12 17h.01"/></svg>
</button>
