{{--
    Un interruptor: dice si algo está encendido y lo cambia en la misma pieza.
    Es el control de un estado que se aplica al pulsar —activar un contacto,
    pausar una cuenta—, sin formulario que guardar después.

    Con `wire:model` o `x-model` es el de un formulario (DUI-84): la opción
    que enseña o esconde una parte, como «Con intereses» en un diferido.
    Alpine lleva el estado con `x-modelable`, así que el clic lo cambia y el
    servidor lo recibe como cualquier campo. Para el sí o no de una lista de
    campos sigue siendo x-zygma-checkbox.

    Es un `<button role="switch">`. El estado lo pone quien lo pinta, con
    `checked`, y lo que lo cambia llega por atributo —`wire:click` o
    `x-on:click`—, que va al botón. Todo el dibujo sale de `aria-checked`, así
    que también lo mueve Alpine con `x-bind:aria-checked`.

    Encendido es `success`: es un estado, y el acento de marca es selección
    (D18). `color` lo cambia por la identidad de la opción en su pantalla,
    cuando la tiene: en un diferido, el ámbar es el interés, el morado el pago
    compartido y el cyan la compra de un tercero, y así se pintan también su
    franja y su icono. El riel lleva un degradado, como el relleno de un botón. Mientras Livewire atiende el clic, el `data-loading` que pone en el
    botón lo atenúa.

    Con `locked` no se puede cambiar, y dice por qué: en `data-tooltip` para
    quien ve y en `aria-description` para quien escucha. Sigue en el recorrido
    de Tab —`aria-disabled` y no `disabled`—, que es como el lector llega al
    motivo; el clic se le quita.

    Con `cell` es el de una celda de hoja, y la celda entera es el interruptor:
    el `::before` del botón la cubre de borde a borde, así que la celda tiene
    que ser su ancestro posicionado, como lo es el `<td>` de una hoja. Se pinta
    como el botón de encendido de los listados de la app de origen —un aro de 24 px
    con el glifo— y, encendida, un tinte verde entra desde el aro y muere al
    58 %, como en su toggle-card. Va fuera del recorrido de Tab y sin anillo,
    porque el foco es de la celda: al pulsarlo el foco va a ella, y Espacio o
    Enter sobre la celda activa lo pulsan.
--}}
@props([
    'checked' => false,
    // El rótulo de cada estado: «Activo» y «Fuera de circulación». Sin `off`,
    // el mismo `on` en los dos.
    'on' => null,
    'off' => null,
    // El nombre para el lector. Sin él, `on`: «Activo, interruptor, apagado».
    // El rótulo que cambia no sirve de nombre: diría «Fuera de circulación,
    // interruptor, apagado».
    'label' => null,
    // Por qué no se puede cambiar: «Primero activa a Lucía Herrera».
    'locked' => null,
    'cell' => false,
    // amber, purple o cyan: la identidad de la opción. Sin él, success.
    'color' => null,
])

@php
    $bloqueado = filled($locked);
    $enlazado = $attributes->whereStartsWith('wire:model')->isNotEmpty() || $attributes->has('x-model');

    // Clases enteras: Tailwind compila lo que ve escrito.
    $tono = match ($color) {
        'amber' => [
            'riel' => 'group-aria-checked/switch:border-amber-500 group-aria-checked/switch:from-amber-400 group-aria-checked/switch:to-amber-500',
            'aro' => 'group-aria-checked/switch:border-amber-500 group-aria-checked/switch:bg-amber-500/10 group-aria-checked/switch:text-amber-600 dark:group-aria-checked/switch:text-amber-400',
            'tinte' => 'aria-checked:before:from-amber-500/11',
        ],
        'purple' => [
            'riel' => 'group-aria-checked/switch:border-purple-500 group-aria-checked/switch:from-purple-400 group-aria-checked/switch:to-purple-500',
            'aro' => 'group-aria-checked/switch:border-purple-500 group-aria-checked/switch:bg-purple-500/10 group-aria-checked/switch:text-purple-600 dark:group-aria-checked/switch:text-purple-400',
            'tinte' => 'aria-checked:before:from-purple-500/11',
        ],
        'cyan' => [
            'riel' => 'group-aria-checked/switch:border-cyan-500 group-aria-checked/switch:from-cyan-400 group-aria-checked/switch:to-cyan-500',
            'aro' => 'group-aria-checked/switch:border-cyan-500 group-aria-checked/switch:bg-cyan-500/10 group-aria-checked/switch:text-cyan-600 dark:group-aria-checked/switch:text-cyan-400',
            'tinte' => 'aria-checked:before:from-cyan-500/11',
        ],
        default => [
            'riel' => 'group-aria-checked/switch:border-success group-aria-checked/switch:from-success/80 group-aria-checked/switch:to-success',
            'aro' => 'group-aria-checked/switch:border-success group-aria-checked/switch:bg-success/10 group-aria-checked/switch:text-success',
            'tinte' => 'aria-checked:before:from-success/11',
        ],
    };
    $off ??= $on;
    $nombre = $label ?? $on;

    // Bloqueado, el clic no llega a nadie: ni al servidor ni a Alpine.
    $atributos = $bloqueado
        ? $attributes->filter(fn (mixed $valor, string $clave): bool => ! preg_match('/^(wire:click|x-on:click|@click)/', $clave))
        : $attributes;

    // Espacio o Enter sobre la celda activa pulsan el interruptor que lleve
    // dentro. Un oyente por celda: el `x-init` corre otra vez si el morph
    // cambia el botón, y la marca impide el segundo. La tecla no sigue a la
    // tabla, que con Enter abriría un editor.
    $teclas = <<<'JS'
    const celda = $el.closest('[data-celda]');
    if (celda && ! celda._zygmaSwitch) {
        celda._zygmaSwitch = true;
        celda.addEventListener('keydown', (evento) => {
            const boton = celda.querySelector('[role=switch]');
            if (evento.target !== celda || ! boton || ! [' ', 'Enter'].includes(evento.key) || evento.ctrlKey || evento.metaKey) return;
            evento.preventDefault();
            evento.stopPropagation();
            boton.click();
        });
    }
    JS;
