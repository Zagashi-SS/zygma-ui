{{-- Pase de abordar. Cuerpo a la izquierda con la ficha y el código de
     barras, talón a la derecha con el QR, separados por la perforación. En
     vertical, el talón va abajo. --}}
@php $seat = $id ? \Illuminate\Support\Str::afterLast(trim((string) $id), ' ') : null; @endphp
<div class="absolute inset-0 flex {{ $portrait ? 'flex-col' : 'flex-row' }}">
    <div class="flex min-w-0 flex-1 flex-col justify-between" style="padding: {{ $pad }};">
        <div class="flex min-w-0 items-center" style="gap: {{ $s(2.4) }};">
            @include('zygma-ui::parts.mark', ['size' => $s(6)])
            <span class="truncate font-mono font-medium uppercase" style="font-size: {{ $s(3.2) }}; letter-spacing: 0.16em;">{{ $brand }}</span>
        </div>

        @if ($name)
            <p class="truncate font-bold uppercase" style="font-size: {{ $s(8) }}; letter-spacing: 0.02em; line-height: 1;">{{ $name }}</p>
        @endif

        <div class="grid grid-cols-2" style="gap: {{ $s(1.8) }} {{ $s(5) }};">
            @foreach ([[__('zygma-ui::pass.role'), $role], [__('zygma-ui::pass.tier'), $tier], [__('zygma-ui::pass.seat'), $seat], [__('zygma-ui::pass.since'), $since]] as [$label, $value])
                @if ($value)
                    @include('zygma-ui::parts.field', ['label' => $label, 'value' => $value, 'mono' => true])
                @endif
            @endforeach
        </div>

        @if ($id)
            @include('zygma-ui::parts.barcode', ['value' => $id, 'height' => 6])
        @endif
    </div>

    <div class="flex shrink-0 flex-col items-end justify-between border-dashed border-current/40 {{ $portrait ? 'border-t' : 'border-l' }}" style="padding: {{ $pad }}; {{ $portrait ? 'height: 44cqw;' : 'width: 34cqw;' }}">
        @if ($caption)
            <span class="font-mono uppercase opacity-70" style="font-size: {{ $s(2.6) }}; letter-spacing: 0.18em;">{{ $caption }}</span>
        @endif
        @include('zygma-ui::parts.qr', ['size' => $portrait ? $s(20) : $s(26)])
        @if ($id)
            <span class="font-mono" style="font-size: {{ $s(3.2) }}; letter-spacing: 0.08em;">{{ $id }}</span>
        @endif
    </div>
</div>
