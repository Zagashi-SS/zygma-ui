{{-- Rótulo pequeño en mono y el valor debajo. --}}
<div class="min-w-0">
    <p class="font-mono uppercase opacity-60" style="font-size: {{ $s(2.2) }}; letter-spacing: 0.18em;">{{ $label }}</p>
    <p class="truncate {{ ($mono ?? false) ? 'font-mono' : 'font-medium' }}" style="margin-top: {{ $s(0.5) }}; font-size: {{ $s(($big ?? false) ? 3.8 : 3.4) }}; {{ ($mono ?? false) ? 'letter-spacing: 0.06em;' : '' }}">{{ $value }}</p>
</div>
