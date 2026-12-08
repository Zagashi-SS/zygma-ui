{{--
    Tarjeta bancaria genérica: UN color de marca, el logo del banco y los datos
    que el usuario da. El resto lo deriva `color-mix()`, que es lo que hace que
    una lista de tarjetas de bancos distintos se lea como un sistema.

    La geometría es la de una tarjeta física, ISO/IEC 7810 ID-1: 85,60 ×
    53,98 mm, esquinas de 3,18 mm. Cada medida va en `cqw` —el 1 % del ancho
    del contenedor—, así que escala como un objeto: a 9 rem es una miniatura
    fiel y a 32 rem es la vista previa. El chip va en su zona de ISO 7816-2 y
    el número en las líneas de relieve de ISO 7811, aproximadas.

    El acabado por defecto es mate; `finish` la viste con cualquiera de los
    materiales del pase (metal, cromo, vidrio…). Sin logotipos de marca ni de
    red de pago: el logo es el que sube quien la usa y la red va como texto.
    Para tarjetas de miembro o de evento está <x-zygma-pass>.
--}}

@props([
    'bank' => null,
    'logo' => null,
    'color' => '#1e293b',
    'last4' => '0000',
    'holder' => null,
    'expires' => null,
    'orientation' => 'landscape',
    'chip' => true,
    'contactless' => true,
    // matte, o uno de los materiales: metal, chrome, glass, holo, carbon,
    // paper, noir. Metal y cromo son shaders WebGL con fallback en CSS.
    'finish' => 'matte',
    // light | dark. Sin valor, se deduce de la luminancia del color si es
    // hex; con otro valor (`var()`, `oklch()`, un nombre) va claro.
    'tone' => null,
    // Red de pago, como marca de texto: sin logotipos ajenos.
    'network' => null,
    // Familia tipográfica, para que la app que consume la temice.
    'font' => null,
])

@php
    $brand = $bank;
    // Un color que trae CSS de más vuelve al de siempre (DUI-2).
    $color = \Zygma\Ui\Support\Color::css($color) ?? '#1e293b';
    $light = ($tone ?? (\Zygma\Ui\Support\Color::wantsLightText((string) $color) ? 'light' : 'dark')) === 'light';

    $portrait = $orientation === 'portrait';
    $ratio = $portrait ? '0.6305' : '1.586';
    $radius = $portrait ? '5.9' : '3.72';
    $pad = $portrait ? 8 : 6.4;

    $geo = $portrait
        ? ['logo' => 10, 'nfc' => 7.5, 'chipL' => 9,    'chipT' => 34, 'chipW' => 21,   'chipH' => 19,   'numT' => 108, 'numS' => 6.2, 'expT' => 124, 'expS' => 4.6, 'holdT' => 138, 'holdS' => 5]
        : ['logo' => 7,  'nfc' => 5.5, 'chipL' => 13.7, 'chipT' => 22, 'chipW' => 14.5, 'chipH' => 12.9, 'numT' => 38,  'numS' => 5.6, 'expT' => 49,  'expS' => 3.2, 'holdT' => 54,  'holdS' => 3.6];

    $velo = $light
        ? 'linear-gradient(to top, rgb(0 0 0 / 0.42), transparent 55%)'
        : 'linear-gradient(to top, rgb(255 255 255 / 0.22), transparent 55%)';
    // Los degradados del chip, con un id por tarjeta para que no se resuelvan
    // contra los de otra. Sale de los datos y no del reloj, para que cada
    // render dé el mismo HTML. ponytail: dos tarjetas idénticas comparten id,
    // y solo estorba si la primera está oculta.
    $gid = 'zygma-chip-'.hash('crc32b', json_encode([$bank, $last4, $holder, $expires, $network]));

    // Con `role="img"` los hijos no se exponen: el nombre lleva todo lo que
    // se pinta, y sin nada que decir no hay imagen.
    $nombre = implode(' · ', array_filter([
        $bank,
        $network,
        filled($last4) ? "•••• {$last4}" : null,
        $holder,
        filled($expires) ? __('zygma-ui::card.valid_thru').' '.$expires : null,
    ], 'filled'));

    $material = in_array($finish, ['metal', 'chrome', 'glass', 'holo', 'carbon', 'paper', 'noir', 'linen'], true) ? $finish : null;
    $shader = in_array($material, ['metal', 'chrome'], true) ? $material : null;
