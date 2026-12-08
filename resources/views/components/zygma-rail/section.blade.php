{{--
    Una sección del riel: su encabezado, con el icono del slot `icon`, y sus
    opciones (x-zygma-rail.option) debajo. Las secciones después de la primera
    llevan un filete encima, así que van una tras otra sin envoltorio.

    Trae su hoja: el riel ya no depende de las facetas de zygmatables.
--}}
@props([
    'title' => null,
])

<section {{ $attributes->class('zygma-rail-seccion') }}>
    @assets
        <style>{!! app('zygma-ui.rail-styles') !!}</style>
    @endassets

    <div class="zygma-rail-titulo">
        @isset($icon){{ $icon }}@endisset
        <span class="zygma-rail-rotulo">{{ $title }}</span>
    </div>

    <ul class="zygma-rail-lista">
        {{ $slot }}
    </ul>
</section>
