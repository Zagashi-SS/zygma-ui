{{-- Gafete de evento (DUI-3). Arriba la ranura del cordón y la marca; al
     centro el nombre de pila, lo más grande, que es lo que se lee a dos
     metros, con el apellido y el cargo debajo; al pie el número y el QR de
     acceso, y la banda del rol con el nivel, a sangre. La banda va en el color
     del texto con la letra en el de la marca: contrasta con cualquier marca. --}}
@php
    $partes = preg_split('/\s+/', trim((string) $name), 2) ?: [];
    $pila = $partes[0] ?? '';
    $apellido = $partes[1] ?? null;
@endphp
<span class="zygma-pass-ranura pointer-events-none absolute left-1/2 -translate-x-1/2 rounded-full bg-black/40 shadow-[inset_0_0.4cqw_0.8cqw_rgb(0_0_0/0.55)]" style="top: {{ $s(5) }}; width: {{ $s(16) }}; height: {{ $s(3) }};" aria-hidden="true"></span>

<div class="absolute inset-0 flex flex-col">
    <div class="flex min-h-0 flex-1 flex-col" style="padding: {{ $s(13) }} {{ $pad }} {{ $s(4) }};">
        <div class="flex min-w-0 items-center justify-center" style="gap: {{ $s(2.4) }};">
            @include('zygma-ui::parts.mark', ['size' => $s(6)])
            <span class="truncate font-medium" style="font-size: {{ $s(3.4) }};">{{ $brand }}</span>
        </div>

        <div class="flex min-h-0 flex-1 flex-col items-center justify-center text-center">
            @if ($pila !== '')
                <p class="max-w-full truncate font-bold" style="font-size: {{ $s(15) }}; letter-spacing: -0.03em; line-height: 1;">{{ $pila }}</p>
            @endif
            @if ($apellido)
                <p class="max-w-full truncate font-medium opacity-90" style="margin-top: {{ $s(1.4) }}; font-size: {{ $s(5.4) }};">{{ $apellido }}</p>
            @endif
            @if ($role)
                <p class="max-w-full truncate opacity-75" style="margin-top: {{ $s(2.6) }}; font-size: {{ $s(3.6) }};">{{ $role }}</p>
            @endif
        </div>

        <div class="flex items-end justify-between" style="gap: {{ $s(4) }};">
            <div class="grid min-w-0" style="gap: {{ $s(1.4) }};">
                @if ($id)
                    @include('zygma-ui::parts.field', ['label' => __('zygma-ui::pass.no'), 'value' => $id, 'mono' => true])
                @endif
                @if ($since)
                    @include('zygma-ui::parts.field', ['label' => __('zygma-ui::pass.since'), 'value' => $since, 'mono' => true])
                @endif
            </div>
            @include('zygma-ui::parts.qr', ['size' => $s(18)])
        </div>
    </div>

    @if ($tier)
        <div class="zygma-pass-banda shrink-0 truncate bg-current text-center font-bold uppercase" style="padding: {{ $s(3.2) }} {{ $pad }}; font-size: {{ $s(4) }}; letter-spacing: 0.22em;">
            <span style="color: var(--zygma-color);">{{ $tier }}</span>
        </div>
    @endif
</div>
