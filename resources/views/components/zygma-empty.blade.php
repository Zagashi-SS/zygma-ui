{{--
    El dibujo de un vacío, de 200×119, con lo que haga falta debajo.

    Distingue las dos causas de una lista vacía, que piden salidas distintas:
    `nothing` —todavía no hay nada— y `filter` —hay datos, pero el filtro no
    encontró ninguno—. Las dos hablan el mismo idioma: un escáner que lee y
    nada que se quede encendido.

    Dos dibujos. `stamps`, isométrico: una hoja donde cada registro es una
    huella de la marca; vacía, el escáner la recorre entera y sólo el lugar de
    hoy lleva la marca, tenue; filtrada, el escáner lee la fila entre corchetes
    y no tiene huellas. `days`, plano:
    el libro agrupado por día; vacío, el escáner lee días sin renglones;
    filtrado, lee el día entre corchetes.

    La marca de las huellas va por el slot `mark`: las formas de un dibujo de
    512×512, sin color, porque lo pone el componente. Sin slot, un sello
    genérico. El slot por defecto va debajo del dibujo, centrado: el título,
    el texto y las salidas.

    Todo el color sale de los tokens y se pone con `style`: `fill="var(…)"` no
    se resuelve en un atributo de presentación. Los ids llevan el `uid` de la
    instancia porque un `url(#id)` repetido toma el primero de la página.
--}}
@props([
    'cause' => 'nothing',
    'drawing' => 'stamps',
    // `sm`, 120×71: para dentro de un panel, como el de un desplegable.
    'size' => 'md',
])

@php
    $uid = 'zygma-empty-'.Str::random(6);
    $cause = in_array($cause, ['nothing', 'filter'], true) ? $cause : 'nothing';
    $drawing = in_array($drawing, ['stamps', 'days'], true) ? $drawing : 'stamps';
    $hayContenido = $slot->isNotEmpty();
    $chico = $size === 'sm';

    $tinta = 'var(--zygma-empty-tinta)';
    $trazo = 'var(--zygma-empty-trazo)';
    $marca = 'var(--ui-primary-500)';
    // Las opacidades pasan por la perilla del tema: en claro pesan más.
    $o = fn (float|string $n) => "calc(var(--zygma-empty-k) * $n)";

    // Cuándo pasa el escáner por `$x`: barre del 6% al 66% del periodo, en
    // lineal, entre `$desde` y `$hasta`.
    $cuando = fn (float $x, float $desde, float $hasta, float $p) => round((0.06 + 0.6 * ($x - $desde) / ($hasta - $desde)) * $p, 3);

    // Isométrico: x baja a la derecha, y baja a la izquierda, z sube. Todo se
    // pinta de atrás hacia delante, así que el orden del código es la oclusión.
    // La hoja llena la caja de 128×76: a menos escala las huellas no se leen.
    [$u, $grueso] = [14, 3];
    $P = fn (float $x, float $y, float $z = 0) => round(57.6 + ($x - $y) * 0.866 * $u, 2).','.round(12 + ($x + $y) * 0.5 * $u - $z, 2);
    $pts = fn (array $lista) => implode(' ', array_map(fn ($p) => $P(...$p), $lista));
    $rombo = fn (float $x, float $y, float $w, float $d, float $z = 0) => $pts([[$x, $y, $z], [$x + $w, $y, $z], [$x + $w, $y + $d, $z], [$x, $y + $d, $z]]);
    $prisma = fn (float $x, float $y, float $w, float $d, float $z, float $h, string $clase = '') => '<g class="zygma-empty-iso '.$clase.'">'
        .'<polygon class="zygma-empty-l" points="'.$pts([[$x, $y + $d, $z], [$x + $w, $y + $d, $z], [$x + $w, $y + $d, $z + $h], [$x, $y + $d, $z + $h]]).'" />'
        .'<polygon class="zygma-empty-r" points="'.$pts([[$x + $w, $y, $z], [$x + $w, $y + $d, $z], [$x + $w, $y + $d, $z + $h], [$x + $w, $y, $z + $h]]).'" />'
        .'<polygon class="zygma-empty-t" points="'.$rombo($x, $y, $w, $d, $z + $h).'" />'
        .'</g>';

    // El escáner es un plano vertical que avanza por x: un paso en x es esto en pantalla.
    $avance = fn (float $x) => 'translate('.round(.866 * $u * $x, 2).'px, '.round(.5 * $u * $x, 2).'px)';
    [$desde, $hasta, $p] = [.1, 4.45, 4.2];
    $escaner = fn (float $y0, float $y1) => '<g class="zygma-empty-barre" style="--desde: '.$avance($desde).'; --hasta: '.$avance($hasta).'; --quieto: '.$avance(2.3).'; --p: '.$p.'s">'
        .'<polygon points="'.$pts([[0, $y0, $grueso], [0, $y1, $grueso], [0, $y1, $grueso + 10], [0, $y0, $grueso + 10]]).'" style="fill: var(--ui-primary-500); fill-opacity: calc(var(--zygma-empty-k) * .14)" />'
        .'<polyline points="'.$pts([[0, $y0, $grueso], [0, $y1, $grueso]]).'" style="stroke: var(--ui-primary-500); stroke-width: 1.2" />'
        .'</g>';

    // La hoja: 4×3 lugares. Una huella es la marca tendida en el suelo de su
    // lugar, proyectada con una matriz.
    $lugar = fn (int $c, int $r) => [.25 + 1.05 * $c, .25 + 1.05 * $r];
    $huella = function (float $x, float $y, string $resto) use ($P, $u, $grueso, $uid) {
        [$ex, $ey] = explode(',', $P($x + .08, $y + .08, $grueso));
        $k = .74 * $u / 512;
        $m = implode(' ', array_map(fn ($n) => round($n, 5), [.866 * $k, .5 * $k, -.866 * $k, .5 * $k]));

        return "<use href=\"#{$uid}-marca\" transform=\"matrix($m $ex $ey)\" $resto />";
    };
