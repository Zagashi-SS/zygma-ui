{{-- Metal cepillado. Marca y rótulo arriba, todo el centro libre para que
     luzca el material, la persona y el QR al pie. --}}
<div class="absolute inset-0 flex flex-col justify-between" style="padding: {{ $pad }};">
    <div class="flex items-start justify-between">
        <div class="min-w-0">
            @include('zygma-ui::parts.mark', ['size' => $s(13)])
            @if ($brand)
                <p class="truncate font-semibold" style="margin-top: {{ $s(3) }}; font-size: {{ $s(6.4) }}; letter-spacing: -0.01em;">{{ $brand }}</p>
            @endif
            @if ($caption)
                <p class="font-mono uppercase opacity-75" style="margin-top: {{ $s(1) }}; font-size: {{ $s(2.6) }}; letter-spacing: 0.18em;">{{ $caption }}</p>
            @endif
        </div>
        @if ($contactless)
            @include('zygma-ui::parts.nfc', ['size' => $s(7)])
        @endif
    </div>

    <div class="flex items-end justify-between" style="gap: {{ $s(4) }};">
        <div class="min-w-0">
            @if ($tier)
                <p class="font-mono uppercase opacity-75" style="font-size: {{ $s(2.6) }}; letter-spacing: 0.18em;">{{ $tier }}</p>
            @endif
            @if ($name)
                <p class="truncate font-bold uppercase" style="margin-top: {{ $s(1) }}; font-size: {{ $s(5.6) }}; letter-spacing: 0.02em;">{{ $name }}</p>
            @endif
            @if ($role || $since)
                <p class="truncate font-mono uppercase opacity-75" style="margin-top: {{ $s(1.2) }}; font-size: {{ $s(2.6) }}; letter-spacing: 0.18em;">{{ implode(' ', array_filter([$role, $since])) }}</p>
            @endif
            @if ($id)
                <p class="font-mono" style="margin-top: {{ $s(2.4) }}; font-size: {{ $s(3.4) }}; letter-spacing: 0.08em;">{{ $id }}</p>
            @endif
        </div>
        @include('zygma-ui::parts.qr', ['size' => $s(22)])
    </div>
</div>
