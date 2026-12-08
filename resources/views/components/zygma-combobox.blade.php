@props([
    'label' => null,
    'hint' => null,
    'placeholder' => null,
    // Sueltas o en grupos, como en el select:
    //   [['label' => 'BBVA', 'value' => 12]]
    //   [['label' => 'Bancos', 'options' => [['label' => 'BBVA', 'value' => 12]]]]
    // Cada una puede traer su cara, con la forma del select: `image` (una
    // URL), `color` (el cuadrado con la inicial) o `icon` (un SVG ya resuelto
    // en PHP, de una lista cerrada: se pinta con x-html). Y `description`, una
    // segunda línea que también se busca, o `disabled`, que la apaga.
    'options' => [],
    // El método del componente de Livewire que busca, como en el select:
    // recibe lo tecleado y devuelve las opciones que casan, con la forma de
    // `options`. Con él, `options` solo trae lo elegido, para ponerle nombre.
    'searchUsing' => null,
    // Las filas que se pintan; lo demás se cuenta debajo.
    'limit' => 100,
    'emptyText' => null,
    'id' => null,
    'required' => false,
    'size' => 'md',
    // El editor de una celda de captura, como en Excel (DUI-36): el campo es
    // la celda misma, sin caja, y la lista se pega al borde del <td>. Toma el
    // foco al montarse y abre la lista.
    'cell' => false,
    // Una expresión de JS, como la de `x-model`: lo primero tecleado, que
    // filtra al montarse. La celda le pasa la tecla con la que se abrió.
    'query' => null,
    // Otra expresión de JS, evaluada donde se monta: las opciones, con la
    // forma de `options`. Para una celda cuyo catálogo depende de su fila
    // (DUI-40): el molde del editor es uno por columna, así que su JSON es el
    // de la columna entera. Reemplaza a `options` y se lee una vez, al
    // montarse; `null` cuenta como lista vacía.
    'optionsFrom' => null,
])

@php
    // Las opciones se aplanan aquí, como en el select: la lista plana es la
    // que recorre el teclado y el filtro.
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

    // El enlace va al elemento de Alpine y no al campo: lo tecleado no es el
    // dato, el dato es el `value` de lo elegido. Enlace, id y error salen de
    // `Support\Campo`, el mismo para todos los campos (DUI-61).
    $pieza = \Zygma\Ui\Support\Campo::de($attributes, 'zygma-combobox', $id, $errors ?? null);
    $enlace = $pieza->enlace;
    $uid = $pieza->id;
    $conError = $pieza->error !== null;
    // En la celda no hay pie: el encabezado de la columna ya dice lo que diría.
    $describe = $cell ? null : $pieza->describe($hint);

    $vacio = $emptyText ?? __('zygma-ui::autocomplete.empty');

    // Lo que recibe el componente de Alpine: solo lo que se pasó, para que el
    // de siempre siga siendo `zygmaCombobox({ query: null })`.
    $config = 'query: '.($query ?? 'null')
        .($optionsFrom !== null ? ', options: ('.$optionsFrom.') ?? []' : '')
        .($searchUsing !== null ? ', searchUsing: '.\Illuminate\Support\Js::from($searchUsing) : '')
        .((int) $limit !== 100 ? ', limit: '.(int) $limit : '');

    // En la celda, el editor del contrato de la celda de captura: sin borde,
    // radio, sombra ni anillo propios. Llena el <td> con el texto a los mismos
    // 16 px que en reposo; el recuadro de la activa, el único rectángulo, lo
    // pinta el motor encima. El error lo pone quien lo sabe, con `aria-invalid`.
    // En la celda, la lista se ancla al <td> y no al campo: se pega a su
    // borde, recta, sin sombra ni el brillo del panel, como la de Excel.
    $ancla = $cell ? "(\$refs.campo.closest('td') ?? \$refs.campo)" : '$refs.campo';

    $campo = $attributes
        ->except(['class', ...array_keys($enlace->getAttributes())])
        ->merge(['id' => $uid, 'placeholder' => $placeholder])
        ->class($cell ? [
            'absolute inset-0 z-10 size-full min-w-0 border-0 bg-panel px-4 text-base sm:text-sm text-content outline-none',
            'aria-invalid:bg-[color-mix(in_oklab,var(--ui-danger)_7%,var(--ui-panel))]',
        ] : [
            'zygma-campo w-full bg-transparent text-base sm:text-sm text-content transition-colors',
            $size === 'sm' ? 'h-8 rounded-lg px-2.5' : 'h-9 rounded-md px-3',
            'placeholder:text-content-subtle focus:outline-none',
            'disabled:cursor-not-allowed disabled:opacity-60',
            'border border-content-subtle hover:border-content-muted',
            'focus-visible:ring-2 focus-visible:ring-primary-600 dark:focus-visible:ring-primary-500',
        ]);
