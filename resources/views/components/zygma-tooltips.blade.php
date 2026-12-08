{{--
    El tooltip de `data-tooltip` (DUI-85). Va UNA vez en el layout, al final
    del body, como `<x-zygma-dialogs>`: es la burbuja que comparte toda la
    página y el script que la abre.

    `data-tooltip="…"` en cualquier elemento, y `data-tooltip-position="left"`
    para ponerla al costado. Lo emiten piezas del paquete —el motivo de un
    interruptor bloqueado, una opción del riel—, que hasta ahora dependían de
    que la aplicación lo pintara. Se abre con el puntero y con el foco del
    teclado, Escape la cierra y el puntero puede pasar sobre ella. Contrato y
    trampas en la skill `zygma-ui-components`.
--}}
{{-- Al head, como el resto (DUI-65): con `@assets` Livewire los sube una vez
     y no se van con ningún repintado. --}}
@assets
    <style>{!! app('zygma-ui.tooltip-styles') !!}</style>
@endassets
@assets
    <script>{!! app('zygma-ui.tooltips') !!}</script>
@endassets

{{-- `wire:ignore` por si queda dentro de un componente Livewire: un morph
     le quitaría el estado de `popover` a media lectura. --}}
<div id="zygma-tooltip" popover="manual" role="tooltip" class="zygma-tooltip" wire:ignore></div>
