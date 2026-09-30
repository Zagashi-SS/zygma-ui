{{-- Cromo líquido. Poca información: emisor y número arriba en pequeño, la
     marca grande al centro, la persona al pie. --}}
<div class="absolute inset-0 flex flex-col justify-between" style="padding: {{ $pad }};">
    <div class="flex items-center justify-between font-mono opacity-80" style="font-size: {{ $s(2.8) }}; letter-spacing: 0.14em; gap: {{ $s(4) }};">
        <span class="truncate uppercase">{{ $issuer }}</span>
        @if ($id)
            <span class="shrink-0">{{ $id }}</span>
        @endif
    </div>

    <div class="flex flex-1 items-center justify-center">
        @include('zygma-ui::parts.mark', ['size' => $s(34)])
    </div>

    <div class="flex items-end justify-between" style="gap: {{ $s(4) }};">
        <div class="min-w-0">
            @if ($name)
                <p class="truncate font-semibold" style="font-size: {{ $s(5) }};">{{ $name }}</p>
            @endif
            @if ($role || $tier || $since)
                <p class="truncate font-mono uppercase opacity-80" style="margin-top: {{ $s(0.8) }}; font-size: {{ $s(2.6) }}; letter-spacing: 0.14em;">{{ implode(' · ', array_filter([$role, $tier, $since])) }}</p>
            @endif
        </div>
        @include('zygma-ui::parts.qr', ['size' => $s(12)])
    </div>
</div>
