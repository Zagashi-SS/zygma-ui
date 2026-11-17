@props([
    'label' => null,
    'hint' => null,
    'placeholder' => null,
    // Las sugerencias: cadenas sueltas, o con una línea que las sitúa.
    //   ['Netflix', 'Spotify']
    //   [['value' => 'Renta de oficina', 'description' => '12 movimientos']]
    'options' => [],
    // Solo acepta lo que está en la lista. Al salir del campo, lo escrito que
    // no coincide vuelve a lo último aceptado.
    'strict' => false,
    // El método del componente de Livewire que sugiere: recibe lo escrito y
    // devuelve las sugerencias, con la forma de `options`.
    'searchUsing' => null,
    'emptyText' => null,
    'id' => null,
    'required' => false,
    // `sm` mide 32 px con radio de 8, como el resto de los campos.
    'size' => 'md',
])

@php
    // El enlace va al elemento de Alpine y no al campo: con `strict`, lo
    // tecleado no es todavía el dato. Se busca por prefijo, como en el campo
    // de texto, para no perder `wire:model.live.debounce.400ms`.
    $enlace = $attributes->filter(
        fn ($valor, string $clave): bool => $clave === 'x-model' || $clave === 'wire:model' || str_starts_with($clave, 'wire:model.')
    );
    $campoDelModelo = collect($enlace->getAttributes())->except('x-model')->first();

    // El id sale del dato y no del azar: uno nuevo en cada render hacía que
    // el morph de Livewire tomara el campo por otro y lo reemplazara.
    $uid = $id ?? 'zygma-autocomplete-'.($campoDelModelo ? Str::slug($campoDelModelo) : Str::random(6));

    $errors ??= new \Illuminate\Support\ViewErrorBag;
    $conError = $campoDelModelo && $errors->has($campoDelModelo);

    $chico = $size === 'sm';

    // El campo es el de <x-zygma-input>, clase por clase: los dos son campos de
    // texto del mismo sistema y tienen que verse iguales en la misma fila.
    $campo = $attributes
        ->except(['class', ...array_keys($enlace->getAttributes())])
        ->merge(['id' => $uid, 'placeholder' => $placeholder])
        ->class([
            'zygma-campo w-full bg-transparent text-base sm:text-sm text-content transition-colors',
            $chico ? 'h-8 rounded-lg px-2.5' : 'h-9 rounded-md px-3',
            'placeholder:text-content-subtle focus:outline-none',
            'disabled:cursor-not-allowed disabled:opacity-60',
            'border border-content-subtle hover:border-content-muted',
            'focus-visible:ring-2 focus-visible:ring-primary-600 dark:focus-visible:ring-primary-500',
        ]);
@endphp

{{--
    Un campo de texto que sugiere mientras se escribe.

    Frente al desplegable, lo que cambia es qué se guarda: aquí el dato es el
    texto, no el id de una opción. Sirve para lo que se escribe a mano pero se
    repite —la descripción de un movimiento, un beneficiario, el nombre de una
    suscripción—, donde sugerir ahorra teclear y mantiene la forma escrita.
    Para guardar una referencia a otra tabla, el desplegable.

    Toma prestadas las hojas del campo y del desplegable en vez de traer una
    propia: el campo se ve como uno de texto y el panel como el del select.
--}}
@once('zygma-ui.input-styles')
    <style>{!! app('zygma-ui.input-styles') !!}</style>
@endonce
@once('zygma-ui.select-styles')
    <style>{!! app('zygma-ui.select-styles') !!}</style>
@endonce
@once('zygma-ui.autocomplete')
    <script>{!! app('zygma-ui.autocomplete') !!}</script>
@endonce

