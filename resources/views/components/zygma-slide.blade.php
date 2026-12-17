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
    // Cabecera baja: azulejo de 32px y 10px arriba y abajo. Para un panel de
    // consulta o de alta rápida, donde la cabecera solo nombra y lo que importa
    // es lo de abajo.
    'compact' => false,
    // El mismo panel, centrado y flotando como un diálogo: mismo contenido,
    // mismo cierre y mismas animaciones, para que quien lo usa pueda ofrecer
    // las dos formas sin mantener dos plantillas. Entra creciendo desde el
    // centro en vez de deslizarse desde el costado.
    'modal' => false,
    // A sangre: el cuerpo sin relleno, para lo que tiene que llegar de borde
    // a borde, como las secciones de x-zygma-inspector en una vista rápida.
    // Arriba lleva un filete, que separa la cabecera de la primera franja, y
    // deja en `--zygma-gutter` la sangría de la cabecera, 1.25rem: lo que va
    // dentro la lee para alinear sus iconos y sus textos con el azulejo.
    'flush' => false,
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

    $alCostado = ! $modal && ! ($height === 'auto' || $medida($height));

    // Flotando, un margen de 1rem por los cuatro lados: el ancho y el alto se
    // topan contra la pantalla menos ese margen, y el cuerpo se desplaza por
    // dentro cuando no cabe.
    $caja = match (true) {
        $modal => "width: min({$ancho}, 100vw - 2rem); max-height: calc(100dvh - 2rem)",
        $alCostado => "width: min({$ancho}, 100vw)",
        default => "width: min({$ancho}, 100vw - 2rem); height: {$height}; max-height: calc(100dvh - 2rem)",
    };

    // De dónde entra y a dónde sale la caja.
    $fuera = match (true) {
        $modal => 'translate-y-2 scale-[0.98] opacity-0',
        $desdeLaIzquierda => '-translate-x-8 opacity-0',
        default => 'translate-x-8 opacity-0',
    };
    $dentro = $modal ? 'translate-y-0 scale-100 opacity-100' : 'translate-x-0 opacity-100';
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
    {{-- **Cerrar también se anima.** El panel sale con `@if`, así que si el
         servidor lo quitara de golpe no habría transición de salida: cada
         cierre pasa por `cerrar()`, que esconde, espera lo que dura la salida
         —200 ms más un margen: avisar justo a los 200 cortaba el último
         tramo— y entonces avisa al componente. Quien cierra desde el servidor —al
         guardar— despacha `zygma-slide-cerrar` con el `name` del panel en vez
         de apagar `open` directamente. --}}
    {{-- **El foco espera a que la caja se vea.** La caja aparece con `x-show`,
         que la muestra en un requestAnimationFrame: buscar el `[autofocus]` en
         un nextTick lo encontraba oculto y el foco no llegaba (DUI-89). Dos
         frames después de encender `visible`, la caja ya se ve. --}}
    <template x-teleport="body"><div
        x-data="{
            visible: false,
            cerrando: false,
            cerrar() {
                if (this.cerrando) return;
                this.cerrando = true;
                this.visible = false;
                @if ($dismiss)
                    const espera = window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : 240;
                    setTimeout(() => $wire.{{ $dismiss }}(), espera);
                @endif
            },
        }"
        x-init="$nextTick(() => { visible = true; requestAnimationFrame(() => requestAnimationFrame(() => ($el.querySelector('[autofocus]') ?? $refs.caja).focus())) })"
        x-on:zygma-slide-cerrar.window="$event.detail?.name === @js($name) && cerrar()"
        {{-- Un `<dialog>` modal encima (el editor de x-zygma-photo,
             x-zygma-dialogs, la paleta) se queda su Escape: el keydown llega
             aquí antes de que él se cierre, y cerraría también esta. --}}
        @if ($dismiss) x-on:keydown.escape.window="document.querySelector('dialog:modal') || cerrar()" @endif
        aria-modal="true"
        role="dialog"
        aria-labelledby="{{ $name }}-titulo"
        @class([
            'fixed inset-0 z-50 flex',
            'items-center justify-center p-4' => $modal,
            'justify-start' => ! $modal && $desdeLaIzquierda,
            'justify-end' => ! $modal && ! $desdeLaIzquierda,
            'items-start p-4' => ! $modal && ! $alCostado,
        ])
    >
        @include('zygma-ui::parts.hojas.dialog')

        <div
            x-show="visible"
            x-transition:enter="transition-opacity duration-200 ease-out"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition-opacity duration-200 ease-in motion-reduce:transition-none"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="zygma-dialog-backdrop absolute inset-0"
            @if ($dismiss) x-on:click="cerrar()" @endif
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
            x-transition:enter-start="{{ $fuera }}"
            x-transition:enter-end="{{ $dentro }}"
            x-transition:leave="transition duration-200 ease-in motion-reduce:transition-none"
            x-transition:leave-start="{{ $dentro }}"
            x-transition:leave-end="{{ $fuera }}"
            style="{{ $caja }}"
            @class([
                'zygma-dialog-chrome relative flex overflow-hidden border-line',
                // Cambiar `width` con el panel abierto lo hace crecer o encoger
                // en vez de saltar; anclado a un costado, crece hacia el centro.
                'transition-[width] duration-300 ease-out motion-reduce:transition-none',
                'shadow-[0_24px_64px_-16px_rgba(0,0,0,0.45)] backdrop-blur-md focus:outline-none',
                'dark:shadow-[0_28px_72px_-18px_rgba(0,0,0,0.8)]',
                'h-full' => $alCostado,
                'rounded-r-2xl border-r' => $alCostado && $desdeLaIzquierda,
                'rounded-l-2xl border-l' => $alCostado && ! $desdeLaIzquierda,
                'rounded-2xl border' => ! $alCostado,
            ])
        >
            {{-- Con riel, el contenido es una tarjeta apartada del marco: el
                 riel queda fuera, en el fondo del panel, y no corta la cabecera
                 ni el pie con una línea de lado a lado. Desde `sm`: en el
                 celular el riel va en la cabecera y no hay de qué apartarla. --}}
            <div @class([
                'flex min-h-0 min-w-0 flex-1 flex-col',
                'overflow-hidden sm:my-2 sm:rounded-xl sm:border sm:border-line sm:bg-panel' => isset($rail),
                'sm:mr-2' => isset($rail) && ! $desdeLaIzquierda,
                'sm:ml-2' => isset($rail) && $desdeLaIzquierda,
            ])>
            {{-- `items-center`: el título se centra contra el azulejo tenga
                 una línea o dos. Con `items-start` y un padding fijo en el
                 bloque de texto, el centro se iba 5px arriba con una línea y
                 5 abajo con dos. --}}
            <div @class(['flex shrink-0 items-center gap-3 px-5', 'py-2.5' => $compact, 'pt-3.5' => ! $compact])>
                <x-zygma-tile :tone="$tone" :size="$compact ? 'sm' : 'md'">
                    @isset($icon){{ $icon }}@endisset
                </x-zygma-tile>

                <div class="min-w-0 flex-1">
                    <h2 id="{{ $name }}-titulo" class="text-sm font-semibold leading-none text-content">
                        {{ $title }}
                    </h2>
                </div>

                {{-- En el celular el panel ya ocupa la pantalla, y la columna
                     del riel le quitaba 52 de 390 px al formulario: ahí sus
                     acciones van en fila junto a la equis. --}}
                {{-- ponytail: el slot se pinta dos veces y CSS esconde una
                     copia; un `id` o un `x-ref` dentro del riel saldría
                     repetido. Si alguno lo necesita, mover un solo nodo con JS. --}}
                @isset($rail)
                    <div class="flex shrink-0 items-center gap-1 sm:hidden">
                        {{ $rail }}
                    </div>
                @endisset

                @if ($dismiss)
                    <button
                        type="button"
                        x-on:click="cerrar()"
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
            <div @class([
                'min-h-0 flex-1 overflow-y-auto',
                'px-5 pb-5 pt-3.5' => ! $flush,
                'border-t border-line [--zygma-gutter:1.25rem]' => $flush,
            ])>
                {{ $slot }}
            </div>

            @isset($footer)
                <div class="flex shrink-0 items-center justify-end gap-2 border-t border-line bg-panel-alt/40 px-5 py-2">
                    {{ $footer }}
                </div>
            @endisset
            </div>

            {{-- El riel: acciones sobre el propio panel —ampliarlo, abrir la
                 página— en una columna al costado, centradas en el alto. Van
                 aquí y no en el pie porque no son del formulario sino de cómo
                 se mira, y el pie queda para guardar. Crecen hacia arriba y
                 abajo desde el centro conforme se agregan.

                 Del lado que mira al centro de la pantalla: en un panel a la
                 derecha, su borde izquierdo, junto a lo que se estaba viendo. --}}
            @isset($rail)
                <aside @class([
                    'flex w-11 shrink-0 flex-col items-center justify-center gap-1 max-sm:hidden',
                    'order-first' => ! $desdeLaIzquierda,
                ])>
                    {{ $rail }}
                </aside>
            @endisset
        </div>
    </div></template>
@endif
