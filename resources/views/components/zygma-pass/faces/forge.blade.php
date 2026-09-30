{{-- Tejido de carbono. Un marco fino con remaches en las esquinas, la
     persona al centro y la ficha técnica al pie con el QR. --}}
<div class="pointer-events-none absolute border border-current/25" style="inset: {{ $s(4) }};" aria-hidden="true">
    @foreach (['left: -0.6cqw; top: -0.6cqw;', 'right: -0.6cqw; top: -0.6cqw;', 'left: -0.6cqw; bottom: -0.6cqw;', 'right: -0.6cqw; bottom: -0.6cqw;'] as $corner)
        <span class="absolute rotate-45 bg-current opacity-70" style="{{ $corner }} width: 1.2cqw; height: 1.2cqw;"></span>
    @endforeach
</div>

<div class="absolute inset-0 flex flex-col" style="padding: {{ $pad }};">
    <div class="flex items-center justify-between">
        <div class="flex min-w-0 items-center" style="gap: {{ $s(2.4) }};">
            @include('zygma-ui::parts.mark', ['size' => $s(6)])
            <span class="truncate font-mono font-medium uppercase" style="font-size: {{ $s(3.2) }}; letter-spacing: 0.16em;">{{ $brand }}</span>
        </div>
        @if ($caption)
            <span class="shrink-0 font-mono uppercase opacity-70" style="font-size: {{ $s(2.6) }}; letter-spacing: 0.18em;">{{ $caption }}</span>
        @endif
    </div>

    <div class="flex flex-1 flex-col justify-center">
        @if ($tier)
            <p class="font-mono uppercase opacity-70" style="font-size: {{ $s(2.4) }}; letter-spacing: 0.18em;">{{ $tier }}</p>
        @endif
        @if ($name)
            <p class="truncate font-bold uppercase" style="margin-top: {{ $s(1.2) }}; font-size: {{ $s(8.5) }}; letter-spacing: 0.02em; line-height: 1.05;">{{ $name }}</p>
        @endif
        @if ($role)
            <p class="truncate opacity-85" style="margin-top: {{ $s(1.6) }}; font-size: {{ $s(3.4) }};">{{ $role }}</p>
        @endif
    </div>

    <div class="flex items-end justify-between" style="gap: {{ $s(4) }};">
        <div class="grid min-w-0" style="gap: {{ $s(1.6) }};">
            @foreach ([[__('zygma-ui::pass.since'), $since], [__('zygma-ui::pass.member_no'), $id], [__('zygma-ui::pass.issued_by'), $issuer]] as [$label, $value])
                @if ($value)
                    @include('zygma-ui::parts.field', ['label' => $label, 'value' => $value, 'mono' => true])
                @endif
            @endforeach
        </div>
        @include('zygma-ui::parts.qr', ['size' => $s(17)])
    </div>
</div>
