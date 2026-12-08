{{--
    Un bloque de código: una cabecera con el lenguaje y el botón de copiar, y
    el fuente coloreado en el servidor por `Support\Highlighter`, sin nada que
    cargar en el navegador.

    El código entra por `code` y no por el slot: en un slot Blade compilaría
    las llaves y los `@` del propio ejemplo. Desde un markdown lo pone
    `Support\CodeExtension`.

    El color lo deciden los tokens `--ui-code-*` del tema; el paquete solo
    dice qué pieza es cada cosa.
--}}
@props([
    'code' => '',
    'lang' => null,
    'label' => null,
])

@php
    use Zygma\Ui\Support\Highlighter;
    $language = Highlighter::language($lang);
@endphp

@assets
<style>{!! app('zygma-ui.code-styles') !!}</style>
@endassets

<figure {{ $attributes->class('zygma-code') }} x-data="{ copied: false }" data-lang="{{ $language }}">
    <figcaption class="zygma-code-head">
        <span class="zygma-code-lang">{{ $label ?? Highlighter::label($lang) }}</span>
        <button type="button" class="zygma-code-copy"
                x-on:click="navigator.clipboard.writeText($refs.code.innerText).then(() => { copied = true; setTimeout(() => copied = false, 1600) })"
                x-bind:aria-label="copied ? @js(__('zygma-ui::code.copied')) : @js(__('zygma-ui::code.copy'))">
            <svg x-show="! copied" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="14" height="14" x="8" y="8" rx="2"/><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"/></svg>
            <svg x-show="copied" x-cloak viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
            <span x-text="copied ? @js(__('zygma-ui::code.copied')) : @js(__('zygma-ui::code.copy'))">{{ __('zygma-ui::code.copy') }}</span>
        </button>
    </figcaption>
    <pre class="zygma-code-body"><code x-ref="code">{!! Highlighter::highlight($code, $lang) !!}</code></pre>
</figure>
