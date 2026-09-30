{{--
    Une varios controles en una sola pieza: un marco, y un filete entre cada
    dos. Lo que va dentro lo decide quien lo usa —botones, un campo, un
    contador, un desplegable— y el grupo sólo los junta.

    De aquí salen también el botón partido, el paso y la paginación: son
    composiciones, no componentes. La skill `zygma-ui-components` las escribe.
--}}
@props([
    'size' => 'sm',
    // El nombre del grupo para un lector de pantalla. Una barra de iconos sin
    // texto lo necesita; tres botones con su rótulo, no.
    'label' => null,
])

@once('zygma-ui-group-styles')
<style>{!! app('zygma-ui.group-styles') !!}</style>
@endonce

<div
    {{ $attributes->class(['zygma-group', $size === 'md' ? 'zygma-group-md' : 'zygma-group-sm']) }}
    @if ($label) role="group" aria-label="{{ $label }}" @endif
>
    {{ $slot }}
</div>
