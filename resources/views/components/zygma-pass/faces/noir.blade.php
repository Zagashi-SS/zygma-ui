{{-- Vidrio ahumado. Marca arriba con el nivel a la derecha, el nombre grande
     al centro-izquierda, número y año al pie con el QR. --}}
<div class="absolute inset-0 flex flex-col" style="padding: {{ $pad }};">
    <div class="flex items-center justify-between">
        <div class="flex min-w-0 items-center" style="gap: {{ $s(2.4) }};">
            @include('zygma-ui::parts.mark', ['size' => $s(6)])
            <span class="truncate font-medium" style="font-size: {{ $s(3.4) }};">{{ $brand }}</span>
        </div>
        @if ($caption ?? $tier)
            <span class="shrink-0 font-mono uppercase opacity-80" style="font-size: {{ $s(2.6) }}; letter-spacing: 0.18em;">{{ $caption ?? $tier }}</span>
        @endif
    </div>

    <div class="flex flex-1 flex-col justify-center">
        @if ($name)
            <p class="truncate font-semibold" style="font-size: {{ $s(10) }}; letter-spacing: -0.025em; line-height: 1.05;">{{ $name }}</p>
        @endif
        @if ($role)
            <p class="truncate opacity-85" style="margin-top: {{ $s(1.2) }}; font-size: {{ $s(3.6) }};">{{ $role }}</p>
        @endif
    </div>

    <div class="flex items-end justify-between" style="gap: {{ $s(4) }};">
        <p class="flex min-w-0 items-baseline font-mono" style="gap: {{ $s(3) }};">
            @if ($id)
                <span style="font-size: {{ $s(3.4) }}; letter-spacing: 0.08em;">{{ $id }}</span>
            @endif
            @if ($since)
                <span class="uppercase opacity-70" style="font-size: {{ $s(2.6) }}; letter-spacing: 0.18em;">{{ __('zygma-ui::pass.since') }} {{ $since }}</span>
            @endif
        </p>
        @include('zygma-ui::parts.qr', ['size' => $s(16)])
    </div>
</div>
