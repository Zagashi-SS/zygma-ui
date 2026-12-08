{{--
    Barra de navegación horizontal con paneles.

    El disparador y su panel van en slots distintos porque viven en sitios
    distintos del DOM: los disparadores en la barra, los paneles dentro de una
    caja común que es la que cambia de tamaño al pasar de uno a otro. Sin esa
    caja compartida cada panel sería su propio globo y el cambio de tamaño
    —que es lo que hace que se vea caro— no existiría.

    Se atan por el `for`:

        <x-zygma-nav>
            <x-slot:bar>
                <x-zygma-nav.trigger for="productos">Productos</x-zygma-nav.trigger>
                <x-zygma-nav.link href="/precios">Precios</x-zygma-nav.link>
            </x-slot:bar>

            <x-zygma-nav.panel for="productos">…</x-zygma-nav.panel>
        </x-zygma-nav>
--}}
{{--
    ponytail: por debajo de 48rem la caja deja de flotar y ocupa el ancho, y
    eso es todo lo que hay para móvil. Un menú de este tamaño pide otra cosa:
    laravel.com no reutiliza sus paneles, monta un cajón a pantalla completa
    con navegación en dos niveles y un «volver al menú principal». Es una
    segunda implementación, no un media query, y no es prioridad ahora.
    Cuando lo sea, mirar cómo lo hace laravel.com antes de escribir nada.
--}}
@props([
    // Dónde se ancla la caja: al principio de la barra o centrada bajo ella.
    'align' => 'start',
    // Retardos del puntero, en milisegundos. Abrir tarda poco para que no se
    // sienta lento; cerrar tarda más para poder bajar en diagonal del
    // disparador al panel sin perderlo por el camino.
    'openDelay' => 120,
    'closeDelay' => 220,
])

<nav
    x-data="zygmaNav({ abrirTras: {{ (int) $openDelay }}, cerrarTras: {{ (int) $closeDelay }} })"
    @keydown.escape.window="cerrar()"
    @click.outside="cerrar()"
    @pointerleave="salir()"
    {{ $attributes->class(['zygma-nav']) }}
>
    {{-- DENTRO del <nav> y no antes. Fuera serían dos elementos raíz, y un
         componente Livewire cuya vista sea solo esta barra reventaría con
         MultipleRootElementsDetectedException. Una barra de navegación es
         justo lo que alguien monta como nodo único de un componente. --}}
    @assets
        <style>{!! app('zygma-ui.nav-styles') !!}</style>
    @endassets
    @assets
        <script>{!! app('zygma-ui.nav') !!}</script>
    @endassets

    <ul x-ref="barra" class="relative flex list-none items-center gap-1">

        {{ $bar }}
    </ul>

    <div
        x-ref="caja"
        class="zygma-nav-box @if ($align === 'center') left-1/2 -translate-x-1/2 @else left-0 @endif"
        {{-- Sin `hidden`: la caja se queda siempre en el DOM, colapsada a 0×0
             y transparente. Con `display: none` sus paneles no tienen caja de
             layout y `offsetWidth` devuelve cero, así que medir el que va a
             entrar —que es lo que permite llevar la caja a su tamaño antes de
             enseñarlo— daría cero y nunca se abriría. --}}
        :data-cerrada="abierto ? null : ''"
        :data-sin-medir="cajaMedida ? null : ''"
        :style="`width: ${caja.ancho}px; height: ${caja.alto}px; opacity: ${abierto ? 1 : 0}`"
        @pointerenter="sostener()"
        @pointerleave="salir()"
    >
        {{ $slot }}
    </div>
</nav>