<div {{ $attributes->only('class')->class(['w-full']) }} wire:ignore.self>
    @if ($label)
        <label for="{{ $uid }}" class="mb-1 block text-sm font-medium text-content">
            {{ $label }}

            @if ($required)
                <span class="text-danger" aria-hidden="true">*</span>
                <span class="sr-only">{{ __('zygma-ui::autocomplete.required') }}</span>
            @endif
        </label>
    @endif

    <div
        x-data="zygmaAutocomplete({ strict: @js($strict), searchUsing: @js($searchUsing) })"
        x-modelable="model"
        {{ $enlace }}
        @class(['relative', 'zygma-campo-invalid' => $conError])
    >
        <script type="application/json" data-zygma-autocomplete-options>@json($options)</script>

        <input
            type="text"
            x-ref="campo"
            x-model="text"
            role="combobox"
            aria-autocomplete="list"
            aria-controls="{{ $uid }}-list"
            :aria-expanded="showPanel"
            :aria-activedescendant="showPanel && active >= 0 ? '{{ $uid }}-opt-' + active : null"
            autocomplete="off"
            spellcheck="false"
            x-on:input="typed()"
            x-on:click="openPanel()"
            x-on:keydown.down.prevent="move(1)"
            x-on:keydown.up.prevent="move(-1)"
            x-on:keydown.enter="enter($event)"
            x-on:keydown.escape="escape($event)"
            x-on:blur="left()"
            {{ $campo }}
            @if ($conError) aria-invalid="true" @endif
        >

        {{-- El panel sale al `body` y se ancla al campo, como el del select:
             dentro de una card con `overflow-hidden` uno absoluto sale
             cortado. Las filas no toman el foco (`mousedown.prevent`): el
             foco se queda en el campo, que es donde se sigue escribiendo.

             El ancho va en un objeto y no en `showPanel && {…}`: con `false`,
             Alpine escribe `style="false"` y se lleva el `display: none` de
             `x-show` cuando corre después que él. El panel se quedaba
             abierto y vacío (4 de 12 en la e2e). --}}
        <template x-teleport="body">
            <div
                x-show="showPanel"
                x-cloak
                x-transition:enter="transition ease-out duration-150"
                x-transition:enter-start="opacity-0 -translate-y-1"
                x-transition:enter-end="opacity-100 translate-y-0"
                x-anchor.fixed.bottom-start.offset.6="showPanel && { getBoundingClientRect: () => $refs.campo.getBoundingClientRect(), contextElement: $refs.campo }"
                x-bind:style="{ width: showPanel ? $refs.campo.offsetWidth + 'px' : null }"
                class="zygma-select-panel zygma-dialog-chrome z-50 overflow-hidden rounded-lg border border-line backdrop-blur-md shadow-[0_24px_64px_-16px_rgba(0,0,0,0.45)] dark:shadow-[0_28px_72px_-18px_rgba(0,0,0,0.8)]"
            >
                <ul
                    id="{{ $uid }}-list"
                    role="listbox"
                    :aria-busy="loading"
                    class="max-h-64 overflow-y-auto overscroll-contain py-1 transition-opacity"
                    :class="loading && visible.length && 'opacity-60'"
                >
                    <template x-for="(item, i) in visible" :key="i + '|' + item.value">
                        <li
                            :id="'{{ $uid }}-opt-' + i"
                            role="option"
                            :aria-selected="active === i"
                            x-on:mousedown.prevent="pick(i)"
                            x-on:mouseenter="active = i"
                            class="cursor-pointer px-3 py-2 text-sm transition-colors"
                            :class="{
                                'zygma-select-option-chosen font-semibold text-content': isChosen(item.value),
                                'zygma-select-option-hover text-content': !isChosen(item.value) && active === i,
                                'text-content-muted': !isChosen(item.value) && active !== i,
                            }"
                        >
                            <span class="block truncate" x-text="item.value"></span>
                            <span x-show="item.description" class="block truncate text-xs font-normal text-content-muted" x-text="item.description"></span>
                        </li>
                    </template>

                    <li x-show="!visible.length" class="px-3 py-4 text-center text-sm text-content-muted">
                        <span x-show="loading">{{ __('zygma-ui::autocomplete.loading') }}</span>
                        <span x-show="!loading">{{ $emptyText ?? __('zygma-ui::autocomplete.empty') }}</span>
                    </li>
                </ul>
            </div>
        </template>
    </div>

    @if ($campoDelModelo)
        @error($campoDelModelo)
            <p class="mt-1.5 text-xs text-danger">{{ $message }}</p>
        @enderror
    @endif

    @if ($hint)
        <p class="mt-1.5 text-xs text-content-muted">{{ $hint }}</p>
    @endif
</div>
