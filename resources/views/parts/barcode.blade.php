{{-- Código de barras decorativo: barras deterministas a partir del valor.
     No es un simbolismo real, no se puede escanear. --}}
@php
    $bars = [];
    foreach (str_split(sha1((string) $value), 2) as $pair) {
        $n = hexdec($pair);
        $bars[] = [1 + $n % 3, 1 + intdiv($n, 3) % 2];
    }
    $total = array_sum(array_map(fn ($b) => $b[0] + $b[1], $bars));
    $x = 0;
@endphp
<svg class="block" style="width: {{ $s(min(46, $total * 0.7)) }}; height: {{ $s($height) }};" viewBox="0 0 {{ $total }} 10" preserveAspectRatio="none" aria-hidden="true">
    @foreach ($bars as [$w, $gap])
        <rect x="{{ $x }}" y="0" width="{{ $w }}" height="10" fill="currentColor"/>
        @php $x += $w + $gap; @endphp
    @endforeach
</svg>
