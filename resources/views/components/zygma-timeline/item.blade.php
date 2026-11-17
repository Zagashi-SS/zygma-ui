{{--
    Una entrada de la historia: el icono en el riel, quién la hizo, el verbo y
    cuándo. Lo que no cabe en una línea va en el slot `detail`, como una tarjeta
    debajo.

    El tono tiñe solo el icono: la frase se lee igual de seria en todas, y el
    color avisa de lo que pide atención (un rechazo, un correo que no llegó).
--}}
@props([
    'icon' => 'lucide-circle',
    // Los cuatro tonos de siempre. Sin tono, el icono va en gris: lo normal no se tiñe.
    'tone' => null,
    // Quién la hizo. Sin actor, la frase empieza por el verbo: «El corte se cerró».
    'actor' => null,
    'avatar' => null,
    // Cómo se lee el momento («hace 3 h», «2 oct · 09:42») y su valor exacto.
    'when' => null,
    'datetime' => null,
])

@php
    // Cadenas completas: Tailwind arma el CSS leyendo el código fuente.
    $color = match ($tone) {
        'success' => 'text-success',
        'warning' => 'text-warning',
        'danger' => 'text-danger',
        'info' => 'text-info',
        default => 'text-content-subtle',
    };
@endphp

<li {{ $attributes->class('group/entrada relative flex gap-3 pb-5 last:pb-0') }}>
    <span aria-hidden="true"
          class="absolute top-8 bottom-0 left-[0.9375rem] w-px bg-line group-last/entrada:hidden"></span>

    <span @class(['relative flex size-8 shrink-0 items-center justify-center rounded-full bg-panel-alt ring-1 ring-inset ring-line', $color])>
        @if (function_exists('svg'))
            {{ svg($icon, 'size-4', ['aria-hidden' => 'true']) }}
        @endif
    </span>

    <div class="min-w-0 flex-1 pt-1">
        <p class="flex flex-wrap items-center gap-x-1.5 gap-y-1 text-sm leading-6">
            @if ($actor)
                <x-zygma-avatar :label="$actor" :image="$avatar" size="xs" />
                <span class="font-medium text-content">{{ $actor }}</span>
            @endif
            <span class="text-content-muted">{{ $slot }}</span>
            @if ($when)
                <span class="text-content-subtle" aria-hidden="true">·</span>
                <time @if ($datetime) datetime="{{ $datetime }}" @endif class="text-content-subtle tabular-nums">{{ $when }}</time>
            @endif
        </p>

        @isset($detail)
            <div class="mt-2 rounded-lg border border-line bg-panel-alt px-3.5 py-2.5 text-sm text-content">
                {{ $detail }}
            </div>
        @endisset
    </div>
</li>
