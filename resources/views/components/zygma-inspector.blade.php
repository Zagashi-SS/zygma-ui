{{--
    El inspector: el detalle de lo elegido en una columna a la derecha que
    EMPUJA el contenido en vez de taparlo. Lo de al lado sigue a la vista y se
    pasa de un elemento a otro con el inspector abierto. No es un diálogo:
    para lo que interrumpe está x-zygma-slide.

    Arriba, qué pasó, antes que nada: el distintivo redondo con el icono del
    slot `icon` —en el color de la marca, o en `tone`—, el título como un
    nombre («Negación de reactivación»), cuándo, y `summary`, la frase que lo
    cuenta. Debajo, el slot con sus secciones (x-zygma-inspector.section).

    Va como hermano del contenido, dentro de un `flex` en fila: en `lg` ocupa
    23rem y empuja; por debajo entra por encima desde la derecha, con telón,
    como un slide. Quien lo usa decide cuándo se pinta. Sin `close` no hay
    con qué cerrarlo, así que no tapa nada: es una columna de 23rem.

    El ancho no se anima a propósito: si creciera de 0 a 23rem, el contenido
    de al lado se encogería cuadro a cuadro y sus textos se irían recortando
    mientras tanto. Lo que entra con movimiento es el contenido del panel, y
    sólo al aparecer: cambiar de elemento no lo repite.

    Con `resizable`, desde `lg` su borde izquierdo se arrastra para ensancharlo
    o estrecharlo entre `min` y `max` (en px, nunca más de media pantalla). Con
    `persist`, una clave por pantalla, el ancho se guarda en `localStorage`;
    sin ella dura hasta recargar.

    Sin hoja propia: todo son utilidades, porque vive dentro de Livewire y un
    `<style>` ahí sería un segundo elemento raíz.
--}}
@props([
    // Un nombre, sin punto medio: «Negación de reactivación», «Baja de una cuenta».
    'title' => null,
    // Cuándo, como se lee —«Hoy a las 01:31:52»— y su valor exacto.
    'time' => null,
    'datetime' => null,
    // La frase que cuenta qué pasó: «Ana García negó la reactivación de…».
    'summary' => null,
    // El color del distintivo: sin tono, el de la marca.
    'tone' => null,
    // La expresión de Alpine que lo cierra: «$wire.set('entrada', null)».
    // Con ella aparecen la equis, el telón en móvil y Escape.
    'close' => null,
    // Un borde que se arrastra para cambiar el ancho, y dónde se guarda.
    'resizable' => false,
    'min' => 288,
    'max' => 640,
    'persist' => null,
])

@php
    // El ancho vive en una variable de <html>: ver la manija.
    $variable = '--zygma-w-inspector'.($persist ? '-'.\Illuminate\Support\Str::slug($persist) : '');
@endphp

@if ($close)
    <div class="fixed inset-0 z-40 bg-black/30 transition-opacity duration-300 starting:opacity-0 motion-reduce:transition-none lg:hidden"
        x-on:click="{{ $close }}" aria-hidden="true"></div>
@endif

<aside
    {{ $attributes->class([
        // Recorta en x: el contenido entra desde 0.5rem a la derecha, y sin esto
        // la página medía 8px de más durante la entrada y parpadeaba la barra
        // de scroll horizontal. El cuerpo lleva su propio scroll vertical.
        'zygma-inspector flex flex-col overflow-x-clip bg-panel',
        // Sin forma de cerrarlo no tiene sentido que tape nada: es una columna.
        'max-w-full shrink-0' => ! $close,
        'w-[23rem]' => ! $close && ! $resizable,
        'relative w-[23rem] lg:w-[min(var(--zygma-w),50vw)]' => ! $close && $resizable,
        'lg:shrink-0 lg:border-l lg:border-line' => $close,
        'lg:w-[23rem]' => $close && ! $resizable,
        'lg:relative lg:w-[min(var(--zygma-w),50vw)]' => $close && $resizable,
        // El sitio de la franja de la manija: el contenido no queda debajo.
        'lg:pl-2' => $resizable,
        'max-lg:fixed max-lg:inset-y-0 max-lg:right-0 max-lg:z-50 max-lg:w-[min(23rem,100%)] max-lg:shadow-2xl' => $close,
        'max-lg:transition-transform max-lg:duration-300 max-lg:starting:translate-x-full motion-reduce:transition-none' => $close,
    ]) }}
    @if ($title) aria-label="{{ $title }}" @endif
    {{-- Con `if`: `close` es una expresión cualquiera, y una asignación no
         cabe detrás de un `||`. Escape de un `<dialog>` modal encima es suyo. --}}
    @if ($close) x-on:keydown.escape.window="if (! document.querySelector('dialog:modal')) { {{ $close }} }" @endif
    @if ($resizable) style="--zygma-w: var({{ $variable }}, 23rem)" @endif
>
    @if ($resizable)
        @include('zygma-ui::parts.resize-handle', [
            'side' => 'left',
            'var' => $variable,
            'persist' => $persist ? 'zygma-ui:inspector:'.$persist : null,
            'min' => $min,
            'max' => $max,
            'label' => __('zygma-ui::inspector.resize'),
        ])
    @endif

    <div class="flex min-h-0 flex-1 flex-col lg:transition-[opacity,translate] lg:duration-200 lg:ease-out lg:starting:translate-x-2 lg:starting:opacity-0 motion-reduce:transition-none">
        <header class="border-b border-line px-4 pt-4 pb-3.5">
            <div class="flex items-start gap-3">
                @isset($icon)
                    <x-zygma-tile round :tone="$tone" @class(['[&_svg]:size-[1.125rem]', 'text-(--ui-primary-500)' => $tone === null])>{{ $icon }}</x-zygma-tile>
                @endisset

                <div class="min-w-0 flex-1 pt-0.5">
                    @if ($title)
                        <h2 class="text-base leading-tight font-semibold text-content">{{ $title }}</h2>
                    @endif
                    @if ($time)
                        <p class="mt-1 text-xs text-content-subtle">
                            <time class="tabular-nums" @if ($datetime) datetime="{{ $datetime }}" @endif>{{ $time }}</time>
                        </p>
                    @endif
                </div>

                @if ($close)
                    <button type="button" x-on:click="{{ $close }}" aria-label="{{ __('zygma-ui::inspector.close') }}"
                        class="-me-1 flex size-7 shrink-0 cursor-pointer items-center justify-center rounded-md text-content-subtle transition-colors hover:bg-panel-alt hover:text-content focus-visible:outline-2 focus-visible:outline-primary-600">
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                    </button>
                @endif
            </div>

            @if ($summary)
                <p class="mt-3 text-sm leading-relaxed text-content">{{ $summary }}</p>
            @endif
        </header>

        {{-- La barra de scroll con su sitio guardado: si apareciera sólo con
             los elementos largos, el contenido se correría al cambiar de uno a
             otro. --}}
        <div class="min-h-0 flex-1 overflow-y-auto overscroll-contain [scrollbar-gutter:stable]">
            {{ $slot }}
        </div>

        @isset($footer)
            <footer class="flex items-center justify-between gap-3 border-t border-line px-4 py-2 text-xs text-content-subtle">
                {{ $footer }}
            </footer>
        @endisset
    </div>
</aside>
