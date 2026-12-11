@props([
    // El título de la opción: «Desechable».
    'title' => '',
    // La pista, dos líneas como mucho; entera, en el `title` de la tarjeta.
    'hint' => null,
    // Un nombre de blade-icons para el azulejo: «lucide-timer».
    'icon' => null,
    // success, un estado normal (Activa); warning, uno que cambia lo que pasa
    // después (Desechable); primary, una opción elegida de un grupo (el tipo);
    // info y danger para lo que signifique eso.
    'tone' => 'success',
    // Con `value`, una opción de un grupo sobre un radio; sin él, un sí o no
    // sobre un checkbox.
    'value' => null,
    'name' => null,
    'checked' => false,
    // Por qué no se puede cambiar: «Primero activa la cuenta».
    'locked' => null,
])

@php
    $radio = $value !== null;
    $bloqueado = filled($locked);

    // Clases enteras: Tailwind compila lo que ve escrito. Encendida, el anillo
    // del tono y su tinte, que entra por la izquierda y se desvanece: un
    // tinte plano se lee como fondo, uno que se desvanece, como luz.
    [$anillo, $azulejo, $marca] = match ($tone) {
        'warning' => ['has-checked:border-warning/40 has-checked:bg-linear-to-r has-checked:from-warning/8 has-checked:to-transparent', 'group-has-checked:bg-warning/15 group-has-checked:text-warning', 'group-has-checked:border-warning group-has-checked:bg-warning'],
        'primary' => ['has-checked:border-primary-500/50 has-checked:bg-linear-to-r has-checked:from-primary-500/8 has-checked:to-transparent', 'group-has-checked:bg-primary-500/15 group-has-checked:text-primary-500', 'group-has-checked:border-primary-500 group-has-checked:bg-primary-500'],
        'info' => ['has-checked:border-info/40 has-checked:bg-linear-to-r has-checked:from-info/8 has-checked:to-transparent', 'group-has-checked:bg-info/15 group-has-checked:text-info', 'group-has-checked:border-info group-has-checked:bg-info'],
        'danger' => ['has-checked:border-danger/40 has-checked:bg-linear-to-r has-checked:from-danger/8 has-checked:to-transparent', 'group-has-checked:bg-danger/15 group-has-checked:text-danger', 'group-has-checked:border-danger group-has-checked:bg-danger'],
        default => ['has-checked:border-success/40 has-checked:bg-linear-to-r has-checked:from-success/8 has-checked:to-transparent', 'group-has-checked:bg-success/15 group-has-checked:text-success', 'group-has-checked:border-success group-has-checked:bg-success'],
    };

    // El paquete no obliga a instalar un set de iconos: sin `svg()`, o con un
    // nombre que no existe, el azulejo lleva la inicial del título.
    try {
        $glifo = filled($icon) && function_exists('svg') ? svg($icon, 'size-3.5', ['aria-hidden' => 'true'])->toHtml() : null;
    } catch (\Throwable) {
        $glifo = null;
    }
@endphp

{{-- La tarjeta entera es el control: un `label` con su input nativo escondido.
     Con un radio, las flechas del teclado y el grupo del `fieldset` salen
     gratis; con un checkbox, `wire:model` llega directo al input. El estado
     lo pinta el CSS con `has-checked`, sin Alpine, así que sigue a lo que
     diga el servidor. --}}
<label data-zygma-choice @if (filled($hint)) title="{{ $hint }}" @endif
       @if ($bloqueado) data-tooltip="{{ $locked }}" @endif
       {{ $attributes->only('class')->class([
           'group relative flex w-full items-center gap-2.5 rounded-lg border border-line px-2.5 py-2 text-left transition-colors duration-200 has-focus-visible:ring-2 has-focus-visible:ring-primary-500/40',
           $anillo,
           'cursor-pointer hover:border-content-subtle' => ! $bloqueado,
           'cursor-not-allowed opacity-60' => $bloqueado,
       ]) }}>
    <input type="{{ $radio ? 'radio' : 'checkbox' }}" class="sr-only"
           @if (filled($name)) name="{{ $name }}" @endif
           @if ($radio) value="{{ $value }}" @endif
           @checked($checked)
           {{-- Bloqueada sigue en Tab, como x-zygma-switch: con `disabled` el
                lector no llegaría al motivo. El clic se cancela, venga del
                puntero, de Espacio o del label. --}}
           @if ($bloqueado) aria-disabled="true" aria-description="{{ $locked }}" onclick="return false" @endif
           {{ $attributes->except('class') }}>
    <span class="flex size-7 shrink-0 items-center justify-center rounded-md bg-panel-alt text-xs font-semibold text-content-muted transition-colors {{ $azulejo }}" aria-hidden="true">
        @if ($glifo){!! $glifo !!}@else{{ mb_strtoupper(mb_substr($title, 0, 1)) }}@endif
    </span>
    <span class="min-w-0 flex-1">
        <span class="block text-[0.8125rem] font-semibold text-content">{{ $title }}</span>
        @if (filled($hint))
            <span class="line-clamp-2 text-[11px] leading-snug text-content-muted">{{ $hint }}</span>
        @endif
    </span>
    {{-- La palomita de estado; bloqueada, un candado en su lugar. --}}
    <span class="flex size-4 shrink-0 items-center justify-center rounded-full border border-line text-white transition-colors {{ $marca }}" aria-hidden="true">
        @if ($bloqueado)
            <svg class="size-2.5 text-content-subtle group-has-checked:text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><rect width="16" height="11" x="4" y="11" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
        @else
            <svg class="size-3 opacity-0 transition-opacity group-has-checked:opacity-100" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
        @endif
    </span>
</label>
