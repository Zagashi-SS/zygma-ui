{{--
    Una casilla: sí o no, o uno más de una lista.

    Es la de las pantallas de acceso de la app de origen: un checkbox nativo
    escondido y una caja de 18 px que pinta su estado y su foco. Nativo porque
    de ahí salen gratis el espacio para marcar, `wire:model` —booleano, o un
    array cuando la casilla lleva `value`— y el envío de un formulario normal.

    El rótulo va en `label` o en el slot, que es donde caben los enlaces de un
    consentimiento. Varias casillas sobre un mismo array van dentro de
    x-zygma-checkbox.group, que les pone nombre y pinta su error una sola vez.

    Para encender algo que se aplica al pulsar, x-zygma-switch y no esto.

    Con `cell` es la casilla de una celda de captura (DUI-37): la caja de 16
    px, sin rótulo ni anillo —el foco es de la celda, y su recuadro el único—
    y fuera del recorrido de Tab. Al pulsarla el foco va a la celda, para que
    las flechas sigan moviéndola; Espacio es de la celda.
--}}
@props([
    'label' => null,
    // Una línea bajo el rótulo que dice qué significa marcarla.
    'description' => null,
    'id' => null,
    'required' => false,
    // El «algunos» de un «todos»: la cabecera de una tabla con parte de las
    // filas elegidas. Pasarlo, aunque sea `false`, monta el sincronizador.
    'indeterminate' => null,
    // `sm` es la caja de 16 px de una tabla. Sin él, los 18 px de un
    // formulario.
    'size' => 'md',
    // La casilla de una celda de captura, enlazada con `x-model="borrador"`.
    'cell' => false,
])

@php
    // El `value` entra en el id: distingue a las casillas de un mismo array.
    $pieza = \Zygma\Ui\Support\Campo::de($attributes, 'zygma-checkbox', $id, $errors ?? null, distintivo: (string) $attributes->get('value'));
    $campoDelModelo = $pieza->nombre;
    $uid = $pieza->id;

    // Con `value` la casilla es una de varias sobre el mismo array: el error
    // es del grupo, y repetido bajo cada casilla sería una lista de avisos.
    $deUnaLista = $attributes->has('value');

    $errors ??= new \Illuminate\Support\ViewErrorBag;
    $conError = $pieza->error !== null;
    $pintaError = $conError && ! $deUnaLista;

    $rotulo = $slot->isNotEmpty() ? $slot : $label;

    $describe = trim(($description ? "$uid-description " : '').($pintaError ? "$uid-error" : ''));

    // `indeterminate` no es un atributo sino una propiedad del elemento, así
    // que Livewire no la lleva al pintar otra vez. El servidor pone o quita
    // `data-mixed` y un observador la copia a la propiedad.
    //
    // Copia también `checked`: una casilla «todos» la pinta el servidor, y en
    // cuanto alguien la pulsa el navegador deja de seguir el atributo. Sin
    // esto, desmarcar las filas una a una dejaba la palomita puesta.
    $sincroniza = "\$el.indeterminate = \$el.hasAttribute('data-mixed'); new MutationObserver(() => { \$el.indeterminate = \$el.hasAttribute('data-mixed'); \$el.checked = \$el.hasAttribute('checked') }).observe(\$el, { attributes: true, attributeFilter: ['data-mixed', 'checked'] })";

    $chico = $size === 'sm';
@endphp

@if ($cell)
    {{-- El input, invisible, cubre la caja: el clic lo cambia de forma nativa
         sin que tome el foco. Con el dedo se sale 14 px por lado, hasta los 44
         que pide un objetivo táctil, dentro del relleno del <td>. --}}
    <span {{ $attributes->only('class')->class('group/casilla relative inline-flex size-4 shrink-0 align-middle has-disabled:opacity-60') }}>
        <input
            type="checkbox"
            tabindex="-1"
            @if ($id) id="{{ $id }}" @endif
            {{ $attributes->except('class')->class('absolute inset-0 m-0 size-full cursor-pointer opacity-0 disabled:cursor-not-allowed pointer-coarse:-inset-3.5 pointer-coarse:size-auto') }}
            x-on:mousedown.prevent="$el.parentElement.closest('[tabindex]')?.focus()"
            @if ($conError) aria-invalid="true" @endif
        >
        <span
            aria-hidden="true"
            @class([
                'pointer-events-none flex size-4 items-center justify-center rounded border transition-colors duration-150',
                $conError ? 'border-danger' : 'border-content-subtle group-hover/casilla:border-content-muted',
                'group-has-checked/casilla:border-primary-500 group-has-checked/casilla:bg-primary-500',
            ])
        >
            <svg class="size-3 text-white opacity-0 transition-opacity duration-150 group-has-checked/casilla:opacity-100 dark:text-content-invert" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
        </span>
    </span>
@else
<div {{ $attributes->only('class') }}>
    <label
        for="{{ $uid }}"
        class="group/casilla inline-flex cursor-pointer items-start gap-2.5 has-disabled:cursor-not-allowed has-disabled:opacity-60"
    >
        <input
            type="checkbox"
            id="{{ $uid }}"
            {{ $attributes->except('class')->class('peer sr-only') }}
            @required($required)
            @if ($indeterminate !== null)
                x-data
                x-init="{{ $sincroniza }}"
                @if ($indeterminate) data-mixed @endif
            @endif
            @if ($describe !== '') aria-describedby="{{ $describe }}" @endif
            @if ($conError) aria-invalid="true" @endif
        >

        {{-- La caja. El tono de marca es selección, que es lo que dice una
             casilla marcada (D18). --}}
        <span
            aria-hidden="true"
            @class([
                'relative flex shrink-0 items-center justify-center border transition-colors duration-150',
                $chico ? 'size-4 rounded' : 'mt-0.5 size-[18px] rounded-[5px]',
                $conError ? 'border-danger' : 'border-content-subtle group-hover/casilla:border-content-muted',
                'group-has-[:checked,:indeterminate]/casilla:border-primary-500 group-has-[:checked,:indeterminate]/casilla:bg-primary-500',
                'group-has-focus-visible/casilla:ring-2 group-has-focus-visible/casilla:ring-primary-600 dark:group-has-focus-visible/casilla:ring-primary-500',
            ])
        >
            <svg class="size-3 text-white opacity-0 transition-opacity duration-150 group-has-[:checked:not(:indeterminate)]/casilla:opacity-100 dark:text-content-invert" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
            <svg class="absolute size-3 text-white opacity-0 transition-opacity duration-150 group-has-indeterminate/casilla:opacity-100 dark:text-content-invert" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round"><path d="M6 12h12"/></svg>
        </span>

        @if ($rotulo !== null && (string) $rotulo !== '')
            <span class="min-w-0">
                <span class="block text-sm leading-relaxed text-content [&_a]:text-primary-600 [&_a]:underline [&_a]:underline-offset-2 dark:[&_a]:text-primary-400">
                    {{ $rotulo }}

                    @if ($required)
                        <span class="text-danger" aria-hidden="true">*</span>
                        <span class="sr-only">{{ __('zygma-ui::checkbox.required') }}</span>
                    @endif
                </span>

                @if ($description)
                    <span id="{{ $uid }}-description" class="block text-xs leading-relaxed text-content-muted">{{ $description }}</span>
                @endif
            </span>
        @endif
    </label>

    @if ($pintaError)
        @error($campoDelModelo)
            <p id="{{ $uid }}-error" @class(['mt-1.5 text-xs text-danger', $chico ? 'ps-6.5' : 'ps-7'])>{{ $message }}</p>
        @enderror
    @endif
</div>
@endif
