{{-- El script que comparten x-zygma-file y x-zygma-photo: subir a una propiedad
     de Livewire. Va en su propio parcial por lo mismo que las hojas
     compartidas: Livewire cuenta cada `@assets` por la vista donde está
     escrito, y repetido en cada pieza lo subiría dos veces al head (DUI-65). --}}
@assets
<script>{!! app('zygma-ui.upload') !!}</script>
@endassets
