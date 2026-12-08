{{--
    Distintivo de tono: un icono centrado en una caja teñida por lo que
    significa. Cuatro tonos con icono incrustado, o el SVG que llegue por el
    slot. `halo` y `pulse` subrayan; `light` mueve el origen del tinte;
    `effect` le da movimiento por dentro; `round` lo vuelve una medalla.

    El color sale de `currentColor`: el componente pone la clase de texto y
    la hoja deriva borde, tinte y halo. Contrato y trampas en la skill
    `zygma-ui-components`.
--}}
@props([
    'tone' => null,
    'size' => 'md',
    'halo' => false,
    'pulse' => false,
    // Sin `light`, la esquina superior izquierda; redondo, arriba al centro:
    // un círculo no tiene esquina y la luz de la esquina se leía torcida.
    'light' => null,
    // Redondo: un círculo con un segundo aro fino por dentro, como una
    // medalla. Para la cabecera de una sección o junto a un título.
    'round' => false,
    // beam, comet o lava: se excluyen entre sí, porque los tres pintan el
    // fondo. Con `prefers-reduced-motion` se quedan quietos.
    'effect' => null,
    // Con `label` es una imagen con nombre; sin él es decoración y se esconde
    // al lector de pantalla, porque el texto de al lado ya lo dice.
    'label' => null,
])

@php
    // Cadenas completas: Tailwind arma el CSS leyendo el código fuente, y
    // `text-{$tone}` no existiría. Sin tono no se pone ninguna: el neutro lo
    // da la hoja en la capa `components`, por debajo de las utilidades, para
    // que una clase del consumidor —`text-(--ui-primary-500)` en un azulejo
    // de marca— gane siempre.
    $color = match ($tone) {
        'danger' => 'text-danger',
        'warning' => 'text-warning',
        'info' => 'text-info',
        'success' => 'text-success',
        default => null,
    };

    $caja = match ($size) {
        'sm' => 'zygma-tile-sm size-8',
        'lg' => 'zygma-tile-lg size-14',
        default => 'zygma-tile-md size-9',
    }.' '.($round ? 'zygma-tile-round rounded-full' : match ($size) {
        'sm' => 'rounded-lg',
        'lg' => 'rounded-2xl',
        default => 'rounded-xl',
    });

    $light ??= $round ? 'top' : 'top-left';

    // De dónde sale la luz, en porcentaje de la caja. Sólo se escriben las
    // variables cuando no es la esquina superior izquierda, que ya la pone la
    // hoja.
    $luz = match ($light) {
        'center' => [50, 38],
        'top' => [50, 18],
        'bottom' => [50, 82],
        'left' => [18, 50],
        'right' => [82, 50],
        'top-right' => [78, 22],
        'bottom-left' => [22, 78],
        'bottom-right' => [78, 78],
        default => null,
    };

    // El relieve. En un tema oscuro el color ACLARA el punto donde nace la luz
    // y la caja se lee hacia fuera; en uno claro lo OSCURECE, una sombra
    // arriba se lee como un hueco y la caja parece abollada. Así que en claro
    // el color va al espejo de la luz —empujado hacia el borde, que es donde
    // cae la sombra de algo que sobresale— y el canto blanco al lado de la
    // luz. Qué tema es lo dice `--ui-relief`; aquí sólo se calculan los dos
    // puntos y de qué lado viene la luz (-1, 0, 1).
    $variables = [];

    if ($luz !== null) {
        $espejo = fn (int $v): float => max(0, min(100, round(50 + (50 - $v) * 1.4, 1)));

        $variables = [
            "--zygma-tile-x: {$luz[0]}%",
            "--zygma-tile-y: {$luz[1]}%",
            '--zygma-tile-mx: '.$espejo($luz[0]).'%',
            '--zygma-tile-my: '.$espejo($luz[1]).'%',
            '--zygma-tile-lx: '.($luz[0] <=> 50),
            // La del centro está un poco por encima: viene de arriba.
            '--zygma-tile-ly: '.($luz[1] <=> 50),
        ];
    }

    $movimiento = in_array($effect, ['beam', 'comet', 'lava'], true) ? "zygma-tile-{$effect}" : null;

    // El color y el movimiento van sin clave: pueden ser null, y PHP 8.5
    // depreca la clave null aunque la condición sea falsa (DUI-73).
    $clases = ['zygma-tile', $caja, ...array_filter([$color, $movimiento]), 'zygma-tile-halo' => $halo, 'zygma-tile-pulse' => $pulse];

    $trazo = 'viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" '
        .'stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"';
@endphp

@assets
<style>{!! app('zygma-ui.tile-styles') !!}</style>
@endassets

<span
    {{ $variables === [] ? $attributes->class($clases) : $attributes->class($clases)->style($variables) }}
    @if ($label) role="img" aria-label="{{ $label }}" @else aria-hidden="true" @endif
>
    @if ($slot->hasActualContent())
        {{ $slot }}
    @elseif ($tone === 'danger')
        <svg {!! $trazo !!}><circle cx="12" cy="12" r="10"/><line x1="12" x2="12" y1="8" y2="12"/><line x1="12" x2="12.01" y1="16" y2="16"/></svg>
    @elseif ($tone === 'warning')
        <svg {!! $trazo !!}><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>
    @elseif ($tone === 'info')
        <svg {!! $trazo !!}><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>
    @elseif ($tone === 'success')
        <svg {!! $trazo !!}><path d="M21.801 10A10 10 0 1 1 17 3.335"/><path d="m9 11 3 3L22 4"/></svg>
    @else
        <svg {!! $trazo !!}><circle cx="12" cy="12" r="10"/></svg>
    @endif
</span>