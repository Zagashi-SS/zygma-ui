@props([
    'open' => false,
    'title' => '',
    'tone' => 'danger',
    'dismiss' => null,
    'name' => 'dialogo',
    // Dónde se alinea el diálogo entero: `end` deja el azulejo y el título
    // a la izquierda con las acciones a la derecha; `center` lo apila todo
    // por el eje.
    'align' => 'end',
    // Sin telón y sin ocupar la pantalla: la caja sola, en el flujo. Para
    // enseñar un diálogo en una vitrina sin abrirlo, y para una confirmación
    // que vive dentro de una página en vez de encima de ella.
    'inline' => false,
    // El movimiento de su distintivo: beam, comet o lava. Ver el componente zygma-tile.
    'effect' => null,
    // Una luz del tono al abrirse: nace en el centro del borde de arriba, se
    // abre hacia los dos lados y se apaga sola. Para el diálogo que pide
    // atención antes de una acción que no se deshace, como el de x-zygma-delete.
    'sweep' => false,
])

@php
    $centrado = $align === 'center';
@endphp

@if ($open)
    {{-- Con `inline` no hay telón, ni pantalla completa, ni foco robado, ni
         `aria-modal`: un diálogo modal atrapa la atención y uno en el flujo no
         debe fingir que lo hace. Sigue siendo `role="dialog"` porque sigue
         siendo una caja con su título y sus acciones. --}}
    <div
        @if (! $inline)
            x-data="{ visible: false }"
            x-init="$nextTick(() => { visible = true; $nextTick(() => ($el.querySelector('[autofocus]') ?? $refs.caja).focus()) })"
            {{-- Escape de un `<dialog>` modal abierto encima es suyo, no de esta caja. --}}
            @if ($dismiss) x-on:keydown.escape.window="document.querySelector('dialog:modal') || $wire.{{ $dismiss }}()" @endif
            aria-modal="true"
        @endif
        @class([
            'fixed inset-0 z-50 flex items-center justify-center p-4' => ! $inline,
            'relative' => $inline,
        ])
        role="dialog" aria-labelledby="{{ $name }}-titulo"
    >
        {{-- Dentro del `@if` y dentro del raíz. Lo primero porque un diálogo
             cerrado no pinta nada y tampoco su hoja: una pantalla puede llevar
             tres montados y cerrados. Lo segundo porque fuera del raíz serían
             dos elementos raíz, y un componente Livewire cuya vista sea solo
             este diálogo reventaría. --}}
        @include('zygma-ui::parts.hojas.dialog')

        {{-- Centrado lleva el amanecer del panel teñido de su tono, y los
             colores de esa luz salen de la hoja del panel: se derivan igual, y
             dos copias de la misma derivación acabarían distintas. --}}
        @if ($centrado)
            @include('zygma-ui::parts.hojas.panel')
        @endif

        @unless ($inline)
            <div
                x-show="visible"
                x-transition:enter="transition-opacity duration-200 ease-out"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                class="zygma-dialog-backdrop absolute inset-0"
                @if ($dismiss) wire:click="{{ $dismiss }}" @endif
                aria-hidden="true"
            ></div>
        @endunless

        <div
            @unless ($inline)
                x-ref="caja"
                tabindex="-1"
                x-show="visible"
                x-transition:enter="transition duration-200 ease-out"
                x-transition:enter-start="translate-y-2 scale-[0.98] opacity-0"
                x-transition:enter-end="translate-y-0 scale-100 opacity-100"
            @endunless
            @if ($centrado) style="--zygma-panel-tinta: var(--ui-{{ $tone }})" @endif
            class="zygma-dialog-chrome {{ $centrado ? 'zygma-panel-glow zygma-dialog-dawn' : '' }} relative w-full max-w-md overflow-hidden rounded-2xl border border-line
                   shadow-[0_24px_64px_-16px_rgba(0,0,0,0.45)] backdrop-blur-md focus:outline-none
                   dark:shadow-[0_28px_72px_-18px_rgba(0,0,0,0.8)]"
        >
            {{-- La luz al abrirse: el filete y su halo. Corre una vez cuando la
                 caja aparece; el borde de la caja corta lo que sobra. --}}
            @if ($sweep)
                <span class="zygma-dialog-sweep-halo" aria-hidden="true"><span style="--zygma-dialog-tono: var(--ui-{{ $tone }})"></span></span>
                <span class="zygma-dialog-sweep" style="--zygma-dialog-tono: var(--ui-{{ $tone }})" aria-hidden="true"></span>
            @endif

            {{-- `align` describe el diálogo entero, no solo su pie: centrado, el
                 azulejo sube a la mitad y crece, el título cae debajo y el pie
                 acompaña. Es una sola decisión —«este diálogo se lee de arriba
                 abajo»— y no dos ajustes que se pueden contradecir.

                 Centrado el azulejo lleva halo y su luz al medio: sin nada que
                 lo flanquee, un distintivo plano se queda corto sosteniendo la
                 mitad superior de la caja. --}}
            <div @class([
                'px-5 pt-5',
                'flex items-center gap-3' => ! $centrado,
                'flex flex-col items-center gap-3 text-center' => $centrado,
            ])>
                {{-- El distintivo lo decide `tone`, que es un prop del propio
                     componente, así que el azulejo incrusta su icono. El slot
                     existe para quien quiera otro, como el que olvida una
                     clave. Sin tono propio: el diálogo siempre tiene uno. --}}
                <x-zygma-tile
                    :tone="$tone"
                    :size="$centrado ? 'lg' : 'md'"
                    :halo="$centrado"
                    :light="$centrado ? 'center' : 'top-left'"
                    :effect="$effect"
                >
                    @isset($icon){{ $icon }}@endisset
                </x-zygma-tile>

                <div @class(['min-w-0', 'flex-1' => ! $centrado])>
                    {{-- Centrado el título es el ancla de la caja y sube un
                         escalón; alineado a la izquierda acompaña al azulejo y
                         se queda en el suyo. `leading-none` solo aguanta una
                         línea, y centrado un título de dos es lo normal.

                         El bloque se centra contra el azulejo —`items-center`
                         arriba— en vez de empujarse con un padding: el texto
                         mide menos que el azulejo con una línea y más con dos,
                         así que cualquier número fijo se pasa en un caso y se
                         queda corto en el otro. Medido: 5px por encima del
                         centro con una línea, 5 por debajo con dos. --}}
                    <h2 id="{{ $name }}-titulo" @class([
                        'font-semibold text-content',
                        'text-sm leading-none' => ! $centrado,
                        'text-base leading-snug' => $centrado,
                    ])>
                        {{ $title }}
                    </h2>
                </div>
            </div>

            <div class="px-5 pb-5 pt-4">
                {{ $slot }}
            </div>

            <div @class([
                'flex items-center gap-2 border-t border-line bg-panel-alt/40 px-5 py-3.5',
                'justify-end' => $align !== 'center',
                'justify-center' => $align === 'center',
            ])>
                {{ $footer }}
            </div>
        </div>
    </div>
@endif
