{{--
    Una opción de formulario con su interruptor (DUI-84), como las de un
    diferido en la app de origen: «Con intereses», «Pago compartido», «Compra de
    tercero». Título, pista e icono a la izquierda, el interruptor a la
    derecha, y lo que va en el slot sale debajo al encenderla.

    Encendida, la fila se tiñe de su color con un degradado que entra por la
    izquierda y se desvanece: un tinte plano se lee como fondo, uno que se
    desvanece se lee como luz que sale de algo. El color se dice una vez y lo
    toman el tinte, el azulejo del icono y el riel.

    El enlace (`wire:model` o `x-model`) va a la fila, que es quien sabe si
    está encendida para teñirse y abrir el slot sin esperar al servidor. El
    interruptor la sigue con `x-model`, y su nombre es el título.

    El slot se esconde con `x-show` y no sale del DOM: lo que lleva sigue
    enlazado aunque esté apagada, y la validación decide si cuenta.
--}}
@props([
    'title' => null,
    'hint' => null,
    // Nombre de un icono de blade-icons —'lucide-percent'—, como en la
    // insignia: el paquete no obliga a instalar un set de iconos.
    'icon' => null,
    // amber, purple o cyan, como el interruptor. Sin él, success.
    'color' => null,
    'checked' => false,
])

@php
    // Clases enteras: Tailwind compila lo que ve escrito.
    [$tinte, $azulejo] = match ($color) {
        'amber' => ['bg-linear-to-r from-amber-500/6 to-transparent', 'bg-amber-500/10 text-amber-600 dark:text-amber-400'],
        'purple' => ['bg-linear-to-r from-purple-500/6 to-transparent', 'bg-purple-500/10 text-purple-600 dark:text-purple-400'],
        'cyan' => ['bg-linear-to-r from-cyan-500/6 to-transparent', 'bg-cyan-500/10 text-cyan-600 dark:text-cyan-400'],
        default => ['bg-linear-to-r from-success/6 to-transparent', 'bg-success/10 text-success'],
    };

    $enlace = $attributes->filter(fn (mixed $valor, string $clave): bool => str_starts_with($clave, 'wire:model') || $clave === 'x-model');

    try {
        $glifo = filled($icon) && function_exists('svg') ? svg($icon, 'size-4', ['aria-hidden' => 'true']) : null;
    } catch (\Throwable) {
        $glifo = null;
    }
@endphp

{{-- `wire:ignore.self`: el tinte y el estado son de Alpine. El servidor los
     pinta con el suyo, y una respuesta que llega después de otro clic los
     pisaría con el viejo. Lo de dentro sí se repinta. --}}
<div
    wire:ignore.self
    x-data="{ abierta: {{ $checked ? 'true' : 'false' }} }"
    x-modelable="abierta"
    {{ $enlace }}
    {{-- El tinte es de este archivo, no de quien lo usa: va tal cual. --}}
    x-bind:class="abierta ? '{{ $tinte }}' : ''"
    {{ $attributes->except(array_keys($enlace->getAttributes()))->class(['px-5 py-4 transition-colors duration-200', $tinte => $checked]) }}
>
    <div class="flex items-center justify-between gap-3">
        <div class="flex min-w-0 items-center gap-2.5">
            @if ($glifo)
                <span class="flex size-8 shrink-0 items-center justify-center rounded-lg {{ $azulejo }}" aria-hidden="true">{{ $glifo }}</span>
            @endif
            <div class="min-w-0">
                <p class="text-sm font-medium text-content">{{ $title }}</p>
                @if (filled($hint))
                    <p class="text-[11px] text-content-subtle">{{ $hint }}</p>
                @endif
            </div>
        </div>

        <x-zygma-switch :label="$title" :color="$color" :checked="$checked" x-model="abierta" />
    </div>

    @if ($slot->isNotEmpty())
        <div x-show="abierta" x-cloak class="mt-3">
            {{ $slot }}
        </div>
    @endif
</div>
