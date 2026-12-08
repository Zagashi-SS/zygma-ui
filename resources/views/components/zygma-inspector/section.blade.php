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

    La sangría sale de `--zygma-gutter`, 0.75rem si nadie la pone: dentro de un
    x-zygma-slide con `flush` vale la de su cabecera, y el distintivo queda
    debajo del azulejo. El hueco hasta el título es el de esa cabecera,
    0.75rem, así que los títulos también caen en la misma columna.
--}}
@props([
    'title' => null,
    'tone' => 'info',
    'layout' => 'rows',
    // El ancho de los nombres en `rows`, sin contar la sangría: 5rem alcanza
    // para «Cuándo» o «IP». Un catálogo con «Código CLABE» o «En los
    // selectores» pide 6.5rem. Una medida CSS; lo que no lo sea se ignora,
    // porque va a un `style`.
    'labelWidth' => null,
])

@php
    $nombres = is_string($labelWidth) && preg_match('/^\d+(\.\d+)?(rem|em|px|ch)$/', $labelWidth) === 1 ? $labelWidth : null;
@endphp

<section {{ $nombres ? $attributes->merge(['style' => "--zygma-inspector-label: {$nombres}"]) : $attributes }}>
    <header class="flex items-center gap-3 border-b border-line bg-panel-alt px-(--zygma-gutter,0.75rem) py-2">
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
