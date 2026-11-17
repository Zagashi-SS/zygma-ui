{{--
    Capturar en una hoja, una fila por registro: dos filas ya puestas y la
    tercera, la nueva, en el aire. Se posa, las tres se van y vuelven a caer
    una a una.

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
    [$fd, $g] = [$iso::FONDO_FILA, $iso::GRUESO];
    $tira = fn (int $r, float $z, string $base): string => $iso->prisma(.1, $iso->y($r) + .1, $iso->ancho() - .2, $fd - .2, $z, .1, $base);
    [$alto, $cae] = [.55, 1.1];

    $svg = $iso->hoja($logo, llena: false);

    foreach ([0, 1] as $r) {
        $svg .= $iso->mueve("capture-$r", $tira($r, $g, 'ficha'), ['arriba' => $iso->paso(0, 0, $cae)]);
    }

    $svg .= $iso->mueve('capture-2', $tira(2, $g + $alto, 'acento'), [
        'posada' => $iso->paso(0, 0, -$alto),
        'arriba' => $iso->paso(0, 0, .5),
    ]);
@endphp

<svg viewBox="{{ $iso->viewBox() }}" {{ $attributes->class('zygma-iso block overflow-visible') }} fill="none" aria-hidden="true" focusable="false">{!! $svg !!}</svg>
