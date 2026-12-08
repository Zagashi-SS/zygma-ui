{{--
    El avance hacia un tope (DUI-81): en una barra, como la cuota de correos
    de un proveedor, o con `circle` en un anillo con la cifra al centro, como
    las cuotas pagadas de una compra a meses.

    El porcentaje llega ya calculado y se acota de 0 a 100: la barra no se
    sale de su riel aunque los enviados pasen la cuota. El umbral lo decide
    la aplicación, que sabe qué es «cerca del tope», y lo dice con `tone`.

    Es un `role="progressbar"` con su valor. Sin `aria-label` se llama
    «Progreso»: un lector de pantalla anuncia la cifra, pero no de qué. Lo
    que la rodea en la pantalla («Este mes») es el nombre que conviene, con
    `aria-label` o `aria-labelledby`.
--}}
@props([
    'percent' => 0,
    // `xs` 4 px, `sm` 6 y `md` 8 de alto en la barra; en el anillo, 36, 48 y 64 de lado.
    'size' => 'md',
    // Sin tono, el acento de la marca. success, warning, danger o info cuando la cifra significa algo.
    'tone' => null,
    'circle' => false,
])

@php
    $valor = max(0.0, min(100.0, (float) $percent));
    $cifra = (int) round($valor);

    // Clases enteras: Tailwind compila lo que ve escrito.
    $color = match ($tone) {
        'success' => ['bg-success', 'text-success'],
        'warning' => ['bg-warning', 'text-warning'],
        'danger' => ['bg-danger', 'text-danger'],
        'info' => ['bg-info', 'text-info'],
        default => ['bg-primary-600 dark:bg-primary-500', 'text-primary-600 dark:text-primary-500'],
    };

    $aria = $attributes->merge([
        'role' => 'progressbar',
        'aria-valuenow' => $cifra,
        'aria-valuemin' => 0,
        'aria-valuemax' => 100,
    ]);

    if (! $attributes->hasAny(['aria-label', 'aria-labelledby'])) {
        $aria = $aria->merge(['aria-label' => __('zygma-ui::progress.label')]);
    }
@endphp

@if ($circle)
    @php
        [$lado, $letra] = match ($size) {
            // En 36 px el hueco mide unos 26: «100 %» cabe en 9 px y apretada.
            'xs' => ['size-9', 'text-[9px] tracking-tighter'],
            'sm' => ['size-12', 'text-xs'],
            default => ['size-16', 'text-sm'],
        };
    @endphp

    {{-- `pathLength="100"` hace que el trazo mida 100 sea cual sea el radio:
         el porcentaje es el largo del trazo, sin calcular la circunferencia. --}}
    <div {{ $aria->class(['relative inline-grid shrink-0 place-items-center', $lado]) }}>
        <svg class="absolute inset-0 size-full -rotate-90" viewBox="0 0 36 36" aria-hidden="true">
            <circle cx="18" cy="18" r="15" fill="none" stroke-width="3.5" class="stroke-current text-line" />
            <circle cx="18" cy="18" r="15" fill="none" stroke-width="3.5" stroke-linecap="round" pathLength="100"
                    stroke-dasharray="{{ $valor }} 100" @class(['stroke-current transition-[stroke-dasharray] duration-500 ease-out motion-reduce:transition-none', $color[1], 'hidden' => $valor <= 0]) />
        </svg>
        <span @class(['relative font-semibold tabular-nums text-content', $letra])>{{ $cifra }}&#8239;%</span>
    </div>
@else
    @php
        $alto = match ($size) {
            'xs' => 'h-1',
            'sm' => 'h-1.5',
            default => 'h-2',
        };
    @endphp

    <div {{ $aria->class(['w-full overflow-hidden rounded-full bg-line', $alto]) }}>
        <div @class(['h-full rounded-full transition-[width] duration-500 ease-out motion-reduce:transition-none', $color[0]]) style="width: {{ $valor }}%"></div>
    </div>
@endif
