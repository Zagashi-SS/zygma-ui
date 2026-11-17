{{--
    Un enlace suelto de la barra —sin panel— o uno de dentro de un panel. La
    píldora lo sigue igual que a un disparador.

    Sin `wire:navigate`: si lo quieres, escríbelo tú en la etiqueta. El paquete
    solo emite Livewire cuando alguien se lo pide.
--}}
@props(['href' => '#'])

<li class="relative">
    <a
        href="{{ \Zygma\Ui\Support\Url::safe($href) ?? '#' }}"
        {{-- Señalar un enlace sin panel cierra el que hubiera abierto, con el
             mismo retardo que salir de la barra: cruzarlo de paso no debería
             cerrar nada. --}}
        @pointerenter="salir()"
        {{ $attributes->class([
            'zygma-nav-trigger relative inline-flex h-9 w-max items-center rounded-full px-3 text-sm font-medium',
            'text-content-muted transition-colors hover:text-content',
            'focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600',
        ]) }}
    >
        {{ $slot }}
    </a>
</li>
