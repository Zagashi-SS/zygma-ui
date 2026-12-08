{{--
    La ilustración de cabecera de una importación: una hoja de cálculo en
    isométrico de la que se levanta una fila y cae como ficha sobre una pila.
    Cada renglón del archivo se vuelve un registro.

    Decorativa: va con `aria-hidden`, y en celular la esconde quien la monta.
    Usa el sistema del dibujo `stamps` de x-zygma-empty (x baja a la derecha,
    y baja a la izquierda, z sube), así que se siente de la misma familia.

    Un solo movimiento —la ficha que viaja— y quieto con
    `prefers-reduced-motion`, a mitad del viaje. El acento entra por `color`;
    los neutros salen de los tokens `--ui-*` y se ajustan con `--ui-relief`.
    Todas las líneas miden 1px en pantalla.

    El dibujo llena su caja sin deformarse (`meet`): ancho y alto se le dan
    desde fuera. El `viewBox` sale de los puntos que se pintan.
--}}
@props([
    // Cualquier color CSS: un hex, `var(--ui-primary-500)`…
    'color' => 'var(--ui-primary-500)',
    // URL de una imagen, mejor cuadrada: va tendida sobre la ficha nueva en
    // lugar del disco del acento. Lleva su propio color, el componente no lo
    // toca.
    'logo' => null,
])