@endphp

<div {{ $attributes->merge(['class' => '@container w-full']) }}>
    <div
        class="{{ $material ? "zygma-mat-{$material} " : '' }}{{ $light ? 'zygma-light text-white' : 'zygma-dark text-[#1c1b1a]' }} zygma-body relative isolate w-full select-none overflow-hidden"
        style="
            --zygma-color: {{ $color }};
            aspect-ratio: {{ $ratio }};
            border-radius: {{ $radius }}cqw;
            background-color: color-mix(in oklch, var(--zygma-color) 92%, black);
            {{ $material ? '' : "background-image: {$velo}, linear-gradient(165deg, rgb(255 255 255 / 0.10) 0%, transparent 45%);" }}
            box-shadow: 0 1.4cqw 3.2cqw -1.4cqw rgb(0 0 0 / 0.45), inset 0 0.15cqw 0 rgb(255 255 255 / 0.18);
            {{ $font ? "font-family: {$font};" : '' }}
        "
        @if ($nombre) role="img" aria-label="{{ $nombre }}" @endif
    >
        @if ($material)
            @include('zygma-ui::parts.material', ['shader' => $shader, 'seed' => crc32((string) ($bank.$last4)) % 1000 / 100])
        @endif

        <div class="absolute flex items-center" style="left: {{ $pad }}cqw; top: {{ $pad }}cqw; height: {{ $geo['logo'] }}cqw;">
            @if ($logo)
                <img src="{{ $logo }}" alt="" class="h-full object-contain object-left" style="max-width: 34cqw;">
            @else
                <span class="font-semibold tracking-wide" style="font-size: {{ $geo['logo'] * 0.6 }}cqw;">{{ $bank }}</span>
            @endif
        </div>

        @if ($contactless)
            <div class="absolute" style="right: {{ $pad }}cqw; top: {{ $pad }}cqw;">
                @include('zygma-ui::parts.nfc', ['size' => $geo['nfc'].'cqw'])
            </div>
        @endif

        @if ($chip)
            @include('zygma-ui::parts.chip', ['left' => $geo['chipL'].'cqw', 'top' => $geo['chipT'].'cqw', 'width' => $geo['chipW'].'cqw', 'height' => $geo['chipH'].'cqw'])
        @endif

        @if ($last4)
            <p class="absolute font-mono" style="left: {{ $pad }}cqw; top: {{ $geo['numT'] }}cqw; font-size: {{ $geo['numS'] }}cqw; letter-spacing: 0.14em; text-shadow: 0 0.18cqw 0 rgb(255 255 255 / 0.22), 0 -0.18cqw 0 rgb(0 0 0 / 0.35);">
                •••• •••• •••• {{ $last4 }}
            </p>
        @endif

        @if ($expires)
            <p class="absolute flex items-baseline font-mono" style="left: {{ $pad }}cqw; top: {{ $geo['expT'] }}cqw; font-size: {{ $geo['expS'] }}cqw; gap: 0.6em;">
                <span class="uppercase opacity-70" style="font-size: 0.62em; letter-spacing: 0.08em;">{{ __('zygma-ui::card.valid_thru') }}</span>
                <span>{{ $expires }}</span>
            </p>
        @endif

        @if ($holder)
            <p class="absolute truncate uppercase" style="left: {{ $pad }}cqw; top: {{ $geo['holdT'] }}cqw; max-width: calc(100% - {{ $pad * 2 + ($network ? 26 : 0) }}cqw); font-size: {{ $geo['holdS'] }}cqw; letter-spacing: 0.08em;">{{ $holder }}</p>
        @endif

        @if ($network)
            <span class="absolute font-black uppercase italic" style="right: {{ $pad }}cqw; bottom: {{ $pad * 0.85 }}cqw; font-size: {{ $portrait ? 7.5 : 5.4 }}cqw; letter-spacing: -0.04em; line-height: 1;">{{ $network }}</span>
        @endif
    </div>
</div>
