{{--
    Una sección del inspector: una franja a todo el ancho —el distintivo
    redondo y el título— y sus datos debajo, a sangre. Es la cabecera de
    sección de la vista rápida de un contacto en la app de origen.

    `layout` decide cómo van sus datos (x-zygma-inspector.item):

      · `rows` · el nombre a la izquierda, una línea, y el valor entero a la
        derecha. Para lo que se compara: una IP, una ruta, un user agent.
      · `cells` · de dos en dos, con el nombre encima. Para los datos cortos de
        una persona; uno largo, con `wide`, ocupa la fila.

    Sin slot `icon`, el distintivo pinta el icono de su tono.
--}}
@props([
    'title' => null,
    'tone' => 'info',
    'layout' => 'rows',
])

<section {{ $attributes }}>
    <header class="flex items-center gap-2.5 border-b border-line bg-panel-alt px-3 py-2">
        <x-zygma-tile :tone="$tone" size="sm" round class="[&_svg]:size-3.5">{{ $icon ?? '' }}</x-zygma-tile>
        <h3 class="text-[0.8125rem] font-semibold text-content">{{ $title }}</h3>
    </header>

    {{-- Un `<dl>` y no una tabla: son pares nombre–valor, y la hoja de
         zygmatables pone `white-space: nowrap` a las dos primeras columnas de
         toda tabla que no es suya, así que un valor largo no se partiría. Las
         líneas entre celdas son el hueco de la rejilla sobre el color de la
         línea. --}}
    <dl @class(['grid grid-cols-2 gap-px border-b border-line bg-line' => $layout === 'cells'])>
        {{ $slot }}
    </dl>
</section>