@php
    // Isométrico con el origen en 0,0: la caja se ajusta sola al final.
    $u = 18;
    $caja = [INF, INF, -INF, -INF];
    $P = function (float $x, float $y, float $z = 0) use (&$caja, $u): string {
        $sx = round(($x - $y) * .866 * $u, 2);
        $sy = round(($x + $y) * .5 * $u - $z * $u, 2);
        $caja = [min($caja[0], $sx), min($caja[1], $sy), max($caja[2], $sx), max($caja[3], $sy)];

        return "$sx,$sy";
    };
    $pts = fn (array $lista): string => implode(' ', array_map(fn (array $p): string => $P(...$p), $lista));
    $rombo = fn (float $x, float $y, float $w, float $d, float $z = 0): string => $pts([[$x, $y, $z], [$x + $w, $y, $z], [$x + $w, $y + $d, $z], [$x, $y + $d, $z]]);
    $plano = fn (float $x, float $y, float $w, float $d, float $z, string $estilo): string => '<polygon points="'.$rombo($x, $y, $w, $d, $z).'" style="'.$estilo.'" />';
    $linea = fn (array $a, array $b): string => 'M'.$P(...$a).' L'.$P(...$b);

    // Un prisma pinta sus tres caras visibles desde un solo color, `--b`.
    $prisma = fn (float $x, float $y, float $w, float $d, float $z, float $h, string $base): string => '<g class="zygma-sheet-iso" style="--b: '.$base.'">'
        .'<polygon class="zygma-sheet-l" points="'.$pts([[$x, $y + $d, $z], [$x + $w, $y + $d, $z], [$x + $w, $y + $d, $z + $h], [$x, $y + $d, $z + $h]]).'" />'
        .'<polygon class="zygma-sheet-r" points="'.$pts([[$x + $w, $y, $z], [$x + $w, $y + $d, $z], [$x + $w, $y + $d, $z + $h], [$x + $w, $y, $z + $h]]).'" />'
        .'<polygon class="zygma-sheet-t" points="'.$rombo($x, $y, $w, $d, $z + $h).'" />'
        .'</g>';

    // Un disco tendido en el plano z.
    $disco = fn (float $cx, float $cy, float $r, float $z, string $estilo): string => '<polygon points="'
        .$pts(array_map(fn (int $i): array => [$cx + $r * cos($i * M_PI / 12), $cy + $r * sin($i * M_PI / 12), $z], range(0, 23)))
        .'" style="'.$estilo.'" />';

    // El logo tendido en el plano z: un cuadrado de lado `$lado` que empieza
    // en x, y, proyectado con una matriz, como las huellas de x-zygma-empty.
    $tendido = function (string $url, float $x, float $y, float $lado, float $z) use ($P, $u): string {
        [$ex, $ey] = explode(',', $P($x, $y, $z));
        $k = $lado * $u / 512;
        $m = implode(' ', array_map(fn (float $n): float => round($n, 5), [.866 * $k, .5 * $k, -.866 * $k, .5 * $k]));

        return '<image href="'.e($url).'" width="512" height="512" transform="matrix('.$m.' '.$ex.' '.$ey.')" />';
    };

    $tinta = fn (float $o): string => "fill: var(--zygma-sheet-tinta); fill-opacity: calc(var(--zygma-sheet-k) * $o)";
    $acento = fn (float $o): string => "fill: var(--zygma-sheet-acento); fill-opacity: $o";

    // Lo escrito en una celda: una barra de largo fijo por celda, para que el
    // dibujo no cambie entre peticiones.
    $largo = fn (string $semilla, float $max): float => round($max * (.45 + crc32($semilla) % 50 / 100), 2);

    // La hoja: nombre, banco, CLABE. La fila 0 es la cabecera; la marcada,
    // la que se levanta.
    $columnas = [2.1, 1.4, 2.5];
    [$filas, $fondo, $grueso, $marcada] = [6, .7, .2, 3];
    $ancho = array_sum($columnas);

    $svg = $prisma(0, 0, $ancho, $filas * $fondo, 0, $grueso, 'var(--zygma-sheet-hoja)');
    $svg .= $plano(0, 0, $ancho, $fondo, $grueso, $tinta(.12));
    $svg .= $plano(0, $marcada * $fondo, $ancho, $fondo, $grueso, $acento(.16));

    $reja = [];
    for ($r = 1; $r < $filas; $r++) {
        $reja[] = $linea([0, $r * $fondo, $grueso], [$ancho, $r * $fondo, $grueso]);
    }
    $cx = 0;
    foreach (array_slice($columnas, 0, -1) as $w) {
        $cx += $w;
        $reja[] = $linea([$cx, 0, $grueso], [$cx, $filas * $fondo, $grueso]);
    }
    $svg .= '<path class="zygma-sheet-reja" d="'.implode(' ', $reja).'" />';

    for ($r = 0; $r < $filas; $r++) {
        $cx = 0;
        foreach ($columnas as $c => $w) {
            if ($r !== $marcada) {
                $svg .= $plano($cx + .2, $r * $fondo + .25, $largo("$c-$r", $w - .4), .2, $grueso, $tinta($r === 0 ? .55 : .32));
            }
            $cx += $w;
        }
    }
    $svg .= $plano(.2, $marcada * $fondo + .25, $ancho - .4, .2, $grueso, $acento(.7));

    // La ficha: la cara del registro —el disco del acento o el logo—, su
    // nombre y su CLABE.
    [$fw, $fd, $fh] = [3, 1.9, .14];
    $ficha = function (float $x, float $y, float $z, bool $nueva) use ($fw, $fd, $fh, $prisma, $disco, $plano, $tendido, $tinta, $acento, $logo): string {
        $arriba = $z + $fh;
        $cara = match (true) {
            $nueva && filled($logo) => $tendido($logo, $x + .22, $y + .32, 1.25, $arriba),
            $nueva => $disco($x + .6, $y + $fd / 2, .36, $arriba, $acento(.85)),
            default => $disco($x + .6, $y + $fd / 2, .36, $arriba, $tinta(.3)),
        };
        $texto = filled($logo) ? 1.55 : 1.2;

        return $prisma($x, $y, $fw, $fd, $z, $fh, 'var(--zygma-sheet-ficha)')
            .$cara
            .$plano($x + $texto, $y + .5, 2.6 - $texto + .2, .24, $arriba, $nueva ? $acento(.7) : $tinta(.5))
            .$plano($x + $texto, $y + 1.1, 2.7 - $texto + .2, .18, $arriba, $tinta(.3));
    };

    [$px, $py] = [$ancho + 1.6, -.7];
    for ($i = 0; $i < 4; $i++) {
        $svg .= $ficha($px, $py, $i * .24, false);
    }

    // La ficha nueva se dibuja donde termina, encima de la pila, y la
    // animación la trae desde la fila marcada.
    $zf = 4 * .24;
    $desde = [($ancho - $fw) / 2 - $px, $marcada * $fondo + ($fondo - $fd) / 2 - $py, $grueso - $zf];
    $P($desde[0] + $px, $desde[1] + $py, $grueso + 1.4);
    $mueve = fn (float $dx, float $dy, float $dz = 0): string => 'translate('.round(($dx - $dy) * .866 * $u, 2).'px, '.round((($dx + $dy) * .5 - $dz) * $u, 2).'px)';
    $svg .= '<g class="zygma-sheet-vuela" style="'
        .'--de: '.$mueve(...$desde).'; '
        .'--alza: '.$mueve($desde[0], $desde[1], $desde[2] + 1.1).'; '
        .'--sobre: '.$mueve(0, 0, 1).'; '
        .'--quieto: '.$mueve($desde[0] * .45, $desde[1] * .45, 1.25).'">'
        .$ficha($px, $py, $zf, true)
        .'</g>';

    $pad = 6;
    $viewBox = implode(' ', [$caja[0] - $pad, $caja[1] - $pad, round($caja[2] - $caja[0] + 2 * $pad, 2), round($caja[3] - $caja[1] + 2 * $pad, 2)]);
@endphp

{{-- El acento va dentro de un `style`: un color con CSS de más se descarta
     y queda el de siempre (DUI-2, DUI-67). --}}
<div {{ $attributes->class('zygma-sheet')->merge(['style' => '--zygma-sheet-acento: '.(\Zygma\Ui\Support\Color::css($color) ?? 'var(--ui-primary-500)')]) }} aria-hidden="true">
    @assets
        <style>{!! app('zygma-ui.sheet-styles') !!}</style>
    @endassets

    <svg viewBox="{{ $viewBox }}" class="block size-full" fill="none">{!! $svg !!}</svg>
</div>
