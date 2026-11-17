@props([
    // Los planetas, con la cara del combobox y del select:
    //   [['label' => 'BBVA', 'image' => '/logos/bbva.svg'], ['label' => 'Nu', 'color' => '#7b1fa2']]
    // Sin imagen, su color con la inicial; sin nada, la inicial sobre gris.
    'items' => [],
    // Los anillos: los planetas se reparten entre ellos, el primero el más
    // cercano al sol y el más rápido.
    'rings' => 2,
    // El radio del primer anillo y lo que crece cada uno.
    'radius' => '28cqw',
    'step' => '10cqw',
    // Lo que tarda el primer anillo en dar la vuelta, en segundos; cada uno
    // de fuera tarda más.
    'duration' => 30,
    // La inclinación de los anillos y su ladeo, que los pone en diagonal.
    'tilt' => '72deg',
    'lean' => '-14deg',
    // El ancho del sol, lo que va en el slot.
    'sun' => '22cqw',
    // El tamaño de cada planeta.
    'size' => '5.5cqw',
    'labels' => false,
    // Polvo en los anillos: puntos sueltos que giran con ellos.
    'dust' => 0,
    // Un halo que respira detrás del sol, del color que se dé.
    'glow' => null,
    'ratio' => '16 / 9',
])

@php
    $rings = max(1, (int) $rings);
    $porAnillo = array_fill(0, $rings, []);
    foreach (array_values($items) as $i => $item) {
        $porAnillo[$i % $rings][] = $item;
    }

    // El polvo sale de un hash y no del azar: el mismo en cada render, que es
    // lo que Livewire compara al repintar, y sin tocar la semilla global.
    $polvo = function (int $anillo, int $k): array {
        $h = crc32("{$anillo}:{$k}");

        return ['a' => $h % 3600 / 10, 'j' => ($h >> 12) % 41 / 10 - 2, 'o' => 0.08 + ($h >> 20) % 33 / 100];
    };
@endphp

{{--
    Un sistema solar: lo del slot es el sol, quieto y de frente, y los
    planetas giran en anillos inclinados alrededor. Pasan por detrás del sol
    en la mitad lejana del anillo y por delante en la cercana. Para el pase o
    el logo al centro y las instituciones alrededor.
--}}
@once('zygma-ui.orbit-styles')
    <style>{!! app('zygma-ui.orbit-styles') !!}</style>
@endonce

<div {{ $attributes->class(['@container w-full']) }}>
    <div
        @class(['zygma-orbit', 'zygma-orbit-glow' => $glow])
        style="--zygma-orbit-ratio: {{ $ratio }}; --zygma-orbit-tilt: {{ $tilt }}; --zygma-orbit-lean: {{ $lean }}; --zygma-orbit-sun: {{ $sun }}; --zygma-orbit-size: {{ $size }};{{ $glow ? " --zygma-orbit-light: {$glow};" : '' }}"
    >
        <div class="zygma-orbit-scene">
            <div class="zygma-orbit-sun">{{ $slot }}</div>

            @foreach ($porAnillo as $n => $planetas)
                @php
                    $r = "calc({$radius} + {$step} * {$n})";
                    $d = round($duration * (1 + 0.55 * $n), 2).'s';
                @endphp
                <div class="zygma-orbit-plane" style="--r: {{ $r }}; --d: {{ $d }};" aria-hidden="true">
                    <div class="zygma-orbit-path"></div>
                    <div class="zygma-orbit-spin">
                        @for ($k = 0; $k < (int) $dust; $k++)
                            @php($mota = $polvo($n, $k))
                            <i class="zygma-orbit-mote" style="--a: {{ $mota['a'] }}deg; --j: {{ $mota['j'] }}cqw; --o: {{ $mota['o'] }};"></i>
                        @endfor

                        @foreach ($planetas as $p => $item)
                            {{-- Repartidos a partes iguales, y cada anillo desfasado para
                                 que no salgan alineados. --}}
                            <div class="zygma-orbit-arm" style="--a: {{ round(360 / count($planetas) * $p + 37 * $n, 2) }}deg;">
                                <div class="zygma-orbit-planet">
                                    <span class="zygma-orbit-tip">{{ $item['label'] ?? '' }}</span>
                                    <span class="zygma-orbit-face" @if ($colorDelItem = \Zygma\Ui\Support\Color::css($item['color'] ?? null)) style="--c: {{ $colorDelItem }};" @endif>
                                        @isset($item['image'])
                                            <img src="{{ $item['image'] }}" alt="">
                                        @else
                                            {{ mb_strtoupper(mb_substr($item['label'] ?? '', 0, 1)) }}
                                        @endisset
                                    </span>
                                    @if ($labels)
                                        <span class="zygma-orbit-name">{{ $item['label'] ?? '' }}</span>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Lo que los planetas dicen, para quien no los ve girar. --}}
        <ul class="sr-only">
            @foreach ($items as $item)
                <li>{{ $item['label'] ?? '' }}</li>
            @endforeach
        </ul>
    </div>
</div>
