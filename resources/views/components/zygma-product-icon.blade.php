{{--
    La cara de un producto financiero: <x-zygma-product-icon>. Es al producto
    lo que el avatar a una persona: va delante de su nombre en una lista.

    Una tarjeta en miniatura, en el degradado del color de su institución, con
    el chip y la red de pago en la esquina. La red llega por el slot `badge`:
    el paquete no trae logotipos ajenos (lo mismo que <x-zygma-card>), así que
    Visa o Mastercard los pone la app. El slot hereda la tinta de la tarjeta
    (blanca sobre un color oscuro), así que un logotipo en `currentColor` se
    lee sobre cualquier institución.

    **El ahorro no lleva tarjeta.** Va en el mismo color, sin chip ni red, con
    la alcancía al centro en la tinta de la tarjeta: es de su institución, y
    se distingue de un vistazo de sus tarjetas.

    Es decorativo, como el avatar: el nombre va siempre al lado.
--}}
@props([
    // debit, credit o savings, o un enum respaldado con esos valores. Otro
    // valor pinta la tarjeta de débito.
    'type' => null,
    // El de la institución, en hexadecimal. Sin él, la tarjeta neutra.
    'color' => null,
    // sm 40px de ancho, md 56px: de alto, los 28px y 36px del avatar.
    'size' => 'sm',
])

@php
    // El enum de la app (ProductType en la app de origen) llega tal cual: sin
    // leer su valor, la comparación estricta lo pintaba siempre de débito.
    $type = $type instanceof \BackedEnum ? $type->value : $type;
    $tipo = in_array($type, ['debit', 'credit', 'savings'], true) ? $type : 'debit';
    $ahorro = $tipo === 'savings';
    // Va dentro de un `style`: un color con CSS de más se descarta (DUI-2).
    $color = \Zygma\Ui\Support\Color::css($color);

    $tintaClara = $color !== null && \Zygma\Ui\Support\Color::wantsLightText($color);
    $fondo = $color === null ? null
        : "background: linear-gradient(135deg, color-mix(in oklch, {$color} 72%, white), {$color} 50%, color-mix(in oklch, {$color} 70%, black)); color: "
            .($tintaClara ? '#fff' : 'rgb(0 0 0 / 0.8)').';';
@endphp

<span
    {{ $attributes->class([
        '@container relative inline-flex aspect-[1.586] shrink-0 items-center justify-center overflow-hidden shadow-sm ring-1 ring-black/10',
        $size === 'md' ? 'w-14 rounded-[5px]' : 'w-10 rounded-[4px]',
        'bg-panel-alt text-content-muted' => $fondo === null,
    ]) }}
    @if ($fondo) style="{{ $fondo }}" @endif
    data-product-icon="{{ $tipo }}"
    aria-hidden="true"
>
    @if ($ahorro)
        {{-- La alcancía de lucide (ISC), la misma del selector de Tipo. --}}
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
             class="size-[44cqw]" @if ($tintaClara) style="filter: drop-shadow(0 1px 1px rgb(0 0 0 / 0.35))" @endif>
            <path d="M11 17h3v2a1 1 0 0 0 1 1h2a1 1 0 0 0 1-1v-3a3.16 3.16 0 0 0 2-2h1a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1h-1a5 5 0 0 0-2-4V3a4 4 0 0 0-3.2 1.6l-.3.4H11a6 6 0 0 0-6 6v1a5 5 0 0 0 2 4v3a1 1 0 0 0 1 1h2a1 1 0 0 0 1-1z"/><path d="M16 10h.01"/><path d="M2 8v1a2 2 0 0 0 2 2h1"/>
        </svg>
    @else
        <span class="absolute top-[34%] left-[12%] h-[22%] w-[18%] rounded-[1px] bg-linear-to-br from-amber-200 to-amber-500"></span>
        @if (isset($badge) && $badge->hasActualContent())
            {{-- Una franja de 21cqw abajo a la derecha: el logotipo la llena
                 a lo alto, o se queda en una parte si es más ancho. --}}
            <span class="absolute right-[9%] bottom-[11%] flex h-[21cqw] items-end">{{ $badge }}</span>
        @endif
    @endif
</span>
