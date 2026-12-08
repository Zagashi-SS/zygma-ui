{{--
    El diálogo programático: el gemelo de `<x-zygma-toast>`, para lo que pide
    una respuesta. Va UNA vez en el layout, al final del body; escucha
    `zygma-dialog` en la ventana y abre lo que `flash()` haya dejado en la
    sesión.

    Lo lanza Livewire con el trait `Zygma\Ui\Concerns\Dialogs`, con la
    API del diálogo de TallStackUI:
    `$this->dialog()->question('…', '…')->confirm('Eliminar', 'delete', $id)->cancel('Cancelar')->send()`.

    Es la caja de `<x-zygma-dialog>` sobre un `<dialog>` nativo. El título y la
    descripción van en `x-text`: lo que escribió la gente se pinta como texto,
    sin `e()`. El foco cae en aceptar, así que Enter acepta, salvo en `error`
    y `warning`: ahí aceptar es el botón rojo y el foco va a cancelar. Escape
    o un clic en el telón lo descartan, salvo con `persistent()`.
    Contrato y trampas en la skill `zygma-ui-components`.
--}}
@php
    // Lo que lee el motor al arrancar. Va en un `<script>` hijo y no en el
    // `x-data`: lo que dejó `flash()` cambia de una petición a otra.
    $config = [
        'flash' => app()->bound('session') ? session(\Zygma\Ui\Support\Dialog::EVENTO) : null,
        'ok' => __('zygma-ui::dialog.ok'),
        'confirm' => __('zygma-ui::dialog.confirm'),
        'cancel' => __('zygma-ui::dialog.cancel'),
        'close' => __('zygma-ui::dialog.close'),
    ];

    $trazo = 'viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"';
@endphp

@include('zygma-ui::parts.hojas.dialog')
@assets
    <script>{!! app('zygma-ui.dialogs') !!}</script>
@endassets

{{-- `wire:ignore` por si queda dentro de un componente Livewire: un morph le
     quitaría el `open` y lo cerraría sin pasar por el motor. El clic que cae
     en el propio `<dialog>` es el del telón, porque la caja lo cubre entero,
     y cuenta solo si también empezó ahí. --}}
<dialog
    {{ $attributes->class('zygma-dialogs zygma-dialog-chrome m-auto w-[calc(100%-2rem)] max-w-md overflow-hidden rounded-2xl border border-line p-0 text-content
                           shadow-[0_24px_64px_-16px_rgba(0,0,0,0.45)] backdrop-blur-md dark:shadow-[0_28px_72px_-18px_rgba(0,0,0,0.8)]') }}
    aria-labelledby="zygma-dialogs-titulo"
    aria-describedby="zygma-dialogs-texto"
    wire:ignore
    x-data="zygmaDialogs"
    x-on:zygma-dialog.window="abrir($event.detail)"
    x-on:cancel.prevent="descartar()"
    x-on:close="alCerrar()"
    x-on:pointerdown="enTelon = $event.target === $el"
    x-on:click="enTelon && $event.target === $el && descartar()"
>
    {{ \Zygma\Ui\Support\ConfigEnScript::script($config) }}

    <div class="relative">
        <button
            type="button"
            class="absolute end-3 top-3 inline-flex size-7 items-center justify-center rounded-md text-content-subtle hover:bg-panel-alt hover:text-content"
            x-ref="cerrar"
            x-on:click="cerrarConLaEquis()"
            x-bind:aria-label="cfg.close"
        >
            <svg class="size-4" {!! $trazo !!}><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
        </button>

        <div class="flex items-center gap-3 px-5 pe-12 pt-5" x-bind:class="{ 'pb-5': ! d?.description }">
            <x-zygma-tile tone="success" light="top-left" x-show="d?.type === 'success'" />
            <x-zygma-tile tone="danger" light="top-left" x-show="d?.type === 'error'" />
            <x-zygma-tile tone="info" light="top-left" x-show="d?.type === 'info'" />
            <x-zygma-tile tone="warning" light="top-left" x-show="d?.type === 'warning'" />
            <x-zygma-tile light="top-left" class="text-(--ui-primary-500)" x-show="d?.type === 'question'">
                <svg {!! $trazo !!}><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><path d="M12 17h.01"/></svg>
            </x-zygma-tile>

            <h2 id="zygma-dialogs-titulo" class="min-w-0 flex-1 text-sm font-semibold leading-snug text-content" x-text="d?.title"></h2>
        </div>

        <div class="px-5 pb-5 pt-4" x-show="d?.description">
            <p id="zygma-dialogs-texto" class="break-words text-sm leading-6 text-content-muted" x-text="d?.description"></p>
        </div>

        <div class="flex items-center justify-end gap-2 border-t border-line bg-panel-alt/40 px-5 py-3.5">
            {{-- `hidden` y no `x-show`: x-show lo enseña en el siguiente cuadro,
                 y el foco, que puede ir aquí, llegaría antes que el botón. --}}
            <x-zygma-btn variant="secondary" type="button" x-ref="cancelar" x-bind:hidden="! d?.cancel" x-on:click="rechazar()" x-text="d?.cancel?.text ?? cfg.cancel" />
            <x-zygma-btn
                variant="primary"
                type="button"
                x-ref="confirmar"
                x-bind:class="{ 'zygma-btn-primary': ! peligro(), 'zygma-btn-danger': peligro() }"
                x-on:click="aceptar()"
                x-text="textoConfirmar()"
            />
        </div>
    </div>
</dialog>
