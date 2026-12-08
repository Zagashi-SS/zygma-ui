{{-- La capa de material bajo el contenido y el velo encima. El canvas del
     shader (metal, cromo) va dentro de la capa y tapa el fallback CSS; sin
     GPU, el fallback es lo que se ve. Lo pinta el servidor con `wire:ignore`
     para que el morph de Livewire no lo quite ni le borre el tamaño. Lleva `x-data` porque Alpine solo
     inicializa árboles con raíz. Texturas y shader van una vez por página,
     desde el contenedor: en una vista compilada `__DIR__` es la caché. --}}
@once
    <style>{!! app('zygma-ui.styles') !!}</style>
@endonce
@assets
    <script>{!! app('zygma-ui.materials') !!}</script>
@endassets
<div
    class="zygma-face"
    @if ($shader) x-data x-zygma-material data-material="{{ $shader }}" data-color="{{ $color }}" data-seed="{{ $seed }}" @endif
>@if ($shader)<canvas wire:ignore aria-hidden="true"></canvas>@endif</div>
<div class="zygma-veil"></div>
