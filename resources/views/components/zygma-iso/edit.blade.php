{{--
    Editar en una hoja: el cursor salta de la celda del centro a la de su
    derecha, sube una fila y vuelve. Entre celda y celda se levanta un poco.

    Decorativa, con `aria-hidden`: el nombre lo da quien la monta. Llena su
    caja sin deformarse; el tamaño se le da desde fuera. La hoja de estilos
    se importa desde la aplicación (ver x-zygma-iso en el README).
--}}
@props([
    // URL de una imagen, mejor cuadrada: va tendida en la cabecera de la hoja.
    'logo' => null,
])

@php
    $iso = new \Zygma\Ui\Support\Iso;
    [$cw, $fd, $g] = [$iso::ANCHO_CELDA, $iso::FONDO_FILA, $iso::GRUESO];

    $svg = $iso->hoja($logo, llena: true);

    [$a, $b, $alza] = [[$cw, 0], [$cw, -$fd], .35];
    $svg .= $iso->mueve('edit',
        $iso->plano($cw + .05, $iso->y(1) + .05, $cw - .1, $fd - .1, $g, 'zygma-iso-cursor').$iso->dato(1, 1, 'zygma-iso-brillo'),
        [
            'a' => $iso->paso(...$a),
            'b' => $iso->paso(...$b),
            'oa' => $iso->paso($a[0] / 2, $a[1] / 2, $alza),
            'ab' => $iso->paso(($a[0] + $b[0]) / 2, ($a[1] + $b[1]) / 2, $alza),
            'bo' => $iso->paso($b[0] / 2, $b[1] / 2, $alza),
        ],
    );
@endphp

<svg viewBox="{{ $iso->viewBox() }}" {{ $attributes->class('zygma-iso block overflow-visible') }} fill="none" aria-hidden="true" focusable="false">{!! $svg !!}</svg>
