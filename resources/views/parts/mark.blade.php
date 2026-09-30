{{-- La marca: el logo si lo hay, y si no un círculo con la inicial. --}}
@if ($logo)
    <img src="{{ $logo }}" alt="" class="block shrink-0 object-contain object-left" style="height: {{ $size }}; max-width: calc({{ $size }} * 2.4);">
@else
    <span class="grid shrink-0 place-items-center rounded-full bg-current" style="width: {{ $size }}; height: {{ $size }};">
        <span class="font-bold" style="font-size: calc({{ $size }} * 0.5); color: var(--zygma-color);">{{ mb_strtoupper(mb_substr((string) ($brand ?? '?'), 0, 1)) }}</span>
    </span>
@endif
