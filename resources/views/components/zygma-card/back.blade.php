{{--
    Reverso de la tarjeta bancaria: la banda magnética en su zona de ISO/IEC
    7811 (a 5,54 mm del borde, 12,7 mm de alto), con el degradado de marca en
    vez del negro, y la línea de quién la emite.
    Sin panel de firma ni CVV: no es una tarjeta real y no hay que fingirlo.
--}}

@props([
    'bank' => null,
    'color' => '#1e293b',
    'issuer' => null,
    'orientation' => 'landscape',
    'finish' => 'matte',
    // Fondo de la banda magnética. Por defecto el degradado naranja de
    // Zygma; `--zygma-stripe-angle` la orienta con la tarjeta.
    'stripe' => 'linear-gradient(var(--zygma-stripe-angle, 90deg), #c44000 0%, #e85002 48%, #ff8a3c 100%)',
    'tone' => null,
    'font' => null,
])

@php
    // Un color que trae CSS de más vuelve al de siempre (DUI-2).
    $color = \Zygma\Ui\Support\Color::css($color) ?? '#1e293b';
    $light = ($tone ?? (\Zygma\Ui\Support\Color::wantsLightText((string) $color) ? 'light' : 'dark')) === 'light';
    $portrait = $orientation === 'portrait';
    $ratio = $portrait ? '0.6305' : '1.586';
    $radius = $portrait ? '5.9' : '3.72';
    $pad = $portrait ? 8 : 6.4;
    // En vertical la banda corre a lo alto: mismas medidas sobre el lado largo.
    $zone = $portrait
        ? 'left: 10.3cqw; top: 0; width: 23.5cqw; height: 100%;'
        : 'left: 0; top: 6.5cqw; width: 100%; height: 14.8cqw;';
    $material = in_array($finish, ['metal', 'chrome', 'glass', 'holo', 'carbon', 'paper', 'noir', 'linen'], true) ? $finish : null;
    $shader = in_array($material, ['metal', 'chrome'], true) ? $material : null;
    $nombre = implode(' · ', array_filter([$bank, filled($issuer) ? __('zygma-ui::card.issued_by').' '.$issuer : null], 'filled'));
@endphp

<div {{ $attributes->merge(['class' => '@container w-full']) }}>
    <div
        class="{{ $material ? "zygma-mat-{$material} " : '' }}{{ $light ? 'zygma-light text-white' : 'zygma-dark text-[#1c1b1a]' }} relative isolate w-full select-none overflow-hidden"
        style="
            --zygma-color: {{ $color }};
            aspect-ratio: {{ $ratio }};
            border-radius: {{ $radius }}cqw;
            background-color: color-mix(in oklch, var(--zygma-color) 92%, black);
            {{ $material ? '' : 'background-image: linear-gradient(to top, rgb(0 0 0 / 0.35), transparent 55%), linear-gradient(165deg, rgb(255 255 255 / 0.08) 0%, transparent 45%);' }}
            box-shadow: 0 1.4cqw 3.2cqw -1.4cqw rgb(0 0 0 / 0.45), inset 0 0.15cqw 0 rgb(255 255 255 / 0.18);
            {{ $font ? "font-family: {$font};" : '' }}
        "
        @if ($nombre) role="img" aria-label="{{ $nombre }}" @endif
    >
        @if ($material)
            @include('zygma-ui::parts.material', ['shader' => $shader, 'seed' => crc32((string) ($bank.'back')) % 1000 / 100])
        @endif

        <div class="absolute" style="{{ $zone }} --zygma-stripe-angle: {{ $portrait ? '180deg' : '90deg' }}; background: {{ $stripe }}; box-shadow: inset 0 0.3cqw 0.6cqw rgb(0 0 0 / 0.25), inset 0 -0.3cqw 0.6cqw rgb(0 0 0 / 0.25);"></div>

        <div class="absolute flex items-end justify-between" style="left: {{ $pad }}cqw; right: {{ $pad }}cqw; bottom: {{ $pad }}cqw; gap: 4cqw;">
            @if ($bank)
                <span class="truncate font-semibold" style="font-size: {{ $portrait ? 4 : 3 }}cqw; letter-spacing: 0.02em;">{{ $bank }}</span>
            @endif
            @if ($issuer)
                <span class="truncate font-mono uppercase opacity-75" style="font-size: {{ $portrait ? 2.6 : 2 }}cqw; letter-spacing: 0.14em;">{{ __('zygma-ui::card.issued_by') }} {{ $issuer }}</span>
            @endif
        </div>
    </div>
</div>
