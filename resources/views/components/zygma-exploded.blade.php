@props([
    // Gira, se separa y vuelve, en bucle. Sin él, se queda en diagonal y
    // separada, que es lo que enseña; igual con movimiento reducido.
    'loop' => true,
    // El nombre de cada capa, junto a su canto.
    'labels' => true,
    // Un ciclo completo, en segundos.
    'duration' => 9,
    // La separación entre capas, sobre la normal de la tarjeta.
    'gap' => '9cqw',
    // El giro diagonal: cuánto se tumba y cuánto gira sobre sí.
    'tilt' => '56deg',
    'turn' => '-32deg',
    // El de la pieza: 3.72cqw en horizontal, 5.9cqw en vertical.
    'radius' => '3.72cqw',
])

@php
    // De abajo arriba, la anatomía que comparten la tarjeta y el pase.
    $capas = ['base', 'material', 'veil', 'edge', 'engraving'];
@endphp

{{--
    Una tarjeta o un pase en despiece: la pieza va en el slot y se pinta una
    vez por capa. Cada copia conserva solo la suya —el cuerpo, el material,
    el velo, la luz del borde y lo grabado— y, juntas, suman la pieza tal
    cual. El escenario gira en diagonal y las copias se separan.

    Solo la copia del material arranca Alpine: es la que lleva el shader del
    metal y del cromo, y cinco contextos WebGL por tarjeta agotan el
    navegador. Solo la primera se anuncia: las demás repiten la misma pieza.
--}}
@once('zygma-ui.exploded-styles')
    <style>{!! app('zygma-ui.exploded-styles') !!}</style>
@endonce

<div {{ $attributes->class(['@container w-full']) }}>
    <div
        @class(['zygma-ex', 'zygma-ex-still' => ! $loop])
        style="--zygma-ex-duration: {{ (float) $duration }}s; --zygma-ex-gap: {{ $gap }}; --zygma-ex-tilt: {{ $tilt }}; --zygma-ex-turn: {{ $turn }}; --zygma-ex-radius: {{ $radius }};"
    >
        <div class="zygma-ex-stage">
            @foreach ($capas as $i => $capa)
                <div class="zygma-ex-layer zygma-ex-{{ $capa }}" style="--i: {{ $i }};" @if ($i > 0) aria-hidden="true" @endif>
                    <div class="zygma-ex-copy" @unless ($capa === 'material') x-ignore @endunless>{{ $slot }}</div>
                    @if ($labels)
                        <span class="zygma-ex-label" aria-hidden="true">{{ __("zygma-ui::exploded.layers.$capa") }}</span>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
</div>
