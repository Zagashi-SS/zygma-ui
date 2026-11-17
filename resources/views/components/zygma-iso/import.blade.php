{{--
    Importar a una hoja: un archivo baja, se hunde en la hoja vacía y sus
    filas se encienden una a una. Quieta, el archivo a medio bajar sobre la
    hoja vacía.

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

    $svg = $iso->hoja($logo, llena: false);

    foreach (range(0, $iso::FILAS - 1) as $r) {
        $svg .= $iso->mueve('import-row', $iso->fila($r, 'zygma-iso-brillo'), retraso: .15 * $r);
    }

    $svg .= $iso->mueve('import-file', $iso->archivo($z), [
        'posado' => $iso->paso(0, 0, $g - $z),
        'arriba' => $iso->paso(0, 0, $sube),
    ]);
@endphp

<svg viewBox="{{ $iso->viewBox() }}" {{ $attributes->class('zygma-iso block overflow-visible') }} fill="none" aria-hidden="true" focusable="false">{!! $svg !!}</svg>
