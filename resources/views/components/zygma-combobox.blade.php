@props([
    'label' => null,
    'hint' => null,
    'placeholder' => null,
    // Sueltas o en grupos, como en el select:
    //   [['label' => 'BBVA', 'value' => 12]]
    //   [['label' => 'Bancos', 'options' => [['label' => 'BBVA', 'value' => 12]]]]
    // Cada una puede traer su cara, con la forma del select: `image` (una
    // URL), `color` (el cuadrado con la inicial) o `icon` (un SVG ya resuelto
    // en PHP, de una lista cerrada: se pinta con x-html).
    'options' => [],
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
    // dato, el dato es el `value` de lo elegido.
    $enlace = $attributes->filter(
        fn ($valor, string $clave): bool => $clave === 'x-model' || $clave === 'wire:model' || str_starts_with($clave, 'wire:model.')
    );
    $campoDelModelo = collect($enlace->getAttributes())->except('x-model')->first();

    $uid = $id ?? 'zygma-combobox-'.($campoDelModelo ? Str::slug($campoDelModelo) : Str::random(6));

    $errors ??= new \Illuminate\Support\ViewErrorBag;
    $conError = $campoDelModelo && $errors->has($campoDelModelo);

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
@once('zygma-ui.input-styles')
    <style>{!! app('zygma-ui.input-styles') !!}</style>
@endonce
@once('zygma-ui.select-styles')
    <style>{!! app('zygma-ui.select-styles') !!}</style>
@endonce
@once('zygma-ui.combobox')
    <script>{!! app('zygma-ui.combobox') !!}</script>
@endonce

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
        x-data="zygmaCombobox({ query: {{ $query ?? 'null' }}{{ $optionsFrom !== null ? ', options: ('.$optionsFrom.') ?? []' : '' }} })"
        x-modelable="model"
        {{ $enlace }}
        @class(['relative' => ! $cell, 'zygma-campo-invalid' => $conError])
    >
        <script type="application/json" data-zygma-combobox-options>@json($flat)</script>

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
            x-on:click="openPanel()"
            x-on:keydown.down.prevent="move(1)"
            x-on:keydown.up.prevent="move(-1)"
            x-on:keydown.enter="enter($event)"
            x-on:keydown.tab="tab()"
            x-on:keydown.escape="escape($event)"
            x-on:blur="left()"
            {{ $campo }}
            @if ($conError) aria-invalid="true" @endif
        >

        {{-- El panel sale al `body` y se ancla: la caja con scroll de una tabla
             no lo recorta. Las filas no toman el foco (`mousedown.prevent`),
             que se queda en el campo. Se oculta con `hidden` y no con
             `x-show`, que espera un cuadro de animación. --}}
        <template x-teleport="body">
            <div
                x-bind:hidden="!open"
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
                    class="max-h-64 overflow-y-auto overscroll-contain py-1"
                >
                    <template x-for="(item, i) in visible" :key="i + '|' + item.value">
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
                                x-on:mousedown.prevent="pick(i)"
                                x-on:mouseenter="active = i"
                                class="flex cursor-pointer items-center gap-2 py-2 pe-3 text-sm transition-colors"
                                :class="{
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
                                <span class="truncate" x-text="item.label"></span>
                            </div>
                        </li>
                    </template>

                    <li x-bind:hidden="visible.length > 0" class="px-3 py-4 text-center text-sm text-content-muted">
                        {{ $emptyText ?? __('zygma-ui::autocomplete.empty') }}
                    </li>
                </ul>
            </div>
        </template>
    </div>

    @if ($campoDelModelo && ! $cell)
        @error($campoDelModelo)
            <p class="mt-1.5 text-xs text-danger">{{ $message }}</p>
        @enderror
    @endif

    @if ($hint && ! $cell)
        <p class="mt-1.5 text-xs text-content-muted">{{ $hint }}</p>
    @endif
</div>
