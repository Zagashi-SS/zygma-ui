{{--
    Varias casillas sobre el mismo array, con su nombre y su error.

    Es un `fieldset` con `legend`: así el lector de pantalla anuncia «Permisos»
    al entrar en la primera casilla, cosa que un rótulo suelto encima no hace.
    Las casillas van en el slot, cada una con su `value` y el mismo
    `wire:model`, y no pintan su error: lo pinta el grupo, una vez.

    Se apilan; con `class="grid grid-cols-2"` o `flex-row flex-wrap` se
    reparten como haga falta.
--}}
@props([
    'label' => null,
    'hint' => null,
    // El nombre del dato, el mismo del `wire:model` de las casillas: es por
    // donde el grupo encuentra su error en la bolsa.
    'field' => null,
    'required' => false,
])

@php
    $errors ??= new \Illuminate\Support\ViewErrorBag;
@endphp

<fieldset class="min-w-0">
    @if ($label)
        <legend class="mb-2 text-sm font-medium text-content">
            {{ $label }}

            @if ($required)
                <span class="text-danger" aria-hidden="true">*</span>
                <span class="sr-only">{{ __('zygma-ui::checkbox.required') }}</span>
            @endif
        </legend>
    @endif

    <div {{ $attributes->class('flex flex-col gap-2.5') }}>
        {{ $slot }}
    </div>

    @if ($field)
        @error($field)
            <p class="mt-1.5 text-xs text-danger">{{ $message }}</p>
        @enderror
    @endif

    @if ($hint)
        <p class="mt-1.5 text-xs text-content-muted">{{ $hint }}</p>
    @endif
</fieldset>
