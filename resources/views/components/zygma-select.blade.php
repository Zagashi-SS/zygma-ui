@props([
    'label' => null,
    'hint' => null,
    // El «?» junto al rótulo (x-zygma-tooltip), para lo que el campo quiere
    // decir y no tiene que estar siempre a la vista. Lo que se lee para
    // actuar va en `hint`.
    'tooltip' => null,
    'placeholder' => null,
    'options' => [],
    'multiple' => false,
    'searchable' => false,
    // El método del componente de Livewire que busca: recibe el término y
    // devuelve las opciones que casan, con la forma de `options`. Con él,
    // `options` solo trae lo elegido, para ponerle nombre antes de buscar.
    'searchUsing' => null,
    'searchPlaceholder' => null,
    'emptyText' => null,
    'id' => null,
    'required' => false,
    // Visible pero sin abrir: el campo está en su sitio aunque todavía no haya
    // de qué elegir —el producto antes que el banco—, y la pantalla no se
    // reacomoda al habilitarlo.
    'disabled' => false,
    // `sm` mide 32 px con radio de 8 y los iconos de trazo fino: el alto de
    // los controles de una tabla. `xs`, 28 px con radio de 6 y texto de 13:
    // el de la piel densa (DUI-15). Sin él, los 36 px de un formulario.
    'size' => 'md',
    // Cerrado, lo elegido lleva su grupo delante —«Personal › Comida»—,
    // porque fuera del panel el grupo hace falta. Sin él, para cuando el grupo
    // solo ordena y no distingue: los países, con Latinoamérica primero.
    'groupInLabel' => true,
])

@php
    $searchable = $searchable || $searchUsing;

    // Las opciones se aplanan aquí, en PHP, y no en el navegador: la lista
    // plana es la que recorre el teclado, y calcularla una vez evita que cada
    // pulsación de flecha rehaga el mismo trabajo.
    $flat = [];
    foreach ($options as $option) {
        if (isset($option['options'])) {
            foreach ($option['options'] as $child) {
                $flat[] = $child + ['group' => $option['label']];
            }

            continue;
        }

        $flat[] = $option + ['group' => null];
    }

    // Enlace, id y error salen de `Support\Campo`, el mismo para todos los campos (DUI-55).
    $pieza = \Zygma\Ui\Support\Campo::de($attributes, 'zygma-select', $id, $errors ?? null);
    $enlace = $pieza->enlace;
    $uid = $pieza->id;
    $errors ??= new \Illuminate\Support\ViewErrorBag;
    $conError = $pieza->error !== null;
    $describe = $pieza->describe($hint);

    $chico = in_array($size, ['sm', 'xs'], true);
    $caja = match ($size) {
        'xs' => 'h-7 rounded-md px-2 text-[13px]',
        'sm' => 'h-8 rounded-lg px-2.5 text-sm',
        default => 'h-9 rounded-md px-3 text-sm',
    };
    $icono = $chico ? 'size-3.5' : 'size-4';
    // El SVG del `icon` de una opción trae su propio tamaño del servidor; el
    // del disparador lo baja con el campo.
    $iconoDeOpcion = $chico ? '[&>svg]:size-3.5' : '[&>svg]:size-4';
    $trazo = $chico ? '1.5' : '2';
@endphp

{{--
    Desplegable: elegir uno o varios de un catálogo, con búsqueda y agrupación.

    Existe porque el select de TallStackUI pinta su interior con colores
    escritos en la plantilla del paquete —`dark:bg-dark-700` para los chips,
    `text-gray-400` para el marcador— que ninguna de sus vías de
    personalización alcanza. Se agotaron las tres antes de llegar aquí: el
    componente tal cual, `TallStackUi::customize()` por bloques, y sobrescribir
    sus clases por CSS. La última funcionaba a medias y se rompía con cada
    actualización del paquete.

    Se enlaza como cualquier campo, con `wire:model` o con `x-model` fuera de
    Livewire, gracias a `x-modelable`.

    `options` acepta una lista plana o agrupada:

        [['value' => 'mx', 'label' => 'México', 'color' => '#e85002']]
        [['label' => 'América', 'options' => [['value' => 'mx', 'label' => 'México']]]]

    El slot `action` es una acción fija al pie de la lista, la de crear lo que
    no está (DUI-71). Lleva un botón o un enlace, que toma la forma de una
    fila, y lee `search`, lo que se buscó: `wire:click="nuevoParentesco(search)"`.
--}}
@include('zygma-ui::parts.hojas.select')
@assets
    <script>{!! app('zygma-ui.select') !!}</script>
