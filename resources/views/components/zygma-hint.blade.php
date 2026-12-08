{{--
    Una pista de una línea: el icono a la izquierda y el texto, con lo que
    importa en `<strong>` y el resto atenuado para que se lea de un vistazo.

    Nació del aviso `[!ejemplo]` de la documentación, donde un callout con
    azulejo y título pesaba más que los tres ejemplos que traía. Es una franja,
    no una tarjeta: del ancho de su texto y centrada en su columna.

    El icono entra por el slot `icon`. Sin él sale una cita, incrustada y no
    por `@svg`, porque el paquete no obliga a instalar un set de iconos.
--}}
@assets
<style>{!! app('zygma-ui.hint-styles') !!}</style>
@endassets

<div {{ $attributes->class('zygma-hint') }}>
    <span class="zygma-hint-icono" aria-hidden="true">
        @isset($icon)
            {{ $icon }}
        @else
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 14a2 2 0 0 0 2-2V8h-2"/><path d="M22 17a2 2 0 0 1-2 2H6.828a2 2 0 0 0-1.414.586l-2.202 2.202A.71.71 0 0 1 2 21.286V5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2z"/><path d="M8 14a2 2 0 0 0 2-2V8H8"/></svg>
        @endisset
    </span>

    <span class="zygma-hint-texto">{{ $slot }}</span>
</div>
