{{-- Cromo líquido. Poca información: emisor y número arriba en pequeño, la
     marca grande al centro, la persona al pie. Sin número, arriba va desde
     cuándo es miembro, y no se repite al pie. --}}
@php
    $arriba = $id ?? ($since ? __('zygma-ui::pass.member_since', ['year' => $since]) : null);
    $alPie = implode(' · ', array_filter([$role, $tier, $id ? $since : null]));
@endphp
<div class="absolute inset-0 flex flex-col justify-between" style="padding: {{ $pad }};">
    <div class="flex items-center justify-between font-mono opacity-80" style="font-size: {{ $s(4) }}; letter-spacing: 0.12em; gap: {{ $s(4) }};">
        <span class="truncate uppercase">{{ $issuer }}</span>
        @if ($arriba)
            <span class="shrink-0 uppercase">{{ $arriba }}</span>
        @endif
    </div>

    <div class="flex flex-1 items-center justify-center">
        @include('zygma-ui::parts.mark', ['size' => $s(34)])
    </div>

    <div class="flex items-end justify-between" style="gap: {{ $s(4) }};">
        <div class="min-w-0">
            @if ($name)
                <p class="truncate font-semibold" style="font-size: {{ $s(7) }}; letter-spacing: -0.01em; line-height: 1.1;">{{ $name }}</p>
            @endif
            @if ($alPie)
                <p class="truncate font-mono uppercase opacity-80" style="margin-top: {{ $s(1.4) }}; font-size: {{ $s(4.2) }}; letter-spacing: 0.12em;">{{ $alPie }}</p>
            @endif
        </div>
        @include('zygma-ui::parts.qr', ['size' => $s(12)])
    </div>
</div>