@endphp

{{--
    Elegir de un catálogo escribiendo en el campo mismo.

    Frente al select, no hay un botón que abre y un buscador aparte: el campo
    es el buscador. Frente al autocompletado, lo que se guarda es el `value`
    de una opción, no el texto. Es el editor de una columna de catálogo en una
    celda de captura —el banco, la categoría—, donde se llega con Tab y se
    teclea sin soltar el teclado.
--}}
@include('zygma-ui::parts.hojas.input')
@include('zygma-ui::parts.hojas.select')
@assets
    <script>{!! app('zygma-ui.combobox') !!}</script>
@endassets

<div {{ $attributes->only('class')->class(['w-full' => ! $cell]) }} wire:ignore.self>
    @if ($label && ! $cell)
        <label for="{{ $uid }}" class="mb-1 block text-sm font-medium text-content">
            {{ $label }}

            @if ($required)
                <span class="text-danger" aria-hidden="true">*</span>
                <span class="sr-only">{{ __('zygma-ui::autocomplete.required') }}</span>
            @endif
        </label>
    @endif

    {{-- En la celda, nada se posiciona entre el campo y el <td>: el campo se
         coloca contra él, de borde a borde. --}}
    <div
        x-data="zygmaCombobox({ {{ $config }} })"
        x-modelable="model"
        {{ $enlace }}
        @class(['relative' => ! $cell, 'zygma-campo-invalid' => $conError])
    >
        {{ \Zygma\Ui\Support\ConfigEnScript::script($flat) }}

        <input
            type="text"
            x-ref="campo"
            x-model="text"
            role="combobox"
            aria-autocomplete="list"
            aria-controls="{{ $uid }}-list"
            :aria-expanded="open"
            :aria-activedescendant="open && active >= 0 ? '{{ $uid }}-opt-' + active : null"
            autocomplete="off"
            spellcheck="false"
            @if ($cell) x-init="$el.focus(); openPanel()" @endif
            x-on:input="input($event)"
            x-on:keydown="place($event)"
            x-on:mousedown="placed = true"
            x-on:click="openPanel()"
            x-on:keydown.down="move(1, $event)"
            x-on:keydown.up="move(-1, $event)"
            x-on:keydown.enter="enter($event)"
            x-on:keydown.tab="tab()"
            x-on:keydown.escape="escape($event)"
            x-on:blur="left()"
            {{ $campo }}
            @if ($conError) aria-invalid="true" @endif @if ($describe) aria-describedby="{{ $describe }}" @endif
        >

        {{-- Lo que el lector oye cuando lo tecleado no casa con nada. --}}
        <p role="status" class="sr-only" x-text="open && typed && ! loading && ! visible.length ? @js($vacio) : ''"></p>

        {{-- El panel sale al `body` y se ancla: la caja con scroll de una tabla
             no lo recorta. Nada en él toma el foco (`mousedown.prevent`), que
             se queda en el campo: tampoco el rótulo de un grupo ni el relleno,
             que lo dejaban en el `body`. Se oculta con `hidden` y no con
             `x-show`, que espera un cuadro de animación. --}}
        <template x-teleport="body">
            <div
                x-bind:hidden="!open"
                x-on:mousedown.prevent
                @if ($cell)
                    x-anchor.fixed.bottom-start="open && { getBoundingClientRect: () => {{ $ancla }}.getBoundingClientRect(), contextElement: {{ $ancla }} }"
                @else
                    x-anchor.fixed.bottom-start.offset.4="open && { getBoundingClientRect: () => {{ $ancla }}.getBoundingClientRect(), contextElement: {{ $ancla }} }"
                @endif
                x-bind:style="{ minWidth: open ? {{ $ancla }}.offsetWidth + 'px' : null }"
                @class([
                    'z-50 max-w-80 overflow-hidden border',
                    'border-line-strong bg-panel' => $cell,
                    'zygma-select-panel zygma-dialog-chrome rounded-lg border-line backdrop-blur-md shadow-[0_24px_64px_-16px_rgba(0,0,0,0.45)] dark:shadow-[0_28px_72px_-18px_rgba(0,0,0,0.8)]' => ! $cell,
                ])
            >
                <ul
                    id="{{ $uid }}-list"
                    x-ref="list"
                    role="listbox"
                    aria-label="{{ $label ?? $attributes->get('aria-label') ?? __('zygma-ui::autocomplete.options') }}"
                    :aria-busy="loading"
                    class="max-h-64 overflow-y-auto overscroll-contain py-1"
                >
                    {{-- Solo abierta y hasta el tope (DUI-64): 2 000 opciones eran
                         12 000 nodos por campo, también con la lista cerrada. --}}
                    <template x-for="(item, i) in (open ? visible.slice(0, limit) : [])" :key="i + '|' + item.value">
                        <li role="presentation">
                            {{-- El rótulo del grupo aparece cuando cambia: la
                                 lista filtrada no deja uno huérfano. --}}
                            <p
                                x-bind:hidden="!item.group || (i > 0 && visible[i - 1].group === item.group)"
                                class="px-3 pb-1 text-[0.6875rem] font-semibold uppercase tracking-[0.12em] text-content-muted"
                                :class="i === 0 ? 'pt-2' : 'pt-3'"
                                x-text="item.group"
                            ></p>

                            <div
                                :id="'{{ $uid }}-opt-' + i"
                                role="option"
                                :aria-selected="active === i"
                                :aria-disabled="item.disabled ? 'true' : null"
                                x-on:mousedown.prevent="pick(i)"
                                x-on:mouseenter="item.disabled || (active = i)"
                                class="flex items-center gap-2 py-2 pe-3 text-sm transition-colors"
                                :class="{
                                    'cursor-pointer': !item.disabled,
                                    'cursor-default opacity-50': item.disabled,
                                    @if ($cell)
                                        'font-semibold text-content': isChosen(item.value),
                                        'zygma-select-option-hover text-content': active === i,
                                        'text-content-muted': !isChosen(item.value) && active !== i,
                                    @else
                                        'zygma-select-option-chosen font-semibold text-content': isChosen(item.value),
                                        'zygma-select-option-hover text-content': !isChosen(item.value) && active === i,
                                        'text-content-muted': !isChosen(item.value) && active !== i,
                                    @endif
                                    'ps-6': item.group,
                                    'ps-3': !item.group,
                                }"
                            >
                                {{-- La cara de la opción, como en el select: el icono que
                                     trae del catálogo, ya resuelto en PHP; o su imagen, o
                                     su color con la inicial, que es la de un banco sin
                                     logo. Sin ninguna, la opción no deja hueco. --}}
                                <template x-if="item.icon">
                                    <span class="flex size-5 shrink-0 items-center justify-center text-content-muted [&>svg]:size-4" aria-hidden="true" x-html="item.icon"></span>
                                </template>
                                <template x-if="item.image || item.color">
                                    <span class="flex size-5 shrink-0 items-center justify-center overflow-hidden rounded text-[0.625rem] font-bold leading-none text-white" aria-hidden="true"
                                          :style="item.image ? {} : { backgroundColor: item.color }">
                                        <template x-if="item.image">
                                            <img :src="item.image" alt="" class="size-full object-cover">
                                        </template>
                                        <template x-if="!item.image">
                                            <span x-text="item.label.charAt(0).toUpperCase()"></span>
                                        </template>
                                    </span>
                                </template>
                                <span class="min-w-0">
                                    <span class="block truncate" x-text="item.label"></span>
                                    <span x-show="item.description" class="block truncate text-xs font-normal text-content-muted" x-text="item.description"></span>
                                </span>
                            </div>
                        </li>
                    </template>

                    <li aria-hidden="true" x-bind:hidden="visible.length > 0" class="px-3 py-4 text-center text-sm text-content-muted">
                        <span x-show="loading">{{ __('zygma-ui::autocomplete.loading') }}</span>
                        <span x-show="! loading && waiting">{{ __('zygma-ui::autocomplete.type_to_search') }}</span>
                        <span x-show="! loading && ! waiting">{{ $vacio }}</span>
                    </li>
                </ul>

                {{-- El hueco del vacío, fuera de la lista, que solo admite
                     opciones: lo que se ofrece cuando lo tecleado no casa con
                     nada, como «crear este banco». Enter pulsa su primer botón;
                     dentro, `text` es lo tecleado. --}}
                @isset($empty)
                    <div x-ref="vacio" x-show="open && typed && ! loading && ! visible.length" class="border-t border-line px-3 py-2 text-sm">
                        {{ $empty }}
                    </div>
                @endisset

                <p x-show="open && visible.length > limit" class="border-t border-line px-3 py-1.5 text-xs text-content-muted">
                    <span x-text="@js(__('zygma-ui::autocomplete.more')).replace(':count', visible.length - limit)"></span>
                </p>
            </div>
        </template>
    </div>

    @unless ($cell)
        @include('zygma-ui::parts.pie', ['pieza' => $pieza, 'hint' => $hint])
    @endunless
</div>
