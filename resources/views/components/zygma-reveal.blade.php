@props([
    // La marca: una imagen con transparencia alrededor, de la que solo importa
    // el recorte. Sin ella el componente no pinta nada, porque la luz no
    // existe fuera de la marca.
    'shape' => null,
    /*
     * El revelado va en tres tonos, no en uno, porque el oro no es un color:
     * es el salto de un cuerpo oscuro a un filo pálido. El filo se lee contra
     * el cuerpo, no contra el papel, y por eso funciona en los dos temas.
     *
     * Medido sobre el render: un dorado plano sobre papel claro da 1.1:1
     * —invisible—, y el mismo dorado como filo sobre la brasa da 5.4:1. En
     * claro el oro se consigue moviendo el TONO hacia el ámbar (#8B3F03 es el
     * 700 girado 10° al oro, y sube de 3.9:1 a 4.8:1); en oscuro sí se puede
     * subir la luz, y ahí el filo llega hasta la rampa 50.
     *
     * No pases de un tono h≈80: más allá está el latón, que ya no es la marca.
     */
    'revealEdge' => '196,64,0',
    'reveal' => '255,175,82',
    'revealCore' => '255,245,238',
    'revealEdgeLight' => '139,63,3',
    'revealLight' => '146,80,11',
    'revealCoreLight' => '255,213,131',
    // Cuánto del alto ocupa la forma. Va en la mitad alta: el pie es del texto.
    'scale' => 0.52,
    // Qué parte del pie cede, de 0 a 1.
    'fade' => 0.42,
    // Lo que tarda la onda en cruzar, en milisegundos. Despacio a propósito:
    // esto es un fondo, y un fondo que reclama atención deja de serlo.
    'cycle' => 8000,
])

{{--
    Un brillo que recorre una marca.

    La marca está puesta siempre, en su tono apagado, y lo que se mueve es un
    brillo que la cruza y la enciende a su paso. Fuera del recorte no se pinta
    nada: el panel de detrás se ve tal cual y la pieza no se lee como un bloque
    aparte. Todo el recorrido sale de la caja de la marca, así que la luz nunca
    se va lejos de lo que tiene que enseñar.

    Con `prefers-reduced-motion` el brillo se detiene en el centro de la marca,
    que es donde más dice, en vez de desaparecer. La preferencia se escucha
    mientras la página vive.

    El canvas dice en `data-onda` si está `animando`, `quieto` o `sin-forma`.
--}}
@assets
    <script>{!! app('zygma-ui.reveal') !!}</script>
@endassets

<canvas
    {{ $attributes->merge(['class' => 'pointer-events-none absolute inset-0 h-full w-full']) }}
    data-zygma-reveal
    @if ($shape) data-forma="{{ $shape }}" @endif
    data-borde="{{ $revealEdge }}"
    data-revelado="{{ $reveal }}"
    data-nucleo="{{ $revealCore }}"
    data-borde-claro="{{ $revealEdgeLight }}"
    data-revelado-claro="{{ $revealLight }}"
    data-nucleo-claro="{{ $revealCoreLight }}"
    data-escala="{{ $scale }}"
    data-cede="{{ $fade }}"
    data-ciclo="{{ $cycle }}"
    aria-hidden="true"
></canvas>
