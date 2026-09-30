@props([
    'open' => false,
    'title' => '',
    'tone' => 'info',
    'dismiss' => null,
    'name' => 'panel',
    // De qué costado entra. `right` es el que se espera para una ayuda o un
    // detalle: la lectura va hacia allá y el panel no tapa lo que se estaba
    // mirando.
    'side' => 'right',
    // Qué tan ancho: sm, md, lg o xl —24, 28, 36 y 48 rem—, o cualquier
    // medida CSS («32rem», «40vw»). Nunca más que la pantalla.
    'width' => 'md',
    // Qué tan alto: `full` ocupa el costado entero; `auto` o una medida
    // («28rem», «60vh») lo dejan flotando arriba, separado de los bordes,
    // para una ficha rápida: un perfil, una tarjeta.
    'height' => 'full',
])

@php
    $desdeLaIzquierda = $side === 'left';

    // Una medida pasa si es un número con una unidad conocida. Va a un
    // atributo `style`, y sin esta criba cualquier cadena acabaría ahí dentro;
    // lo que no pasa cae al valor por defecto en vez de romper la caja.
    $medida = fn (mixed $v): bool => is_string($v)
        && preg_match('/^\d+(\.\d+)?(rem|em|px|vw|vh|dvh|svh|%)$/', $v) === 1;

    $ancho = match (true) {
        $width === 'sm' => '24rem',
        $width === 'lg' => '36rem',
        $width === 'xl' => '48rem',
        $medida($width) => $width,
        default => '28rem',
    };

    $alCostado = ! ($height === 'auto' || $medida($height));

    // Flotando, un margen de 1rem por los cuatro lados: el ancho y el alto se
    // topan contra la pantalla menos ese margen, y el cuerpo se desplaza por
    // dentro cuando no cabe.
    $caja = $alCostado
        ? "width: min({$ancho}, 100vw)"
        : "width: min({$ancho}, 100vw - 2rem); height: {$height}; max-height: calc(100dvh - 2rem)";
@endphp

@if ($open)
    {{-- El mismo diálogo, anclado a un costado y a todo el alto.

         Comparte la hoja de `<x-zygma-dialog>` a propósito: el cristal, el
         reflejo de esquina y el telón son los mismos, y duplicarlos daría dos
         superficies que se separan a la primera vez que alguien calibre una.

         **Se teletransporta al `body`, y esa es la diferencia con el diálogo.**
         Un panel de ayuda vive pegado al campo que explica, y ahí arriba puede
         haber cualquier cosa: `position: fixed` deja de anclarse a la ventana
         en cuanto un ancestro tiene `transform`, `filter`, `perspective` o
         `contain`. Medido en un asistente por pasos cuyo carril usa
         `translateX`: el panel salía a `y: -353`, fuera de la pantalla, con
         `display: flex` y `opacity: 1`. El síntoma es mudo — el DOM dice que
         está visible.

         El diálogo no lo necesita porque sus consumidores lo montan en la raíz
         de su vista; este no puede pedir eso sin dejar de ser un componente que
         se suelta al lado de un campo. --}}
    <template x-teleport="body"><div
        x-data="{ visible: false }"
        x-init="$nextTick(() => { visible = true; $nextTick(() => ($el.querySelector('[autofocus]') ?? $refs.caja).focus()) })"
        @if ($dismiss) x-on:keydown.escape.window="$wire.{{ $dismiss }}()" @endif
        aria-modal="true"
        role="dialog"
        aria-labelledby="{{ $name }}-titulo"
        @class([
            'fixed inset-0 z-50 flex',
            'justify-start' => $desdeLaIzquierda,
            'justify-end' => ! $desdeLaIzquierda,
            'items-start p-4' => ! $alCostado,
        ])
    >
        @once
            <style>{!! app('zygma-ui.dialog-styles') !!}</style>
        @endonce

        <div
            x-show="visible"
            x-transition:enter="transition-opacity duration-200 ease-out"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            class="zygma-dialog-backdrop absolute inset-0"
            @if ($dismiss) wire:click="{{ $dismiss }}" @endif
            aria-hidden="true"
        ></div>

        {{-- Sin radio en el canto pegado a la pantalla: una esquina redonda
             contra el borde del navegador deja ver el telón por el hueco y el
             panel parece despegado de nada. Flotando no toca ningún borde, así
             que lleva las cuatro esquinas y el marco entero. --}}
        <div
            x-ref="caja"
            tabindex="-1"
            x-show="visible"
            x-transition:enter="transition duration-300 ease-out"
            x-transition:enter-start="{{ $desdeLaIzquierda ? '-translate-x-8' : 'translate-x-8' }} opacity-0"
            x-transition:enter-end="translate-x-0 opacity-100"
            style="{{ $caja }}"
            @class([
                'zygma-dialog-chrome relative flex flex-col overflow-hidden border-line',
                'shadow-[0_24px_64px_-16px_rgba(0,0,0,0.45)] backdrop-blur-md focus:outline-none',
                'dark:shadow-[0_28px_72px_-18px_rgba(0,0,0,0.8)]',
                'h-full' => $alCostado,
                'rounded-r-2xl border-r' => $alCostado && $desdeLaIzquierda,
                'rounded-l-2xl border-l' => $alCostado && ! $desdeLaIzquierda,
                'rounded-2xl border' => ! $alCostado,
            ])
        >
            {{-- `items-center`: el título se centra contra el azulejo tenga
                 una línea o dos. Con `items-start` y un padding fijo en el
                 bloque de texto, el centro se iba 5px arriba con una línea y
                 5 abajo con dos. --}}
            <div class="flex shrink-0 items-center gap-3 px-5 pt-3.5">
                <x-zygma-tile :tone="$tone" size="md">
                    @isset($icon){{ $icon }}@endisset
                </x-zygma-tile>

                <div class="min-w-0 flex-1">
                    <h2 id="{{ $name }}-titulo" class="text-sm font-semibold leading-none text-content">
                        {{ $title }}
                    </h2>
                </div>

                @if ($dismiss)
                    <button
                        type="button"
                        wire:click="{{ $dismiss }}"
                        aria-label="Cerrar"
                        {{-- Centrado con el título, como el azulejo: la
                             cabecera se lee como una sola línea. --}}
                        class="-mr-1 shrink-0 cursor-pointer rounded-lg p-1.5 text-content-subtle transition-colors hover:bg-panel-alt hover:text-content"
                    >
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                             stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M18 6 6 18M6 6l12 12" />
                        </svg>
                    </button>
                @endif
            </div>

            {{-- El cuerpo se desplaza por dentro, no la página: un panel a todo
                 el alto cuyo contenido empuja el documento deja el título fuera
                 de la pantalla justo cuando hace falta para saber qué se lee. --}}
            <div class="min-h-0 flex-1 overflow-y-auto px-5 pb-5 pt-3.5">
                {{ $slot }}
            </div>

            @isset($footer)
                <div class="flex shrink-0 items-center justify-end gap-2 border-t border-line bg-panel-alt/40 px-5 py-2">
                    {{ $footer }}
                </div>
            @endisset
        </div>
    </div></template>
@endif
