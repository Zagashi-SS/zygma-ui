{{-- La capa de material bajo el contenido y el velo encima. El canvas del
     shader (metal, cromo) se monta dentro de la capa y tapa el fallback CSS;
     sin GPU, el fallback es lo que se ve. Lleva `x-data` porque Alpine solo
     inicializa árboles con raíz. Texturas y shader van una vez por página,
     desde el contenedor: en una vista compilada `__DIR__` es la caché. --}}
@once
    <style>{!! app('zygma-ui.styles') !!}</style>
    <script>{!! app('zygma-ui.materials') !!}</script>
@endonce
<div
    class="zygma-face"
    @if ($shader) x-data x-zygma-material data-material="{{ $shader }}" data-color="{{ $color }}" data-seed="{{ $seed }}" @endif
></div>
<div class="zygma-veil"></div>
