{{--
    Pase de miembro o de evento: la marca, un color y los datos de la persona,
    distribuidos según un estilo. Un estilo es una cara (dónde va cada dato y
    con qué peso) más un material (la textura):

      access    · metal cepillado, marca arriba y persona con QR al pie
      specimen  · holográfico, ficha con foto o monograma y banda MRZ
      aurora    · vidrio esmerilado, el nombre grande al centro
      ledger    · pase de abordar con talón perforado y código de barras
      forge     · tejido de carbono con marco y ficha técnica al pie
      mirror    · cromo líquido con la marca al centro
      press     · cartulina con el monograma en bajorrelieve
      noir      · vidrio ahumado sobre un halo de neón
      lanyard   · gafete de evento en lino: ranura del cordón, el nombre de
                  pila en grande y la banda del rol al pie (DUI-3)
      club      · tarjeta de socio en metal: el nivel en grande y sesgado

    Cada estilo va sobre un material de zygma-pass.css; metal y cromo son
    shaders WebGL (x-zygma-material) con fallback en CSS, el resto CSS puro. Misma geometría física que <x-zygma-card>. Los textos
    pequeños van en mono y mayúsculas, como en las tarjetas de referencia.
--}}

@props([
    'brand' => null,
    'logo' => null,
    'color' => '#1e293b',
    'style' => 'access',
    // landscape | portrait. Sin valor, la natural del estilo.
    'orientation' => null,
    'name' => null,
    'role' => null,
    'tier' => null,
    'since' => null,
    'id' => null,
    // Contenido del QR: un enlace, o el número de miembro.
    'qr' => null,
    // Quién emite (un dominio, normalmente). Sin valor, la marca.
    'issuer' => null,
    // Rótulo de la esquina superior derecha. Sin valor, el del estilo.
    'caption' => null,
    // Foto para specimen; sin ella va el monograma.
    'photo' => null,
    'contactless' => true,
    // El material, si no es el del estilo: metal, chrome, glass, holo,
    // carbon, paper, noir o linen. Así una cara se viste con la textura de otra,
    // como la marca al centro de mirror sobre el metal de access.
    'material' => null,
    // light | dark. Sin valor, se deduce de la luminancia del color si es
    // hex; con otro valor (`var()`, `oklch()`, un nombre) va claro.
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

    // Las caras se diseñaron en vertical; en horizontal el ancho es 1,59
    // veces mayor y las medidas se reducen para conservar el tamaño físico.
    $k = $portrait ? 1 : 0.7;
    $s = fn (float $v): string => round($v * $k, 2).'cqw';
    $pad = $s(8);

    // Un color que trae CSS de más vuelve al de siempre (DUI-2).
    $color = \Zygma\Ui\Support\Color::css($color) ?? '#1e293b';
    $light = ($tone ?? (\Zygma\Ui\Support\Color::wantsLightText((string) $color) ? 'light' : 'dark')) === 'light';

    $caption ??= in_array($style, ['access', 'specimen', 'aurora', 'ledger', 'forge', 'club'], true) ? __("zygma-ui::pass.captions.$style") : null;
    $issuer ??= $brand;

    // Con `role="img"` los hijos no se exponen: el nombre lleva todo lo que
    // pintan las caras, también lo que dice el QR.
    $nombre = implode(' · ', array_filter([
        $brand,
        $caption,
        $name,
        $role,
        $tier,
        filled($since) ? __('zygma-ui::pass.member_since', ['year' => $since]) : null,
        filled($id) ? __('zygma-ui::pass.no').' '.$id : null,
        $qr,
    ], 'filled'));

    // Cada estilo es una cara sobre un material; metal y cromo van en shader.
    $material = in_array($material, ['metal', 'chrome', 'glass', 'holo', 'carbon', 'paper', 'noir', 'linen'], true) ? $material : match ($style) {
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

    $qrSvg = \Zygma\Ui\Support\Pass::qr($qr);
    $monogram = \Zygma\Ui\Support\Pass::monogram($name);
    $mrz = \Zygma\Ui\Support\Pass::mrz($brand, $name, $id, $role, $since);
@endphp

<div {{ $attributes->merge(['class' => '@container w-full']) }}>
    <div
        class="zygma-pass zygma-pass-{{ $style }} zygma-mat-{{ $material }} {{ $light ? 'zygma-light text-white' : 'zygma-dark text-[#1c1b1a]' }} zygma-body relative isolate w-full select-none overflow-hidden"
        style="
            --zygma-color: {{ $color }};
            aspect-ratio: {{ $ratio }};
            border-radius: {{ $radius }}cqw;
            background-color: color-mix(in oklch, var(--zygma-color) 92%, black);
            box-shadow: 0 1.4cqw 3.2cqw -1.4cqw rgb(0 0 0 / 0.45), inset 0 0.15cqw 0 rgb(255 255 255 / 0.18);
            {{ $font ? "font-family: {$font};" : '' }}
        "
        @if ($nombre) role="img" aria-label="{{ $nombre }}" @endif
    >
        @include('zygma-ui::parts.material', ['shader' => $shader, 'seed' => crc32((string) ($brand.$id)) % 1000 / 100])

        @include('zygma-ui::components.zygma-pass.faces.'.$style)
    </div>
</div>
