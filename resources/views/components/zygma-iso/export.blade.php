{{--
    Exportar de una hoja: sus filas se encienden una a una y de ella sube un
    archivo. Quieta, el archivo a medio subir sobre la hoja llena.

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
    $g = $iso::GRUESO;
    [$z, $sube] = [$g + .85, .6];

    $svg = $iso->hoja($logo, llena: true);

    foreach (range(0, $iso::FILAS - 1) as $r) {
        $svg .= $iso->mueve('export-row', $iso->fila($r, 'zygma-iso-brillo'), retraso: .12 * $r);
    }

    $svg .= $iso->mueve('export-file', $iso->archivo($z), [
        'posado' => $iso->paso(0, 0, $g - $z),
        'arriba' => $iso->paso(0, 0, $sube),
    ]);
@endphp

<svg viewBox="{{ $iso->viewBox() }}" {{ $attributes->class('zygma-iso block overflow-visible') }} fill="none" aria-hidden="true" focusable="false">{!! $svg !!}</svg>