@endphp

<div {{ $attributes->class(['zygma-empty', 'flex flex-col items-center text-center' => $hayContenido, $chico ? 'gap-2.5' : 'gap-4' => $hayContenido]) }} data-cause="{{ $cause }}">
    {{-- Con nombre: el desplegable la pone antes que su panel, que va al
         body, y así la de aquí no se repite dentro del panel. --}}
    @once('zygma-ui.empty-styles')
        <style>{!! app('zygma-ui.empty-styles') !!}</style>
    @endonce

    <svg viewBox="0 0 128 76" @if ($chico) width="120" height="71" @else width="200" height="119" @endif @class(['block shrink-0 overflow-visible', 'h-[71px] w-30' => $chico, 'h-[119px] w-50' => ! $chico]) fill="none" aria-hidden="true">
        @if ($drawing === 'stamps')
            <defs>
                <g id="{{ $uid }}-marca">
                    @if (isset($mark) && $mark->isNotEmpty())
                        {{ $mark }}
                    @else
                        <path fill-rule="evenodd" d="M20 256a236 236 0 1 0 472 0a236 236 0 1 0-472 0Zm66 0a170 170 0 1 0 340 0a170 170 0 1 0-340 0Zm74 0a96 96 0 1 0 192 0a96 96 0 1 0-192 0Z" />
                    @endif
                </g>
            </defs>

            {!! $prisma(0, 0, 4.55, 3.5, 0, $grueso) !!}
            <polygon points="{{ $rombo(0, 0, 4.55, 3.5, $grueso) }}" class="zygma-empty-suelo" />

            @if ($cause === 'nothing')
                {{-- La hoja en blanco. El escáner la recorre entera y ningún
                     lugar responde; el de hoy lleva la marca, tenue: ahí irá lo
                     primero. --}}
                @for ($c = 0; $c < 4; $c++)
                    @for ($r = 0; $r < 3; $r++)
                        @php
                            [$x, $y] = $lugar($c, $r);
                            $hoy = [$c, $r] === [2, 1];
                        @endphp
                        @if ($hoy)
                            {!! $huella($x, $y, 'style="fill: '.$marca.'; fill-opacity: '.$o(.22).'"') !!}
                        @endif
                        <polygon points="{{ $rombo($x, $y, .9, .9, $grueso) }}" class="zygma-empty-ping"
                            style="stroke: {{ $hoy ? $marca : $trazo }}; stroke-width: .7; stroke-dasharray: 1.5 1.5; stroke-linejoin: round; --s: {{ $hoy ? $marca : $trazo }}; --p: {{ $p }}s; --t: {{ $cuando($x + .45, $desde, $hasta, $p) }}s" />
                    @endfor
                @endfor
                {!! $escaner(.1, 3.4) !!}
            @else
                @for ($c = 0; $c < 4; $c++)
                    @for ($r = 0; $r < 3; $r++)
                        @php [$x, $y] = $lugar($c, $r); @endphp
                        @if ($r === 1)
                            <polygon points="{{ $rombo($x, $y, .9, .9, $grueso) }}" class="zygma-empty-ping"
                                style="stroke: {{ $trazo }}; stroke-width: .7; stroke-dasharray: 1.5 1.5; stroke-linejoin: round; --s: {{ $trazo }}; --p: {{ $p }}s; --t: {{ $cuando($x + .45, $desde, $hasta, $p) }}s" />
                        @else
                            {!! $huella($x, $y, 'style="fill: '.$tinta.'; fill-opacity: '.$o(round(.35 + crc32("sello-$c-$r") % 30 / 100, 2)).'"') !!}
                        @endif
                    @endfor
                @endfor
                @foreach ([[$desde, 1.15, 1, 1, 0, -3.6], [$hasta, 1.15, -1, 1, 6, 0], [$desde, 2.35, 1, -1, -6, 0], [$hasta, 2.35, -1, -1, 0, 3.6]] as [$x, $y, $sx, $sy, $dx, $dy])
                    <path d="M{{ $P($x + .4 * $sx, $y, $grueso) }} L{{ $P($x, $y, $grueso) }} L{{ $P($x, $y + .4 * $sy, $grueso) }}" class="zygma-empty-cerco"
                        style="stroke: {{ $marca }}; stroke-width: 1.5; stroke-linecap: round; stroke-linejoin: round; --dx: {{ $dx }}px; --dy: {{ $dy }}px; --p: {{ $p }}s" />
                @endforeach
                {!! $escaner(1.15, 2.35) !!}
            @endif
        @else
            {{-- El libro agrupado por día: la fecha en el margen, el filete de
                 la marca y dos renglones por día. El escáner baja en horizontal. --}}
            @php $grupos = [2, 27, 52]; @endphp
            <defs>
                <linearGradient id="{{ $uid }}-estela" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0" style="stop-color: {{ $marca }}; stop-opacity: 0" />
                    <stop offset="1" style="stop-color: {{ $marca }}; stop-opacity: .22" />
                </linearGradient>
            </defs>

            <line x1="22" y1="0" x2="22" y2="76" style="stroke: {{ $marca }}; stroke-opacity: {{ $o(.4) }}" />
            @foreach ([24.5, 49.5] as $y)
                <line x1="0" y1="{{ $y }}" x2="128" y2="{{ $y }}" style="stroke: {{ $trazo }}; stroke-opacity: {{ $o(.7) }}" />
            @endforeach

            @if ($cause === 'nothing')
                {{-- Tres días sin un renglón, hoy arriba. --}}
                @php [$desde, $hasta, $p] = [0, 76, 3.6]; @endphp
                @foreach ($grupos as $g => $top)
                    <rect x="6" y="{{ $top + 2 }}" width="10" height="3" rx="1.5"
                        style="fill: {{ $g === 0 ? $marca : $tinta }}; fill-opacity: {{ $o($g === 0 ? 1 : .4) }}" />
                    @foreach ([[$top + 4, 70], [$top + 12, 46]] as [$y, $largo])
                        <rect x="30" y="{{ $y }}" width="{{ $largo }}" height="4" rx="2" class="zygma-empty-ping"
                            style="stroke: {{ $trazo }}; stroke-dasharray: 2 2; --s: {{ $trazo }}; --p: {{ $p }}s; --t: {{ $cuando($y + 2, $desde, $hasta, $p) }}s" />
                    @endforeach
                @endforeach
                <g class="zygma-empty-barre" style="--desde: translateY({{ $desde }}px); --hasta: translateY({{ $hasta }}px); --quieto: translateY(36px); --p: {{ $p }}s">
                    <rect x="0" y="-10" width="128" height="10" style="fill: url(#{{ $uid }}-estela)" />
                    <line x1="0" y1="0" x2="128" y2="0" style="stroke: {{ $marca }}; stroke-opacity: {{ $o(.7) }}" />
                </g>
            @else
                {{-- Los días de alrededor escritos y el filtrado entre corchetes,
                     con sus renglones en hueco; el escáner sólo dentro. --}}
                @php
                    [$desde, $hasta, $p] = [27, 47, 2.8];
                    // Lo que sigue a cada renglón escrito. Cabe antes del corchete
                    // derecho (x = 124): más largo se salía de la caja y cargaba
                    // el dibujo a la derecha.
                    $escritos = [[14, 22], [0, 0], [10, 30]];
                @endphp
                <rect x="26" y="27" width="98" height="20" style="fill: {{ $marca }}; fill-opacity: {{ $o(.06) }}" />
                @foreach ($grupos as $g => $top)
                    <rect x="6" y="{{ $top + 2 }}" width="10" height="3" rx="1.5" style="fill: {{ $tinta }}; fill-opacity: {{ $o($g === 1 ? .7 : .4) }}" />
                    @foreach ([[$top + 4, 70], [$top + 12, 46]] as $r => [$y, $largo])
                        @if ($g === 1)
                            <rect x="30" y="{{ $y }}" width="{{ $largo }}" height="4" rx="2" class="zygma-empty-ping"
                                style="stroke: {{ $marca }}; stroke-opacity: {{ $o(.4) }}; stroke-dasharray: 2 2; --s: {{ $marca }}; --so: .4; --p: {{ $p }}s; --t: {{ $cuando($y + 2, $desde, $hasta, $p) }}s" />
                        @else
                            <rect x="30" y="{{ $y }}" width="{{ $largo }}" height="4" rx="2" style="fill: {{ $tinta }}; fill-opacity: {{ $o(.45) }}" />
                            @if ($escritos[$g][$r])
                                <rect x="{{ 35 + $largo }}" y="{{ $y }}" width="{{ $escritos[$g][$r] }}" height="4" rx="2" style="fill: {{ $tinta }}; fill-opacity: {{ $o(.25) }}" />
                            @endif
                        @endif
                    @endforeach
                @endforeach
                <g class="zygma-empty-barre" style="--desde: translateY({{ $desde }}px); --hasta: translateY({{ $hasta }}px); --quieto: translateY(38px); --p: {{ $p }}s">
                    <rect x="26" y="-8" width="98" height="8" style="fill: url(#{{ $uid }}-estela)" />
                    <line x1="26" y1="0" x2="124" y2="0" style="stroke: {{ $marca }}; stroke-opacity: {{ $o(.8) }}" />
                </g>
                <path d="M30 27 H26 V47 H30" style="stroke: {{ $marca }}; stroke-width: 1.5; stroke-linejoin: round" />
                <path d="M120 27 H124 V47 H120" style="stroke: {{ $marca }}; stroke-width: 1.5; stroke-linejoin: round" />
            @endif
        @endif
    </svg>

    {{ $slot }}
</div>
