@props([
    'variant' => 'primary',
    'target' => null,
    'href' => null,
    // Con `href`, abre el enlace en otra pestaña. `target` no sirve para eso:
    // es el método de Livewire que hace girar el botón.
    'newTab' => false,
    'type' => 'submit',
    'size' => 'sm',
    // Radio completo, para los botones sueltos de una barra delgada (DUI-14).
    'pill' => false,
])

@php
    $tag = $href ? 'a' : 'button';

    // `sm` lleva el radio y el relleno de los controles de una tabla
    // (LDT-58) y de los campos `sm`: en una misma barra, un botón de radio 6
    // junto a un select de radio 8 se notaba. `xs` es el de la piel densa y
    // de los campos `xs` (DUI-15).
    $alto = match ($size) {
        'md' => 'h-[38px] rounded-lg px-4 text-sm',
        'xs' => 'h-7 rounded-md px-2 text-[13px]',
        default => 'h-8 rounded-lg px-2.5 text-sm',
    };

    // La píldora conserva el alto, para casar en la misma barra, y gana un
    // punto de relleno: el radio completo se come las esquinas.
    if ($pill) {
        $alto = match ($size) {
            'md' => 'h-[38px] rounded-full px-5 text-sm',
            'xs' => 'h-7 rounded-full px-3 text-[13px]',
            default => 'h-8 rounded-full px-3.5 text-sm',
        };
    }

    // Apagado hay dos cosas distintas, y no se deciden por tener `target`:
    //   - cerrado por una condición («no se puede»): cursor prohibido y, en
    //     las variantes con relleno, un gris neutro sin degradado. Con el
    //     degradado a media opacidad se seguía viendo pulsable.
    //   - ocupado mientras carga: sólo mientras Livewire tiene la petición en
    //     vuelo, marcado con `zygma-btn-cargando`. Conserva su relleno, gira el
    //     icono y lleva el reloj de arena, porque vuelve solo.
    // Antes el reloj salía de tener `target`, y un formulario que siempre lo
    // pasa enseñaba espera en un «Guardar» cerrado por validación: un reloj
    // de arena sobre una puerta cerrada promete una espera que no acaba.

    // `zygma-btn` es el gancho de la hoja, no un estilo: desde ahí se le da
    // tamaño a un icono de slot que venga sin él. El fantasma no tiene clase de
    // variante, así que sin una base común se quedaría fuera.
    $base = 'zygma-btn group relative inline-flex shrink-0 cursor-pointer items-center gap-1.5 '
        .'transition-[transform,box-shadow,background-color] duration-150 ease-out '
        .'focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 '
        .'disabled:cursor-not-allowed';

    // El relleno con relieve y el gesto de subir un píxel al pasar viven en la
    // hoja del paquete; aquí sólo se elige cuál. El destructivo no sale de
    // `--ui-danger`: ese token está calibrado para TEXTO y como relleno con
    // blanco encima da 2.7:1 en oscuro.
    //
    // `success`, `info` y `warning` son el mismo relieve para una acción que
    // significa algo (DUI-83): aceptar o confirmar, pagar o reenviar, atender
    // lo pendiente. Salen de lo que significan y no del color (D18), así que
    // el verde, el cyan y el ámbar de TallStackUI caen en uno de los tres.
    $relleno = 'font-medium text-white hover:-translate-y-px active:translate-y-0 disabled:translate-y-0 dark:text-content-invert';
    $variants = [
        'primary' => 'zygma-btn-primary '.$relleno,
        'danger' => 'zygma-btn-danger '.$relleno,
        'success' => 'zygma-btn-success '.$relleno,
        'info' => 'zygma-btn-info '.$relleno,
        // El aviso va claro y con tinta oscura en los dos temas: un ámbar con
        // blanco encima tiene que ser tan oscuro que se confunde con el
        // naranja del primario.
        'warning' => 'zygma-btn-warning '.str_replace('text-white', 'text-content', $relleno),
        'ghost' => 'font-medium text-content-muted hover:bg-panel-alt hover:text-content disabled:opacity-60 disabled:hover:bg-transparent',
        // La acción que acompaña a la principal en un pie —Cancelar, Guardar
        // y agregar otro— con cara de botón: el cristal de x-zygma-dialog y un
        // borde, para que junto al primario no se lea como texto suelto
        // (DUI-52). Sin zygma-dialog.css importada queda en `bg-panel`.
        'secondary' => 'zygma-dialog-chrome border border-line bg-panel font-medium text-content hover:-translate-y-px hover:border-content-subtle active:translate-y-0 disabled:translate-y-0 disabled:opacity-60 disabled:hover:border-line',
    ];

    $girando = 'width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" '
        .'stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"';
@endphp

{{-- La hoja de este componente NO se inyecta aquí, al revés que la del
     diálogo: se importa desde el CSS de la aplicación.

     El diálogo se monta al final de una vista y dentro del elemento raíz, así
     que su `<style>` cae dentro. El botón puede ser el primer nodo de un
     componente Livewire, y entonces el `<style>` queda como SEGUNDO elemento
     raíz: «Livewire only supports one HTML element per component». --}}
<{{ $tag }}
    {{-- Ni `wire:navigate` ni ningún otro gancho de Livewire por defecto: en
         este paquete Livewire sólo aparece si alguien lo pide. Quien quiera
         navegación de Livewire lo escribe al usar el componente, igual que lo
         escribiría en un `<a>`, y la bolsa de atributos lo lleva. --}}
    @if ($href) href="{{ \Zygma\Ui\Support\Url::safe($href) ?? '#' }}" @if ($newTab) target="_blank" rel="noopener noreferrer" @endif @else type="{{ $type }}" @endif
    @if ($target) wire:loading.attr="disabled" wire:loading.class="zygma-btn-cargando" wire:target="{{ $target }}" @endif
    {{ $attributes->class([$base, $alto, $variants[$variant] ?? $variants['ghost'], 'border border-line hover:border-content-subtle' => $pill && $variant === 'ghost']) }}
>
    {{-- El icono va por SLOT y no por prop: dice qué hace este botón, y eso
         sólo lo sabe quien lo monta. El del giro es lo contrario —lo decide
         `target`, que es del componente— así que va escrito aquí y el paquete
         no depende de ningún set de iconos.

         Suelto, sin caja propia: encerrarlo engordaba el botón y metía una
         tercera superficie dentro de una pieza de 32 píxeles. --}}
    @isset($icon)
        @if ($target)
            <span wire:loading.remove wire:target="{{ $target }}" class="contents">{{ $icon }}</span>
            <span wire:loading wire:target="{{ $target }}" class="contents">
                <svg {!! $girando !!} class="shrink-0 animate-spin"><path d="M21 12a9 9 0 1 1-6.219-8.56"/></svg>
            </span>
        @else
            {{ $icon }}
        @endif
    @elseif ($target)
        <span wire:loading wire:target="{{ $target }}" class="contents">
            <svg {!! $girando !!} class="shrink-0 animate-spin"><path d="M21 12a9 9 0 1 1-6.219-8.56"/></svg>
        </span>
    @endisset

    {{ $slot }}
</{{ $tag }}>