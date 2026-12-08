@props([
    // Lo que dice dentro. Sin él, «Buscar».
    'label' => null,
    // El nombre que oye un lector de pantalla. Tiene que empezar por lo que
    // se lee dentro. Sin él, el de la paleta.
    'title' => null,
    // md es el de la barra; lg, el buscador de una página.
    'size' => 'md',
])
{{--
    El disparador de la paleta (DUI-72): un botón con forma de campo, no un
    campo de mentira. Dice que abre un diálogo y con qué teclas, y lanza el
    evento `zygma-palette-open`, que escucha la paleta.

    En la barra de un teléfono se queda en el icono, que es lo que cabe. Con
    size lg es el buscador de una página: ocupa el ancho que le den y enseña
    siempre su rótulo.

    Al acercar el puntero o al tomar el foco pide el índice, para que la
    paleta abra ya con él. La tecla que enseña es la de quien mira: Cmd en un
    Mac, Ctrl en lo demás.
--}}
@include('zygma-ui::parts.hojas.palette')
<button
    type="button"
    {{ $attributes->class(['zygma-palette-trigger', 'zygma-palette-trigger-lg' => $size === 'lg']) }}
    aria-haspopup="dialog"
    aria-keyshortcuts="Control+K Meta+K /"
    aria-label="{{ $title ?? __('zygma-ui::palette.title') }}"
    x-data
    x-on:click="$dispatch('zygma-palette-open')"
    x-on:pointerenter.once="$dispatch('zygma-palette-warm')"
    x-on:focus.once="$dispatch('zygma-palette-warm')"
>
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
    <span class="zygma-palette-trigger-label">{{ $label ?? __('zygma-ui::palette.trigger') }}</span>
    <span class="zygma-palette-trigger-keys" aria-hidden="true"><x-zygma-kbd size="xs"><span x-text="/Mac|iPhone|iPad/.test(navigator.platform) ? '⌘' : 'Ctrl'">Ctrl</span></x-zygma-kbd><x-zygma-kbd size="xs" text="K" /></span>
</button>
