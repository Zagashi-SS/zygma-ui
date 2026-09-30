{{--
    El panel de un disparador. Se ata a él por el `for`.

    Absoluto y siempre montado: así medir su alto no mueve lo que ya está
    pintado, que es lo que permite llevar la caja a su tamaño ANTES de
    enseñarlo en vez de dar un salto.
--}}
@props(['for'])

<div
    x-init="registrarPanel('{{ $for }}', $el)"
    :data-cerrado="abierto === '{{ $for }}' ? null : ''"
    :data-sentido="sentido"
    :aria-hidden="abierto === '{{ $for }}' ? 'false' : 'true'"
    :inert="abierto === '{{ $for }}' ? null : ''"
    {{ $attributes->class(['zygma-nav-panel p-4']) }}
>
    {{ $slot }}
</div>
