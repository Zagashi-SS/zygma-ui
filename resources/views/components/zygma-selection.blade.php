{{--
    La barra de lo seleccionado en una tabla (DUI-14): «8 seleccionados», las
    acciones juntas en un grupo y, si se le pide, la equis que vacía la
    selección.

    No es solo un grupo con un texto delante. Añade tres cosas que cada
    pantalla resolvía a mano: el contador con su plural, anunciado al lector
    de pantalla; que se esconda sin selección; y la equis, que solo aparece si
    quien la usa dice qué acción la vacía. Las acciones son botones normales,
    con su wire:click, dentro del slot.
--}}
@props([
    // Cuántas filas hay elegidas. En 0 se esconde: sin selección no hay nada
    // que hacer con ella.
    'count' => 0,
    // La acción de Livewire que vacía la selección. Sin ella no hay equis: el
    // paquete solo emite Livewire si alguien se lo pide.
    'clear' => null,
    'size' => 'sm',
])

{{-- Escondida y no fuera del DOM: una región aria-live que aparece de golpe
     no se anuncia, así que tiene que estar ahí antes de que cambie.

     Con `flex-wrap`, en el celular el grupo baja entero debajo del contador
     (DUI-49): en una fila, con tres acciones, ensanchaba la página. El grupo
     no se parte: sus esquinas solo funcionan en una fila. --}}
<div
    role="toolbar"
    aria-label="{{ __('zygma-ui::selection.label') }}"
    @if ((int) $count < 1) hidden @endif
    {{ $attributes->class(['zygma-selection inline-flex flex-wrap items-center gap-2']) }}
>
    <span class="ps-1 text-sm font-medium tabular-nums text-content" aria-live="polite">{{ trans_choice('zygma-ui::selection.count', (int) $count, ['count' => (int) $count]) }}</span>

    <x-zygma-group :size="$size">
        {{ $slot }}
    </x-zygma-group>

    @if ($clear)
        <x-zygma-btn variant="ghost" :size="$size" type="button" wire:click="{{ $clear }}" aria-label="{{ __('zygma-ui::selection.clear') }}">
            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
        </x-zygma-btn>
    @endif
</div>
