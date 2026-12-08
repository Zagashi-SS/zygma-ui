{{-- La hoja toast-styles, que comparten el toast y su disparador. Va en su
     propio parcial para que su `@assets` sea uno solo: Livewire cuenta cada
     `@assets` por la vista donde está escrito (DUI-65). --}}
@assets
<style>{!! app('zygma-ui.toast-styles') !!}</style>
@endassets
