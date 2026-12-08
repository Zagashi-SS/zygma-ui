{{--
    Escenario 3D para una tarjeta o un pase: el anverso en el slot por
    defecto y el reverso en `back`. Flota, orbita sobre su eje vertical y
    tiene canto del color de la tarjeta. El fondo lo pone la página; el
    componente solo es el objeto.

    Los dos slots deben tener la misma proporción: el reverso se posa sobre
    el anverso y toma su tamaño.
--}}

@props([
    // El color de la tarjeta: de él sale el canto si no se da `edge`.
    'color' => '#1e293b',
    'edge' => null,
    // Orbita sola; flota sola. Ambas en pausa al pasar el puntero.
    'spin' => true,
    'float' => true,
    // Una vuelta completa, en segundos.
    'duration' => 22,
    // Cabeceo y ángulo de reposo cuando no orbita.
    'tilt' => '3deg',
    'angle' => '-8deg',
    // Grosor del canto: el real de una tarjeta es el 0,9 % de su ancho.
    'thickness' => '0.9cqw',
    // Radio de las esquinas: 3.72cqw en horizontal, 5.9cqw en vertical.
    'radius' => '3.72cqw',
])

@php
    $edge ??= "color-mix(in oklch, {$color} 72%, black)";
    // Cinco anillos repartidos entre las dos caras.
    $rings = [-0.5, -0.25, 0, 0.25, 0.5];
@endphp

@assets
    <style>{!! app('zygma-ui.scene') !!}</style>
@endassets

<div
    {{ $attributes->class(['@container zygma-scene', 'zygma-scene-spin' => $spin, 'zygma-scene-hover' => $float]) }}
    style="--zygma-scene-duration: {{ (float) $duration }}s; --zygma-scene-tilt: {{ $tilt }}; --zygma-scene-angle: {{ $angle }}; --zygma-scene-thickness: {{ $thickness }}; --zygma-scene-radius: {{ $radius }}; --zygma-scene-edge: {{ $edge }};"
>
    <div class="zygma-scene-float">
        <div class="zygma-scene-stage">
            @foreach ($rings as $z)
                <div class="zygma-scene-depth" style="--z: {{ $z }};" aria-hidden="true"></div>
            @endforeach

            <div class="zygma-scene-face zygma-scene-front">{{ $slot }}</div>

            @isset($back)
                <div class="zygma-scene-face zygma-scene-back">{{ $back }}</div>
            @endisset
        </div>
    </div>
</div>
