{{-- Vidrio esmerilado. Marca pequeña y rótulo arriba, el nombre grande en el
     centro, número y QR al pie bajo una línea. --}}
<div class="absolute inset-0 flex flex-col" style="padding: {{ $pad }};">
    <div class="flex items-center justify-between">
        <div class="flex min-w-0 items-center" style="gap: {{ $s(2.4) }};">
            @include('zygma-ui::parts.mark', ['size' => $s(6)])
            <span class="truncate font-medium" style="font-size: {{ $s(3.4) }};">{{ $brand }}</span>
        </div>
        @if ($caption)
            <span class="shrink-0 font-mono uppercase opacity-70" style="font-size: {{ $s(2.6) }}; letter-spacing: 0.18em;">{{ $caption }}</span>
        @endif
    </div>

    <div class="flex flex-1 flex-col justify-center">
        @if ($name)
            <p class="truncate font-medium" style="font-size: {{ $s(11) }}; letter-spacing: -0.025em; line-height: 1.05;">{{ $name }}</p>
        @endif
        @if ($role || $since)
            <p class="truncate opacity-85" style="margin-top: {{ $s(1.4) }}; font-size: {{ $s(3.6) }};">{{ implode(' · ', array_filter([$role, $since])) }}</p>
        @endif
    </div>

    <div class="flex items-end justify-between border-t border-current/30" style="padding-top: {{ $s(3) }}; gap: {{ $s(4) }};">
        <div class="min-w-0">
            @if ($tier)
                <p class="font-mono uppercase opacity-70" style="font-size: {{ $s(2.4) }}; letter-spacing: 0.18em;">{{ $tier }}</p>
            @endif
            @if ($id)
                <p class="font-mono" style="margin-top: {{ $s(1) }}; font-size: {{ $s(3.4) }}; letter-spacing: 0.08em;">{{ $id }}</p>
            @endif
        </div>
        @include('zygma-ui::parts.qr', ['size' => $s(15)])
    </div>
</div>
