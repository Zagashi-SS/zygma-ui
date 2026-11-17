{{--
    La historia de algo, de lo más reciente a lo primero: un riel vertical con
    un icono por entrada y, al lado, quién hizo qué y cuándo.

    Solo el contenedor: cada entrada es un `<x-zygma-timeline.item>`. El riel lo
    dibuja cada entrada hasta la siguiente, así que la última no lo alarga.
--}}
<ol role="list" {{ $attributes->class('zygma-timeline flex flex-col') }}>
    {{ $slot }}
</ol>
