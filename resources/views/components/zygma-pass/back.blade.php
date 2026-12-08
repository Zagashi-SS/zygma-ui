{{--
    Reverso del pase: el mismo material que su estilo y la marca grande al
    centro, nada más. Es lo que se ve al girar en <x-zygma-scene>.
--}}

@props([
    'brand' => null,
    'logo' => null,
    'color' => '#1e293b',
    'style' => 'access',
    'orientation' => null,
    'tone' => null,
    'font' => null,
])

@php
    $styles = ['access', 'specimen', 'aurora', 'ledger', 'forge', 'mirror', 'press', 'noir', 'lanyard', 'club'];
    $style = in_array($style, $styles, true) ? $style : 'access';
    $orientation ??= in_array($style, ['ledger', 'noir', 'club'], true) ? 'landscape' : 'portrait';
    $portrait = $orientation === 'portrait';
    $ratio = $portrait ? '0.6305' : '1.586';
    $radius = $portrait ? '5.9' : '3.72';
    $k = $portrait ? 1 : 0.7;
    $s = fn (float $v): string => round($v * $k, 2).'cqw';
    // Un color que trae CSS de más vuelve al de siempre (DUI-2).
    $color = \Zygma\Ui\Support\Color::css($color) ?? '#1e293b';
    $light = ($tone ?? (\Zygma\Ui\Support\Color::wantsLightText((string) $color) ? 'light' : 'dark')) === 'light';
    $material = match ($style) {
        'access', 'ledger' => 'metal',
        'mirror' => 'chrome',
        'aurora' => 'glass',
        'specimen' => 'holo',
        'forge' => 'carbon',
        'press' => 'paper',
        'noir' => 'noir',
        'lanyard' => 'linen',
        'club' => 'metal',
    };
    $shader = in_array($material, ['metal', 'chrome'], true) ? $material : null;
@endphp

<div {{ $attributes->merge(['class' => '@container w-full']) }}>
    <div
        class="zygma-pass zygma-pass-{{ $style }} zygma-mat-{{ $material }} {{ $light ? 'zygma-light text-white' : 'zygma-dark text-[#1c1b1a]' }} relative isolate w-full select-none overflow-hidden"
        style="
            --zygma-color: {{ $color }};
            aspect-ratio: {{ $ratio }};
            border-radius: {{ $radius }}cqw;
            background-color: color-mix(in oklch, var(--zygma-color) 92%, black);
            box-shadow: 0 1.4cqw 3.2cqw -1.4cqw rgb(0 0 0 / 0.45), inset 0 0.15cqw 0 rgb(255 255 255 / 0.18);
            {{ $font ? "font-family: {$font};" : '' }}
        "
        @if (filled($brand)) role="img" aria-label="{{ $brand }}" @endif
    >
        @include('zygma-ui::parts.material', ['shader' => $shader, 'seed' => crc32((string) ($brand.'back')) % 1000 / 100])

        <div class="absolute inset-0 flex flex-col items-center justify-center" style="gap: {{ $s(4) }};">
            @include('zygma-ui::parts.mark', ['size' => $s(34)])
            @if ($brand)
                <span class="font-mono uppercase opacity-70" style="font-size: {{ $s(2.8) }}; letter-spacing: 0.18em;">{{ $brand }}</span>
            @endif
        </div>
    </div>
</div>
