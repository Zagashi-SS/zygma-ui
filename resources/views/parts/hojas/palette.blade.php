{{-- La hoja palette-styles, que comparten varias piezas. Va en su propio parcial
     para que su `@assets` sea uno solo: Livewire cuenta cada `@assets` por la
     vista donde está escrito, y repetido en cada pieza la subiría varias veces
     al head (DUI-65). --}}
@assets
<style>{!! app('zygma-ui.palette-styles') !!}</style>
@endassets