@endphp

<button
    type="button"
    role="switch"
    aria-checked="{{ $checked ? 'true' : 'false' }}"
    @if ($enlazado)
        {{-- El estado es de Alpine: el servidor pinta `aria-checked` con el
             suyo, y si su respuesta llega después de otro clic, el morph
             pisaría lo que ya cambió. Como en el desplegable. --}}
        wire:ignore.self
        x-modelable="on"
        x-bind:aria-checked="on ? 'true' : 'false'"
        @unless ($bloqueado) x-on:click="on = ! on" @endunless
    @endif
    @if (filled($nombre)) aria-label="{{ $nombre }}" @endif
    @if ($bloqueado) aria-disabled="true" data-tooltip="{{ $locked }}" aria-description="{{ $locked }}" @endif
    @if ($enlazado)
        x-data="{ on: {{ $checked ? 'true' : 'false' }} }"
    @elseif ($cell)
        x-data
    @endif
    @if ($cell)
        tabindex="-1"
        x-init="{{ $teclas }}"
        x-on:mousedown.prevent="$el.parentElement.closest('[tabindex]')?.focus()"
    @endif
    {{ $atributos->class([
        'group/switch inline-flex max-w-full items-center gap-2 align-middle outline-none',
        'cursor-pointer data-loading:cursor-wait data-loading:opacity-60' => ! $bloqueado,
        'cursor-not-allowed' => $bloqueado,
        // La celda entera: el `::before` se coloca contra el `<td>`. Sin
        // plano propio se pinta antes que el aro y el rótulo, que son
        // `relative`, y no necesita que la celda aísle sus planos. Un tinte
        // plano se lee como fondo; uno que se desvanece, como luz que sale
        // del aro.
        'before:absolute before:inset-0 before:transition-colors before:duration-150 motion-reduce:before:transition-none aria-checked:before:bg-linear-to-r '.$tono['tinte'].' aria-checked:before:to-transparent aria-checked:before:to-58%' => $cell,
        'hover:before:bg-content/4' => $cell && ! $bloqueado,
    ]) }}
>
    @if ($cell)
        {{-- El botón de encendido de los listados: el glifo, o el candado y
             el aro punteado si está bloqueado. --}}
        <span
            aria-hidden="true"
            @class([
                'relative flex size-6 shrink-0 items-center justify-center rounded-full border-2 border-line bg-panel-alt text-content-subtle transition-colors duration-150 motion-reduce:transition-none',
                $tono['aro'],
                'border-dashed' => $bloqueado,
            ])
        >
            @if ($bloqueado)
                <svg class="size-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
            @else
                <svg class="size-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2v10"/><path d="M18.4 6.6a9 9 0 1 1-12.77.04"/></svg>
            @endif
        </span>
    @else
        {{-- El riel y la perilla. Apagado, el contorno lleva el contraste que
             el riel claro no tiene; encendido, el riel entero. --}}
        <span
            aria-hidden="true"
            @class([
                'relative inline-flex h-5 w-9 shrink-0 items-center rounded-full border-2 transition-colors duration-150 motion-reduce:transition-none',
                'border-content-subtle bg-panel-alt group-aria-checked/switch:bg-linear-to-b',
                $tono['riel'],
                'group-focus-visible/switch:ring-2 group-focus-visible/switch:ring-primary-600 dark:group-focus-visible/switch:ring-primary-500',
                'opacity-60' => $bloqueado,
            ])
        >
            <span class="size-3 translate-x-0.5 rounded-full bg-content-subtle transition duration-150 motion-reduce:transition-none group-aria-checked/switch:translate-x-[18px] group-aria-checked/switch:bg-white dark:group-aria-checked/switch:bg-content-invert"></span>
        </span>

        @if ($bloqueado)
            <svg aria-hidden="true" class="size-3.5 shrink-0 text-content-subtle" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
        @endif
    @endif

    {{-- Los dos rótulos, y CSS enseña el del estado: así sigue a
         `aria-checked` también cuando lo mueve Alpine. --}}
    @if (filled($on))
        <span aria-hidden="true" @class([
            'min-w-0 truncate',
            'text-sm text-content' => ! $cell,
            'relative text-xs text-content-muted group-aria-checked/switch:text-content' => $cell,
        ])>
            <span class="group-aria-checked/switch:hidden">{{ $off }}</span>
            <span class="hidden group-aria-checked/switch:inline">{{ $on }}</span>
        </span>
    @endif
</button>
