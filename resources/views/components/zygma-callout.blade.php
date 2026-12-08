{{--
    Un aviso dentro de un texto: una tarjeta delgada con el icono y el color
    de su tono, un título y el cuerpo. Sirve para lo que el lector no debe
    pasar por alto: un dato, un atajo, la regla del tema, un error típico o
    algo que rompe.

    Tonos: note, tip, important, warning, caution. Sin `title` sale el nombre
    del tono. Desde un markdown lo pone `Support\CalloutExtension` con la
    sintaxis de GitHub: `> [!TIP] Título opcional`.
--}}
@props([
    'tone' => 'note',
    'title' => null,
])

@php
    $tone = in_array($tone, ['note', 'tip', 'important', 'warning', 'caution'], true) ? $tone : 'note';
@endphp

@assets
<style>{!! app('zygma-ui.callout-styles') !!}</style>
@endassets

<aside {{ $attributes->class(['zygma-callout', 'zygma-callout-'.$tone]) }} role="note">
    <span class="zygma-callout-icono" aria-hidden="true">
        @switch($tone)
            @case('tip')
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 14c.2-1 .7-1.7 1.5-2.5 1-.9 1.5-2.2 1.5-3.5A6 6 0 0 0 6 8c0 1 .2 2.2 1.5 3.5.7.7 1.3 1.5 1.5 2.5"/><path d="M9 18h6"/><path d="M10 22h4"/></svg>
                @break
            @case('important')
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m19 21-7-4-7 4V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v16z"/></svg>
                @break
            @case('warning')
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>
                @break
            @case('caution')
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2.586 16.726A2 2 0 0 1 2 15.312V8.688a2 2 0 0 1 .586-1.414l4.688-4.688A2 2 0 0 1 8.688 2h6.624a2 2 0 0 1 1.414.586l4.688 4.688A2 2 0 0 1 22 8.688v6.624a2 2 0 0 1-.586 1.414l-4.688 4.688a2 2 0 0 1-1.414.586H8.688a2 2 0 0 1-1.414-.586z"/><path d="m15 9-6 6"/><path d="m9 9 6 6"/></svg>
                @break
            @default
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>
        @endswitch
    </span>

    <div class="zygma-callout-cuerpo">
        <p class="zygma-callout-titulo">{{ $title ?: __('zygma-ui::callout.'.$tone) }}</p>
        <div class="zygma-callout-texto">{{ $slot }}</div>
    </div>
</aside>
