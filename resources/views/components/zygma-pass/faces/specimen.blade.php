{{-- Holográfico. Ficha de identidad: la foto (o el monograma) con sus datos
     al lado, número y QR al pie, y una banda de lectura mecánica como la de
     un pasaporte. --}}
<div class="absolute inset-0 flex flex-col">
    <div class="flex min-h-0 flex-1 flex-col" style="padding: {{ $pad }};">
        <div class="flex items-center justify-between">
            <div class="flex min-w-0 items-center" style="gap: {{ $s(2.4) }};">
                @include('zygma-ui::parts.mark', ['size' => $s(6)])
                <span class="truncate font-mono font-medium uppercase" style="font-size: {{ $s(3.2) }}; letter-spacing: 0.16em;">{{ $brand }}</span>
            </div>
            @if ($caption)
                <span class="shrink-0 font-mono uppercase opacity-70" style="font-size: {{ $s(2.6) }}; letter-spacing: 0.18em;">{{ $caption }}</span>
            @endif
        </div>

        <div class="flex items-start" style="margin-top: {{ $s(6) }}; gap: {{ $s(5) }};">
            <div class="grid shrink-0 place-items-center overflow-hidden border border-current/25 bg-white/10" style="width: {{ $s(28) }}; height: {{ $s(36) }}; border-radius: {{ $s(2.4) }};">
                @if ($photo)
                    <img src="{{ $photo }}" alt="" class="size-full object-cover">
                @else
                    <span class="font-bold opacity-80" style="font-size: {{ $s(11) }}; letter-spacing: -0.02em;">{{ $monogram }}</span>
                @endif
            </div>
            <div class="grid min-w-0 flex-1" style="gap: {{ $s(2.2) }};">
                @foreach ([[__('zygma-ui::pass.name'), $name], [__('zygma-ui::pass.role'), $role], [__('zygma-ui::pass.status'), $tier], [__('zygma-ui::pass.since'), $since]] as [$label, $value])
                    @if ($value)
                        @include('zygma-ui::parts.field', ['label' => $label, 'value' => $value])
                    @endif
                @endforeach
            </div>
        </div>

        <div class="mt-auto flex items-end justify-between" style="gap: {{ $s(4) }};">
            @if ($id)
                @include('zygma-ui::parts.field', ['label' => __('zygma-ui::pass.member_no'), 'value' => $id, 'mono' => true, 'big' => true])
            @endif
            @include('zygma-ui::parts.qr', ['size' => $s(15)])
        </div>
    </div>

    <div class="shrink-0 overflow-hidden whitespace-nowrap bg-black/25 font-mono" style="padding: {{ $s(2.6) }} {{ $pad }}; font-size: {{ $s(3.1) }}; letter-spacing: 0.1em; line-height: 1.5;">
        <p>{{ $mrz[0] }}</p>
        <p>{{ $mrz[1] }}</p>
    </div>
</div>
