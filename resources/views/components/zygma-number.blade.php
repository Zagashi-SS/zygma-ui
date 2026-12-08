{{--
    Un número en un formulario, ya decidido: entero, decimal o porcentaje. Es
    el campo de texto en modo número —<x-zygma-input :number="…">— con lo que
    cada clase pide puesto de antemano.

      · `integer` · 0 decimales y teclado de dígitos. Pagos, piezas, días.
      · `decimal` · 2 decimales, o los de `decimals`. Peso, tipo de cambio.
      · `percent` · 2 decimales y «%» al final. Lo que viaja es 12.5, no 0.125.

    El campo enseña «1,250.5» y lo que viaja por `wire:model` es el número, o
    null si queda vacío: nunca la cadena con comas. `min` y `max` recortan al
    salir del campo, y con `min` de 0 o más no se deja teclear el menos. Con
    `stepper`, botones de menos y más a los lados y el número al centro; las
    flechas del teclado hacen lo mismo. Para dinero, que se guarda en
    centavos, está `<x-zygma-input money>`.
--}}
@props([
    'kind' => 'integer',
    'decimals' => null,
])

@php
    $decimales = (int) ($decimals ?? ($kind === 'integer' ? 0 : 2));
    // La bolsa se reasigna aquí y no en la etiqueta: Blade solo reconoce
    // `{{ $attributes… }}` dentro de un componente, y con un ternario la
    // etiqueta salía tal cual, como texto.
    if ($kind === 'percent') {
        $attributes = $attributes->merge(['suffix' => '%']);
    }
@endphp

<x-zygma-input :number="$decimales" {{ $attributes }} />
