{{--
    El disparador de los recientes del toast (DUI-60): un botón para la barra
    de la aplicación, junto a la campana. Dice cuántos recibos hay y abre la
    lista en el sitio de la pila, con el evento `zygma-toast-recientes`, que
    escucha `<x-zygma-toast>`.

    Va en la barra y no al borde de la página: lo fijo sobre el contenido
    tapa lo que haya en ese borde. Sin `<x-zygma-toast>` en la página no hace
    nada. Una utilidad que la aplicación le ponga gana sobre la hoja.
--}}
@include('zygma-ui::parts.hojas.toast')
<button
    type="button"
    {{ $attributes->class('zygma-toast-trigger') }}
    data-zygma-toast-trigger
    x-data
    x-on:click="$dispatch('zygma-toast-recientes')"
    x-bind:aria-expanded="String(!! $store.zygmaToast?.abierta)"
    x-bind:aria-label="@js(__('zygma-ui::toast.recent_open')).replace(':count', () => $store.zygmaToast?.cuenta ?? 0)"
    aria-label="{{ __('zygma-ui::toast.recent_open', ['count' => 0]) }}"
>
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M12 7v5l4 2"/></svg>
    <span class="zygma-toast-insignia" aria-hidden="true" hidden x-bind:hidden="! $store.zygmaToast?.cuenta" x-text="$store.zygmaToast?.cuenta > 99 ? '+99' : $store.zygmaToast?.cuenta"></span>
</button>
