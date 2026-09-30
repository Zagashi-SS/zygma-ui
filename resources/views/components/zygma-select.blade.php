@props([
    'label' => null,
    'hint' => null,
    'placeholder' => null,
    'options' => [],
    'multiple' => false,
    'searchable' => false,
    'searchPlaceholder' => null,
    'emptyText' => null,
    'id' => null,
    'required' => false,
])

@php
    $uid = $id ?? 'zygma-select-'.Str::random(6);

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

    // El nombre del campo sale del `wire:model`, que es el mismo que usa el
    // validador: así el error se pinta sin que haya que repetirlo en un prop.
    $campoDelModelo = $attributes->get('wire:model.live')
        ?? $attributes->get('wire:model.blur')
        ?? $attributes->get('wire:model');

    // `$errors` lo comparte un middleware del grupo `web`, y un paquete no
    // puede dar por hecho que está dentro de él: una plantilla de correo, un
    // PDF o una prueba renderizan sin sesión. Se asigna aquí para que tanto
    // esta comprobación como el `@error` de abajo tengan siempre una bolsa.
    $errors ??= new \Illuminate\Support\ViewErrorBag;
    $conError = $campoDelModelo && $errors->has($campoDelModelo);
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

    Se enlaza como cualquier campo, con `wire:model`, gracias a `x-modelable`.

    `options` acepta una lista plana o agrupada:

        [['value' => 'mx', 'label' => 'México', 'color' => '#e85002']]
        [['label' => 'América', 'options' => [['value' => 'mx', 'label' => 'México']]]]
--}}
@once
    <style>{!! app('zygma-ui.select-styles') !!}</style>
    <script>{!! app('zygma-ui.select') !!}</script>
@endonce

<div wire:ignore.self class="w-full">
    @if ($label)
        <label for="{{ $uid }}-btn" class="mb-1 block text-sm font-medium text-content">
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
    @endif

    <div
        x-data="zygmaSelect({
            multiple: @js($multiple),
            searchable: @js($searchable),
            options: @js($flat),
            chosenLabel: @js(__('zygma-ui::select.chosen_count')),
        })"
        x-modelable="model"
        {{ $attributes->only(['wire:model', 'wire:model.live', 'wire:model.blur']) }}
        @class(['relative', 'zygma-select-invalid' => $conError])
        @keydown.escape.stop="close()"
        @click.outside="close()"
    >
        {{-- El campo cerrado. Alto fijo: los elegidos se desplazan dentro en
             vez de estirarlo, que era lo que parecía un parpadeo. --}}
        <button
            type="button"
            id="{{ $uid }}-btn"
            role="combobox"
            aria-haspopup="listbox"
            :aria-expanded="open"
            aria-controls="{{ $uid }}-list"
            @click="toggle()"
            @keydown.down.prevent="open ? move(1) : openPanel()"
            @keydown.up.prevent="open ? move(-1) : openPanel()"
            @keydown.enter.prevent="open ? choose(active) : openPanel()"
            class="zygma-select-field flex h-9 w-full cursor-pointer items-center gap-2 overflow-hidden rounded-md border border-content-subtle bg-transparent px-3 text-start text-sm text-content transition-colors hover:border-content-muted focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-600 dark:focus-visible:ring-primary-500"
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
                <template x-if="!multiple && chosenOption && (chosenOption.image || chosenOption.color)">
                    <span class="flex size-5 shrink-0 items-center justify-center overflow-hidden rounded text-[0.625rem] font-bold leading-none text-white"
                          :style="chosenOption.image ? '' : 'background-color: ' + chosenOption.color">
                        <template x-if="chosenOption.image">
                            <img :src="chosenOption.image" alt="" class="size-full object-cover">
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
                     obliga a instalar un set de iconos para pintar una equis. --}}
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
                    <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                </span>
                <svg class="size-4 shrink-0 text-content-muted" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m7 15 5 5 5-5"/><path d="m7 9 5-5 5 5"/></svg>
            </span>
        </button>

        {{-- El panel. Lleva el mismo tinte que un menú de secciones, y la
             opción elegida el mismo degradado que marca lo activo en la
             navegación: estar dentro de una opción se señala igual en todo el
             sistema. --}}
        <div
            x-show="open"
            x-cloak
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 -translate-y-1"
            x-transition:enter-end="opacity-100 translate-y-0"
            class="zygma-select-panel absolute z-50 mt-1.5 w-full overflow-hidden rounded-lg border border-line shadow-lg"
        >
            @if ($searchable)
                <div class="border-b border-line p-2">
                    <input
                        type="text"
                        x-ref="search"
                        x-model="search"
                        @keydown.down.prevent="move(1)"
                        @keydown.up.prevent="move(-1)"
                        @keydown.enter.prevent="choose(active)"
                        placeholder="{{ $searchPlaceholder ?? __('zygma-ui::select.search') }}"
                        aria-label="{{ $searchPlaceholder ?? __('zygma-ui::select.search') }}"
                        autocomplete="off"
                        spellcheck="false"
                        class="w-full rounded border border-line bg-panel-alt/60 px-2.5 py-1.5 text-sm text-content placeholder:text-content-muted focus:border-primary-600 focus:outline-none dark:focus:border-primary-500"
                    />
                </div>
            @endif

            <ul
                id="{{ $uid }}-list"
                role="listbox"
                :aria-multiselectable="multiple"
                class="max-h-64 overflow-y-auto overscroll-contain"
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

                        <button
                            type="button"
                            role="option"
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

                            {{-- El retrato de la opción, cuando la trae. Se
                                 reconoce el banco por su cuadrado antes de leer
                                 el nombre. --}}
                            <template x-if="item.image || item.color">
                                <span class="flex size-5 shrink-0 items-center justify-center overflow-hidden rounded text-[0.625rem] font-bold leading-none text-white"
                                      :style="item.image ? '' : 'background-color: ' + item.color">
                                    <template x-if="item.image">
                                        <img :src="item.image" alt="" class="size-full object-cover">
                                    </template>
                                    <template x-if="!item.image">
                                        <span x-text="item.label.charAt(0).toUpperCase()"></span>
                                    </template>
                                </span>
                            </template>

                            <span class="truncate" x-text="item.label"></span>
                        </button>
                    </li>
                </template>

                <li x-show="!visible.length" x-cloak class="px-3 py-6 text-center text-sm text-content-muted">
                    {{ $emptyText ?? __('zygma-ui::select.empty') }}
                </li>
            </ul>
        </div>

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
    @error($campoDelModelo)
        <p class="mt-1.5 text-xs text-danger">{{ $message }}</p>
    @enderror

    @if ($hint)
        <p class="mt-1.5 text-xs text-content-muted">{{ $hint }}</p>
    @endif
</div>
