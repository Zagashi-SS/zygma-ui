{{-- Cartulina. El monograma enorme en bajorrelieve asomando por la esquina,
     la persona al centro, la ficha al pie bajo una línea. El relieve son dos
     sombras opuestas: oscura arriba-izquierda, clara abajo-derecha. --}}
<p class="pointer-events-none absolute font-bold opacity-20" aria-hidden="true" style="right: {{ $s(-4) }}; top: {{ $s(-7) }}; font-size: {{ $s(52) }}; line-height: 1; letter-spacing: -0.06em; text-shadow: {{ $s(-0.25) }} {{ $s(-0.25) }} 0 rgb(0 0 0 / 0.6), {{ $s(0.25) }} {{ $s(0.25) }} 0 rgb(255 255 255 / 0.5);">{{ $monogram }}</p>

<div class="absolute inset-0 flex flex-col" style="padding: {{ $pad }};">
    <div class="flex min-w-0 items-center" style="gap: {{ $s(2.4) }};">
        @include('zygma-ui::parts.mark', ['size' => $s(6)])
        <span class="truncate font-medium" style="font-size: {{ $s(3.4) }};">{{ $brand }}</span>
    </div>

    <div class="flex flex-1 flex-col justify-center">
        @if ($tier)
            <p class="font-mono uppercase opacity-70" style="font-size: {{ $s(2.4) }}; letter-spacing: 0.18em;">{{ $tier }}</p>
        @endif
        @if ($name)
            <p class="truncate font-semibold" style="margin-top: {{ $s(1.2) }}; font-size: {{ $s(8.5) }}; letter-spacing: -0.02em; line-height: 1.05;">{{ $name }}</p>
        @endif
        @if ($role)
            <p class="truncate opacity-85" style="margin-top: {{ $s(1.2) }}; font-size: {{ $s(3.4) }};">{{ $role }}</p>
        @endif
    </div>

    <div class="flex items-end justify-between border-t border-current/30" style="padding-top: {{ $s(3) }}; gap: {{ $s(4) }};">
        <div class="flex min-w-0" style="gap: {{ $s(5) }};">
            @foreach ([[__('zygma-ui::pass.since'), $since], [__('zygma-ui::pass.no'), $id]] as [$label, $value])
                @if ($value)
                    @include('zygma-ui::parts.field', ['label' => $label, 'value' => $value, 'mono' => true])
                @endif
            @endforeach
        </div>
        @include('zygma-ui::parts.qr', ['size' => $s(15)])
    </div>
</div>