@endassets

{{-- La hoja del dibujo del vacío va aquí y no con el dibujo, que vive en el
     panel: lo que va dentro de un x-teleport no debe traer su propio estilo. --}}
@if ($searchable)
    @include('zygma-ui::parts.hojas.empty')
@endif

{{-- El `class` va a la raíz, y un ancho en él gana al de siempre, como en
     el campo: es lo que coloca el desplegable en una barra. --}}
<div wire:ignore.self {{ $attributes->only('class')->class(['w-full' => ! preg_match('/(^|\s)!?w-/', (string) $attributes->get('class'))]) }}>
    @if ($label)
        {{-- Con `tooltip`, el «?» va junto al rótulo y fuera de él: dentro
             se metería en el nombre del campo. --}}
        <div @class(['mb-1 flex items-center gap-1.5' => $tooltip])>
        <label for="{{ $uid }}-btn" @class(['block text-sm font-medium text-content', 'mb-1' => ! $tooltip])>
            {{ $label }}

            {{-- El asterisco marca lo obligatorio como el resto de los campos.
                 Lleva `aria-hidden` y el rótulo dice «obligatorio» aparte: un
                 lector de pantalla que anuncia «asterisco» no informa de
                 nada. --}}
            @if ($required)
                <span class="text-danger" aria-hidden="true">*</span>
                <span class="sr-only">{{ __('zygma-ui::select.required') }}</span>
            @endif
        </label>
        @if ($tooltip)
            <x-zygma-tooltip :text="$tooltip" />
        @endif
        </div>
    @endif

    <div
        x-data="zygmaSelect({
            multiple: @js($multiple),
            searchable: @js($searchable),
            searchUsing: @js($searchUsing),
            chosenLabel: @js(__('zygma-ui::select.chosen_count')),
            groupInLabel: @js($groupInLabel),
        })"
        x-modelable="model"
        {{ $enlace }}
        @class(['relative', 'zygma-select-invalid' => $conError])
        @keydown.escape="escape($event)"
        @click.outside="if (! $refs.panel?.contains($event.target)) close()"
    >
        {{-- El catálogo, fuera del `x-data` para que cambiarlo no reinicie el
             componente (DUI-18). `@json` escapa `<`, así que un rótulo no
             puede cerrar la etiqueta. --}}
        <script type="application/json" data-zygma-select-options>@json($flat)</script>

        {{-- El campo cerrado. Alto fijo: los elegidos se desplazan dentro en
             vez de estirarlo, que era lo que parecía un parpadeo.
             Deshabilitado es un `button` nativo deshabilitado: sin clic y sin
             foco, así que tampoco lo abren las flechas ni Enter. --}}
        <button
            type="button"
            id="{{ $uid }}-btn"
            @disabled($disabled)
            x-ref="disparador"
            role="combobox"
            aria-haspopup="listbox"
            :aria-expanded="open"
            aria-controls="{{ $uid }}-list"
            {{-- Sin rótulo, en una barra, el nombre es el `aria-label` de
                 quien lo usa: va aquí, a lo que se enfoca, y no a la raíz. --}}
            {{ $attributes->only(['aria-label', 'aria-labelledby']) }}
            @if ($conError) aria-invalid="true" @endif
            @if ($describe) aria-describedby="{{ $describe }}" @endif
            @click="toggle()"
            @keydown.down.prevent="open ? move(1) : openPanel()"
            @keydown.up.prevent="open ? move(-1) : openPanel()"
            @keydown.enter.prevent="open ? choose(active) : openPanel()"
            @keydown.tab="toAction($event)"
            class="zygma-select-field flex {{ $caja }} w-full cursor-pointer items-center gap-2 overflow-hidden border border-content-subtle bg-transparent text-start text-content transition-colors hover:border-content-muted focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-600 disabled:cursor-not-allowed disabled:opacity-60 disabled:hover:border-content-subtle dark:focus-visible:ring-primary-500"
        >
            <span class="min-w-0 flex-1 truncate" x-show="!count" x-cloak>
                <span class="text-content-muted">{{ $placeholder ?? __('zygma-ui::select.placeholder') }}</span>
            </span>

            <span class="flex min-w-0 flex-1 items-center gap-2 overflow-hidden" x-show="count" x-cloak>
                {{-- En selección múltiple el campo solo cuenta: lo elegido se
                     lee en los chips de abajo, donde además se puede quitar
                     sin abrir el panel. --}}
                <span
                    class="shrink-0 rounded bg-primary-500/15 px-1.5 py-0.5 text-xs font-semibold tabular-nums text-primary-600 dark:text-primary-400"
                    x-show="multiple"
                    x-text="count"
                ></span>
                {{-- El icono de la opción, SVG ya resuelto en el servidor
                     porque `@svg()` no existe en el navegador. Va con
                     `x-html`: es HTML de confianza, de un catálogo propio y
                     nunca de lo tecleado. --}}
                <template x-if="!multiple && chosenOption && chosenOption.icon">
                    <span class="flex size-5 shrink-0 items-center justify-center text-content-muted {{ $iconoDeOpcion }}" aria-hidden="true" x-html="chosenOption.icon"></span>
                </template>
                <template x-if="!multiple && chosenOption && (chosenOption.image || chosenOption.color)">
                    <span class="flex size-5 shrink-0 items-center justify-center overflow-hidden rounded text-[0.625rem] font-bold leading-none text-white"
                          :style="chosenOption.image ? {} : { backgroundColor: chosenOption.color }">
                        <template x-if="chosenOption.image">
                            <img :src="chosenOption.image" alt="" loading="lazy" decoding="async" class="size-full object-cover">
                        </template>
                        <template x-if="!chosenOption.image">
                            <span x-text="chosenOption.label.charAt(0).toUpperCase()"></span>
                        </template>
                    </span>
                </template>

                <span class="truncate text-content" x-text="multiple ? chosenNoun : summary"></span>
            </span>

            <span class="flex shrink-0 items-center gap-1">
                {{-- Los iconos van incrustados y no por `@svg`: el paquete no
                     obliga a instalar un set de iconos para pintar una equis.
                     Un campo obligatorio no la lleva: vaciarlo solo deja el
                     campo en un estado que el formulario va a rechazar. Uno
                     deshabilitado tampoco: no se cambia, tampoco a nada. --}}
                @unless ($required || $disabled)
                <span
                    x-show="count"
                    x-cloak
                    role="button"
                    tabindex="0"
                    aria-label="{{ __('zygma-ui::select.clear') }}"
                    @click.stop="clear()"
                    @keydown.enter.stop.prevent="clear()"
                    class="cursor-pointer rounded p-0.5 text-content-muted transition-colors hover:text-danger"
                >
                    <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="{{ $trazo }}" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                </span>
                @endunless
                <svg class="{{ $icono }} shrink-0 text-content-muted" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="{{ $trazo }}" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m7 15 5 5 5-5"/><path d="m7 9 5-5 5 5"/></svg>
            </span>
        </button>

        {{-- El panel. Lleva el mismo tinte que un menú de secciones, y la
             opción elegida el mismo degradado que marca lo activo en la
             navegación: estar dentro de una opción se señala igual en todo el
             sistema.

             Se teletransporta al `body` y se ancla al disparador con
             `x-anchor`: dentro de una card con `overflow-hidden` —la de una
             tabla— un panel absoluto salía cortado. Mide lo que el disparador,
             que se lee al abrir. La referencia es un objeto nuevo en cada
             apertura: `x-anchor` solo recalcula cuando cambia, y con el
             disparador de siempre se quedaba con la posición de la carga. El clic fuera de arriba lo excluye a mano,
             porque `.outside` de Alpine ya no lo encuentra dentro. Por lo
             mismo, el Escape del buscador no sube a la raíz: el panel lo oye
             por su cuenta. --}}
        <template x-teleport="body">
        <div
            x-ref="panel"
            @keydown.escape="escape($event)"
            x-show="open"
            x-cloak
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 -translate-y-1"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-anchor.fixed.bottom-start.offset.6="open && { getBoundingClientRect: () => $refs.disparador.getBoundingClientRect(), contextElement: $refs.disparador }"
            {{-- Objeto y no `open && {…}`: con `false`, Alpine escribe
                 `style="false"` y borra el `display: none` de `x-show` si
                 corre después de él. Aquí hoy corre antes, por el orden de
                 las directivas; en el autocompletado no, y el panel se
                 quedaba abierto. --}}
            x-bind:style="{ width: open ? $refs.disparador.offsetWidth + 'px' : null }"
            class="zygma-select-panel zygma-dialog-chrome z-50 overflow-hidden rounded-lg border border-line backdrop-blur-md shadow-[0_24px_64px_-16px_rgba(0,0,0,0.45)] dark:shadow-[0_28px_72px_-18px_rgba(0,0,0,0.8)]"
        >
            @if ($searchable)
                <div class="border-b border-line p-2">
                    <input
                        type="text"
                        x-ref="search"
                        {{ $searchUsing ? 'x-model.debounce.250ms' : 'x-model' }}="search"
                        @keydown.down.prevent="move(1)"
                        @keydown.up.prevent="move(-1)"
                        @keydown.enter.prevent="choose(active)"
                        placeholder="{{ $searchPlaceholder ?? __('zygma-ui::select.search') }}"
                        aria-label="{{ $searchPlaceholder ?? __('zygma-ui::select.search') }}"
                        autocomplete="off"
                        spellcheck="false"
                        class="w-full rounded border border-line bg-panel-alt/60 px-2.5 py-1.5 text-base sm:text-sm text-content placeholder:text-content-muted focus:border-primary-600 focus:outline-none dark:focus:border-primary-500"
                    />
                </div>
            @endif

            <ul
                id="{{ $uid }}-list"
                role="listbox"
                :aria-multiselectable="multiple"
                :aria-busy="loading"
                class="max-h-64 overflow-y-auto overscroll-contain transition-opacity"
                :class="loading && visible.length && 'opacity-60'"
            >
                <template x-for="(item, i) in visible" :key="item.value">
                    <li>
                        {{-- El rótulo del grupo aparece cuando cambia, así la
                             lista filtrada nunca deja un encabezado huérfano. --}}
                        <p
                            x-show="item.group && (i === 0 || visible[i - 1].group !== item.group)"
                            class="px-3 pb-1 text-[0.6875rem] font-semibold uppercase tracking-[0.12em] text-content-muted"
                            :class="i === 0 ? 'pt-2' : 'pt-3'"
                            x-text="item.group"
                        ></p>

                        {{-- Fuera del orden de Tab: la lista se recorre con
                             las flechas, y Tab salta del buscador a la acción
                             del pie sin pasar por cada opción. --}}
                        <button
                            type="button"
                            role="option"
                            tabindex="-1"
                            :aria-selected="isChosen(item.value)"
                            @click="choose(i)"
                            @mouseenter="active = i"
                            class="flex w-full cursor-pointer items-center gap-2.5 py-2 pe-3 text-start text-sm transition-colors"
                            :class="{
                                'zygma-select-option-chosen font-semibold text-content': isChosen(item.value),
                                'zygma-select-option-hover text-content': !isChosen(item.value) && active === i,
                                'text-content-muted': !isChosen(item.value) && active !== i,
                                'ps-6': item.group,
                                'ps-3': !item.group,
                            }"
                        >
                            <span
                                class="flex size-4 shrink-0 items-center justify-center rounded border transition-colors"
                                :class="isChosen(item.value)
                                    ? 'border-primary-600 bg-primary-600 dark:border-primary-500 dark:bg-primary-500'
                                    : 'border-content-subtle'"
                            >
                                <svg x-show="isChosen(item.value)" x-cloak class="size-2.5 text-white dark:text-content-invert" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                            </span>

                            {{-- El icono, y después el retrato de la opción,
                                 cuando los trae. Se reconoce el banco por su
                                 cuadrado antes de leer el nombre. --}}
                            <template x-if="item.icon">
                                <span class="flex size-5 shrink-0 items-center justify-center text-content-muted [&>svg]:size-4" aria-hidden="true" x-html="item.icon"></span>
                            </template>
                            <template x-if="item.image || item.color">
                                <span class="flex size-5 shrink-0 items-center justify-center overflow-hidden rounded text-[0.625rem] font-bold leading-none text-white"
                                      :style="item.image ? {} : { backgroundColor: item.color }">
                                    <template x-if="item.image">
                                        <img :src="item.image" alt="" loading="lazy" decoding="async" class="size-full object-cover">
                                    </template>
                                    <template x-if="!item.image">
                                        <span x-text="item.label.charAt(0).toUpperCase()"></span>
                                    </template>
                                </span>
                            </template>

                            {{-- `description` es una segunda línea bajo el
                                 rótulo, como en el combobox (DUI-79). --}}
                            <span class="min-w-0">
                                <span class="block truncate" x-text="item.label"></span>
                                <span x-show="item.description" class="block truncate text-xs font-normal text-content-muted" x-text="item.description"></span>
                            </span>
                        </button>
                    </li>
                </template>

                <li x-show="!visible.length" x-cloak class="px-3 py-6 text-center text-sm text-content-muted">
                    <span x-show="loading">{{ __('zygma-ui::select.loading') }}</span>

                    {{-- Con buscador, el vacío es el de una tabla en chico:
                         el visor —cuatro esquinas que se cierran al
                         aparecer, de la marca si lo vació lo escrito—, el
                         dibujo plano, el título y el término en una pill. --}}
                    @if ($searchable)
                        <div
                            x-show="waiting || (!loading && search.trim())"
                            class="zygma-empty-visor mx-auto flex max-w-64 flex-col items-center gap-2.5 px-5 py-4 [--zygma-empty-esquina:0.875rem]"
                            :class="!waiting && 'zygma-empty-visor-filtro'"
                        >
                            @foreach (['tl', 'tr', 'bl', 'br'] as $esquina)
                                <span class="zygma-empty-esquina zygma-empty-esquina-{{ $esquina }}" aria-hidden="true"></span>
                            @endforeach

                            <x-zygma-empty drawing="days" cause="nothing" size="sm" x-show="waiting" />
                            <x-zygma-empty drawing="days" cause="filter" size="sm" x-show="!waiting" />

                            <div class="flex flex-col items-center gap-1.5">
                                <p class="flex items-center gap-1.5 font-semibold text-content">
                                    <svg class="size-3.5 shrink-0 text-content-subtle" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
                                        <path x-show="!waiting" d="m13.5 8.5-5 5"/><path x-show="!waiting" d="m8.5 8.5 5 5"/>
                                    </svg>
                                    <span x-show="waiting">{{ __('zygma-ui::select.type_to_search') }}</span>
                                    <span x-show="!waiting">{{ __('zygma-ui::select.no_results_for') }}</span>
                                </p>

                                {{-- Lo que se intentó buscar, justo debajo: «Sin
                                     resultados para» y el término se leen juntos. --}}
                                <x-zygma-badge x-show="!waiting"><span class="max-w-48 truncate" x-text="search.trim()"></span></x-zygma-badge>
                            </div>
                        </div>
                    @endif

                    <span x-show="!loading && !waiting && !search.trim()">{{ $emptyText ?? __('zygma-ui::select.empty') }}</span>
                </li>
            </ul>

            {{-- La acción del pie (DUI-71): fuera del listbox, así que no es
                 una opción, no se marca, no entra en el modelo y la búsqueda
                 no la esconde. Se ve con resultados, sin ellos y con una
                 búsqueda que no encontró nada. Va dentro del panel, y con él
                 dentro del `x-data`: lee `search`, y sus `wire:` llegan al
                 componente aunque el panel viva en el `body`. Pulsar un botón
                 o un enlace suyo cierra el panel, como elegir una opción; el
                 clic de la aplicación corre antes, con `search` todavía
                 puesto. --}}
            @isset($action)
                <div
                    x-ref="accion"
                    class="zygma-select-accion border-t border-line p-1"
                    @click="$event.target.closest('a, button') && close()"
                    @keydown.tab="fromAction($event)"
                >
                    {{-- El `x-data` va dentro y no en el pie: un `x-ref` en
                         un elemento con `x-data` se registra en él mismo, y
                         el select dejaría de encontrar su pie. --}}
                    <div x-data="actionScope()">{{ $action }}</div>
                </div>
            @endisset
        </div>
        </template>

        {{-- Lo elegido, a la vista y desmontable sin abrir el panel. Con
             selección múltiple, tener que abrir el desplegable para quitar
             algo obliga a volver a buscarlo entre todo el catálogo. --}}
        <ul
            x-show="multiple && count"
            x-cloak
            class="mt-2 flex flex-wrap gap-1.5"
            aria-label="{{ __('zygma-ui::select.chosen') }}"
        >
            <template x-for="value in chosen" :key="value">
                <li>
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-primary-600/40 bg-primary-500/10 py-1 ps-2.5 pe-1 text-xs font-medium text-content dark:border-primary-500/40">
                        <span x-text="labelOf(value)"></span>
                        <button
                            type="button"
                            @click="remove(value)"
                            :aria-label="'{{ __('zygma-ui::select.remove') }} ' + labelOf(value)"
                            class="flex size-4 cursor-pointer items-center justify-center rounded-full text-content-muted transition-colors hover:bg-danger/15 hover:text-danger focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-primary-600"
                        >
                            <svg class="size-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                        </button>
                    </span>
                </li>
            </template>
        </ul>
    </div>

    {{-- El error. Sin esto el campo se validaba y quien lo usaba no se
         enteraba de por qué no guardaba. --}}
    @include('zygma-ui::parts.pie', ['pieza' => $pieza, 'hint' => $hint])
</div>
