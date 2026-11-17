{{-- Tarjeta de socio (DUI-3). El nivel es el protagonista: en grande y
     sesgado, como en las tarjetas de museo que dan un color por nivel. La
     marca arriba, y al pie la persona con su año de alta y el número de socio
     junto al QR. --}}
<div class="absolute inset-0 flex flex-col justify-between" style="padding: {{ $pad }};">
    <div class="flex items-center justify-between" style="gap: {{ $s(4) }};">
        <div class="flex min-w-0 items-center" style="gap: {{ $s(2.4) }};">
            @include('zygma-ui::parts.mark', ['size' => $s(6)])
            <span class="truncate font-medium" style="font-size: {{ $s(3.4) }};">{{ $brand }}</span>
        </div>
        @if ($caption)
            <span class="shrink-0 font-mono uppercase opacity-70" style="font-size: {{ $s(2.6) }}; letter-spacing: 0.18em;">{{ $caption }}</span>
        @endif
    </div>

    @if ($tier)
        <p class="zygma-pass-nivel line-clamp-2 origin-left -rotate-6 font-black uppercase italic" style="font-size: {{ $s(13) }}; letter-spacing: -0.02em; line-height: 0.92;">{{ $tier }}</p>
    @endif

    <div class="flex items-end justify-between" style="gap: {{ $s(4) }};">
        <div class="min-w-0">
            @if ($name)
                <p class="truncate font-semibold" style="font-size: {{ $s(5) }};">{{ $name }}</p>
            @endif
            @if ($since)
                <p class="truncate opacity-75" style="margin-top: {{ $s(0.8) }}; font-size: {{ $s(3) }};">{{ __('zygma-ui::pass.member_since', ['year' => $since]) }}</p>
            @endif
        </div>
        <div class="flex shrink-0 items-end" style="gap: {{ $s(3) }};">
            @if ($id)
                <span class="font-mono" style="font-size: {{ $s(4.2) }}; letter-spacing: 0.1em;">{{ $id }}</span>
            @endif
            @include('zygma-ui::parts.qr', ['size' => $s(15)])
        </div>
    </div>
</div>
