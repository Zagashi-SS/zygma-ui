@props([
    // De dónde sale la forma. Se lee por opacidad y no por color: el archivo va
    // en negro sólido con transparencia alrededor, y el color lo pone la trama.
    // Sin silueta queda una malla lisa, que sigue siendo fondo de marca.
    'silhouette' => null,
    'color' => '#E85002',
    // Sobre papel claro los puntos van en el neutro oscuro y no en el naranja:
    // a la opacidad que pide un fondo, el naranja se lava contra el papel y la
    // silueta deja de leerse. El acento vuelve con la onda —`accent`—, que es
    // cuando hay algo que señalar.
    'colorLight' => '#1C1B1A',
    'accent' => '#E85002',
    // La separación entre puntos manda sobre el dibujo: nada por debajo de dos
    // pasos sobrevive —ni contornos, ni interiores, ni líneas finas—.
    //
    // 9 y no 13, que era lo que venía de la aplicación: comparados los dos
    // sobre papel claro, con 13 la silueta se adivina y con 9 se lee. Por
    // debajo de 8 la malla deja de parecer una trama y empieza a parecer una
    // imagen, que es otra cosa.
    'step' => 9,
    // Cuánto ocupa la silueta respecto al lado corto. Por encima de 1 se sale
    // por los lados, que es lo que se quiere cuando la trama es fondo y lo que
    // NO se quiere en un panel estrecho: a 1.15 sobre 504px de ancho, el
    // dibujo salía de 580 y se recortaba.
    'scale' => 1,
    // Qué parte del pie cede, de 0 a 1. Ahí abajo suele ir texto, y una
    // silueta que llegue al borde compite con lo que hay que leer.
    'fade' => 0,
    // Cómo se mueve la luz: `anillo` se expande desde un punto, `barrido`
    // cruza el lienzo de lado a lado. Lo decide la silueta, no el gusto: una
    // forma compacta se enciende entera con el anillo, y una hecha de trozos
    // separados —barras, dígitos, una fila de cuentas— se lee cuando se
    // encienden en orden, que es lo que hace el barrido.
    'wave' => 'anillo',
])

{{--
    Malla de puntos que dibuja una silueta, con una onda que la recorre.

    No es un patrón decorativo: cada punto toma su peso del canal alfa de la
    imagen, así que la forma aparece en la trama y el panel se convierte en la
    marca resuelta en puntos.

    Con `prefers-reduced-motion` la onda no corre y queda la trama fija, que ya
    dice lo que tiene que decir. La preferencia se escucha mientras la página
    vive: quien la quite ve la animación sin recargar.

    Una onda se puede pedir desde fuera, y nace donde se pulsó:

        window.dispatchEvent(new CustomEvent('zygma-matrix-wave', {
            detail: { x: evento.clientX, y: evento.clientY },
        }));

    El canvas dice en `data-trama` si está `animando`, `quieto` o
    `sin-silueta`. Es lo que permite saber por qué no se mueve sin abrir el
    depurador.
--}}
@assets
    <script>{!! app('zygma-ui.matrix') !!}</script>
@endassets

<canvas
    {{ $attributes->merge(['class' => 'pointer-events-none absolute inset-0 h-full w-full']) }}
    data-zygma-matrix
    @if ($silhouette) data-silueta="{{ $silhouette }}" @endif
    data-color="{{ $color }}"
    data-color-claro="{{ $colorLight }}"
    data-color-cresta="{{ $accent }}"
    data-paso="{{ $step }}"
    data-escala="{{ $scale }}"
    data-cede="{{ $fade }}"
    data-modo="{{ $wave }}"
    aria-hidden="true"
></canvas>
