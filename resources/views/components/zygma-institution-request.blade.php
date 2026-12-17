{{--
    Pedir una institución que no está en el catálogo: «¿No encuentras tu
    banco?». Lleva el nombre, el sitio y el tipo. Mientras se escribe el
    nombre, la aplicación busca en su catálogo y, si da con ella, la ofrece
    como una fila del catálogo: la marca, solo en su logo o su inicial.

    Es un diálogo de Livewire, como el de x-zygma-dialog: `open` lo pinta y
    `dismiss` lo cierra (Escape, el telón, Cancelar y Listo). Viaja en un
    arreglo con un `wire:model` por clave, como x-zygma-address: `name` con
    `live.debounce.300ms` y `website` con `live.blur`, porque la aplicación
    busca por los dos, y `type` sin modificadores. `type` vacío es «No sé».
    Los errores salen por clave (`solicitud.name`, `solicitud.type`).

    `match` es lo que encontró la aplicación: null, o `name`, `logo` (una
    URL), `color` (de la marca) y `detail`, un dato corto como el dominio.
    «Sí, es este» corre `match-action`. Con `sent`, la confirmación ocupa el lugar del
    formulario.

    A la derecha de la cabecera va la rueda de una caja fuerte: gira una
    muesca por tecla, como quien marca la combinación, y su índice se enciende
    con la coincidencia. Con movimiento reducido no gira.
--}}
@props([
    'open' => false,
    // Métodos públicos del componente de Livewire.
    'dismiss' => null,
    'matchAction' => null,
    'match' => null,
    'sent' => false,
    // Valor y rótulo; '' es «No sé». Los cinco de fábrica traen su icono de
    // lucide, y uno que no esté entre ellos lleva el de una institución.
    'types' => null,
    'title' => null,
    'description' => null,
    'tone' => 'info',
    // Prefijo de los id: dos en la misma pantalla necesitan uno distinto.
    'name' => 'zygma-institution-request',
])

@php
    $base = (string) $attributes->whereStartsWith('wire:model')->first();
    $errors ??= new \Illuminate\Support\ViewErrorBag;

    // Va dentro del nombre de una variable de CSS: solo los cuatro tonos.
    $tone = in_array($tone, ['info', 'success', 'warning', 'danger'], true) ? $tone : 'info';
    $color = \Zygma\Ui\Support\Color::css($match['color'] ?? null);

    $t = fn (string $clave): string => __("zygma-ui::institution-request.$clave");
    $types ??= __('zygma-ui::institution-request.types');

    // Los del tipo van por nombre a x-zygma-choice, que sin `svg()` pone la
    // inicial. El de la cabecera, en línea: ese no puede faltar.
    $iconosTipo = [
        '' => 'lucide-circle-help',
        'bank' => 'lucide-landmark',
        'fintech' => 'lucide-smartphone',
        'credit_union' => 'lucide-users-round',
        'wallet' => 'lucide-wallet',
    ];
    $trazo = 'viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"';
    $institucion = '<path d="M10 18v-7"/><path d="M11.119 2.205a2 2 0 0 1 1.762 0l7.84 3.846A.5.5 0 0 1 20.5 7h-17a.5.5 0 0 1-.22-.949z"/><path d="M14 18v-7"/><path d="M18 18v-7"/><path d="M3 22h18"/><path d="M6 18v-7"/>';

    // La inicial de la sugerida sin logo: la primera letra que se ve, como en
    // x-zygma-avatar.
    $nombreMatch = trim((string) ($match['name'] ?? '')) ?: '?';
    $inicial = mb_strtoupper(function_exists('grapheme_substr') ? (string) grapheme_substr($nombreMatch, 0, 1) : mb_substr($nombreMatch, 0, 1));
@endphp

@if ($open)
    <div
        x-data="{ giro: 0 }"
        x-init="$nextTick(() => ($el.querySelector('[autofocus]') ?? $refs.caja).focus())"
        {{-- Escape de un `<dialog>` modal abierto encima es suyo, no de esta caja. --}}
        @if ($dismiss) x-on:keydown.escape.window="document.querySelector('dialog:modal') || $wire.{{ $dismiss }}()" @endif
        {{ $attributes->whereDoesntStartWith(['wire:model', 'wire:submit'])->class('fixed inset-0 z-50 flex items-end justify-center sm:items-center sm:p-6') }}
        role="dialog" aria-modal="true" aria-labelledby="{{ $name }}-title"
    >
        @include('zygma-ui::parts.hojas.dialog')
        @include('zygma-ui::parts.hojas.panel')

        <div
            class="zygma-dialog-backdrop absolute inset-0 transition-opacity duration-200 ease-out starting:opacity-0"
            @if ($dismiss) wire:click="{{ $dismiss }}" @endif
            aria-hidden="true"
        ></div>

        {{-- La superficie de los demás diálogos, con el amanecer de su tono. En
             el celular sube desde abajo, como una hoja. Entra con
             `@starting-style` y no con `x-show`: x-show la enseña en el
             siguiente cuadro, y el foco mandado antes cae sobre algo oculto. --}}
        <div
            x-ref="caja"
            tabindex="-1"
            style="--zygma-panel-tinta: var(--ui-{{ $tone }})"
            class="zygma-dialog-chrome zygma-panel-glow zygma-dialog-dawn transition-[opacity,translate,scale] duration-300 ease-[cubic-bezier(0.16,1,0.3,1)] motion-safe:starting:translate-y-4 starting:opacity-0 sm:motion-safe:starting:translate-y-2 sm:motion-safe:starting:scale-[0.98] relative flex max-h-[calc(100dvh-1rem)] w-full max-w-xl flex-col overflow-hidden rounded-t-2xl border border-line
                   shadow-[0_24px_64px_-16px_rgba(0,0,0,0.45)] backdrop-blur-md focus:outline-none sm:max-h-[calc(100dvh-3rem)] sm:rounded-2xl
                   dark:shadow-[0_28px_72px_-18px_rgba(0,0,0,0.8)]"
        >
            @if ($sent)
                <div class="flex flex-col items-center px-8 py-14 text-center" data-sent>
                    <span class="flex size-14 items-center justify-center rounded-full bg-success/10 text-success ring-8 ring-success/5" aria-hidden="true">
                        <svg {!! $trazo !!} stroke-width="2" class="size-6"><path d="M20 6 9 17l-5-5"/></svg>
                    </span>
                    <h2 id="{{ $name }}-title" class="mt-6 text-lg font-semibold tracking-[-0.01em] text-content">{{ $t('sent_title') }}</h2>
                    <p class="mt-1.5 max-w-[34ch] text-sm text-pretty text-content-muted"
                       x-text="{{ \Illuminate\Support\Js::from($t('sent_detail')) }}.replace(':name', String($wire.$get({{ \Illuminate\Support\Js::from($base.'.name') }}) ?? '').trim())"></p>
                    @if ($dismiss)
                        <x-zygma-btn class="mt-7" variant="secondary" type="button" wire:click="{{ $dismiss }}" x-init="$nextTick(() => $el.focus())">{{ $t('done') }}</x-zygma-btn>
                    @endif
                </div>
            @else
                {{-- El pie va dentro del formulario: así el botón es su envío y
                     Livewire lo desactiva mientras viaja. --}}
                <form id="{{ $name }}-form" {{ $attributes->whereStartsWith('wire:submit') }} novalidate class="flex min-h-0 flex-1 flex-col">
                    <div class="min-h-0 flex-1 overflow-y-auto">
                        <header class="relative overflow-hidden px-6 pt-8 pb-7 sm:px-9">
                            {{-- La rueda: gira una muesca por tecla, y su índice se
                                 enciende con la coincidencia. --}}
                            @include('zygma-ui::parts.rueda', [
                                'clase' => '-top-24 -right-24 size-72 sm:top-1/2 sm:-right-24 sm:-translate-y-1/2',
                                'giro' => 'giro',
                                'luz' => $match ? "var(--ui-$tone)" : null,
                            ])

                            <div class="relative max-w-[30rem]">
                                <x-zygma-tile :tone="$tone" size="lg" :halo="true">
                                    <svg {!! $trazo !!} stroke-width="2">{!! $institucion !!}</svg>
                                </x-zygma-tile>
                                <h2 id="{{ $name }}-title" class="mt-5 text-2xl font-semibold tracking-[-0.02em] text-balance text-content">{{ $title ?? $t('title') }}</h2>
                                <p class="mt-2 max-w-[44ch] text-sm leading-relaxed text-pretty text-content-muted">{{ $description ?? $t('description') }}</p>
                            </div>
                        </header>

                        <div class="space-y-6 px-6 pt-2 pb-8 sm:px-9">
                            <div>
                                <x-zygma-input id="{{ $name }}-name" :label="$t('name')" :placeholder="$t('name_placeholder')" required autofocus autocomplete="off"
                                              wire:model.live.debounce.300ms="{{ $base }}.name" x-on:input="giro += 30" />

                                @if ($match)
                                    {{-- Una fila del catálogo, gris tenue y con el borde
                                         de los campos: el color de un banco ajeno no
                                         tiñe el formulario. Sin logo, la inicial en el
                                         color de la marca sobre un tinte suyo. Aparece
                                         con `@starting-style`, sin JavaScript. --}}
                                    <div class="mt-3 transition duration-300 ease-out motion-safe:starting:translate-y-1 starting:opacity-0" data-match>
                                        <div class="flex items-center gap-3 rounded-xl bg-panel-alt/70 p-3 ring-1 ring-line ring-inset">
                                            @if (blank($match['logo'] ?? null) && $color)
                                                <span class="flex size-9 shrink-0 items-center justify-center rounded-lg text-sm font-semibold" aria-hidden="true"
                                                      style="background: color-mix(in oklab, {{ $color }} 11%, transparent); color: color-mix(in oklab, {{ $color }} 72%, var(--ui-content, currentColor)); box-shadow: inset 0 0 0 1px color-mix(in oklab, {{ $color }} 22%, transparent)">{{ $inicial }}</span>
                                            @else
                                                <x-zygma-avatar square size="md" class="shrink-0" :label="$match['name'] ?? ''" :image="$match['logo'] ?? null" />
                                            @endif
                                            <div class="min-w-0 flex-1">
                                                <p class="text-xs text-content-muted">{{ $t('is_it') }}</p>
                                                <p class="truncate text-sm font-semibold text-content">{{ $match['name'] ?? '' }}</p>
                                                <p class="mt-0.5 flex items-center gap-1 text-xs text-content-muted">
                                                    <svg {!! $trazo !!} stroke-width="2" class="size-3.5 shrink-0 text-success"><path d="M3.85 8.62a4 4 0 0 1 4.78-4.77 4 4 0 0 1 6.74 0 4 4 0 0 1 4.78 4.78 4 4 0 0 1 0 6.74 4 4 0 0 1-4.77 4.78 4 4 0 0 1-6.75 0 4 4 0 0 1-4.78-4.77 4 4 0 0 1 0-6.76Z"/><path d="m16 9-5.5 5.5L8 12"/></svg>
                                                    <span class="shrink-0">{{ $t('in_catalog') }}</span>
                                                    @if (filled($match['detail'] ?? null))
                                                        {{-- En el celular no cabe junto al botón: se queda la línea que importa. --}}
                                                        <span class="mx-1 h-3 w-px shrink-0 bg-line max-sm:hidden" aria-hidden="true"></span>
                                                        <span class="min-w-0 truncate max-sm:hidden">{{ $match['detail'] }}</span>
                                                    @endif
                                                </p>
                                            </div>
                                            @if ($matchAction)
                                                <x-zygma-btn size="sm" variant="secondary" type="button" wire:click="{{ $matchAction }}">{{ $t('yes') }}</x-zygma-btn>
                                            @endif
                                        </div>
                                        <p class="mt-1.5 px-1 text-xs text-content-subtle">{{ $t('if_not') }}</p>
                                    </div>
                                @endif
                            </div>

                            <x-zygma-input id="{{ $name }}-website" :label="$t('website')" :hint="$t('website_hint')" prefix="https://"
                                          :placeholder="$t('website_placeholder')" autocomplete="off" inputmode="url"
                                          wire:model.live.blur="{{ $base }}.website" />

                            {{-- Las tarjetas de x-zygma-choice, las de elegir el tipo
                                 al registrar una institución: radios nativos, así
                                 que las flechas, un solo punto de tabulación y
                                 `wire:model` salen gratis. --}}
                            <fieldset>
                                <legend class="mb-2.5 text-sm font-medium text-content">{{ $t('type') }}</legend>
                                <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                                    @foreach ($types as $valor => $rotulo)
                                        <x-zygma-choice tone="primary" :name="$name.'-type'" :value="(string) $valor" :title="$rotulo"
                                                       :icon="$iconosTipo[$valor] ?? 'lucide-landmark'" wire:model="{{ $base }}.type"
                                                       data-type="{{ $valor === '' ? 'unknown' : $valor }}" />
                                    @endforeach
                                </div>
                                @if ($errors->has($base.'.type'))
                                    <p class="mt-1.5 text-xs text-danger">{{ $errors->first($base.'.type') }}</p>
                                @endif
                            </fieldset>
                        </div>
                    </div>

                    <footer class="flex items-center justify-end gap-2 border-t border-line bg-panel-alt/40 px-6 py-4 sm:px-9">
                        @if ($dismiss)
                            <x-zygma-btn variant="ghost" type="button" wire:click="{{ $dismiss }}">{{ $t('cancel') }}</x-zygma-btn>
                        @endif
                        <x-zygma-btn variant="primary" type="submit">
                            <x-slot:icon><svg {!! $trazo !!} stroke-width="2" class="size-3.5 shrink-0"><path d="M14.536 21.686a.5.5 0 0 0 .937-.024l6.5-19a.496.496 0 0 0-.635-.635l-19 6.5a.5.5 0 0 0-.024.937l7.93 3.18a2 2 0 0 1 1.112 1.11z"/><path d="m21.854 2.147-10.94 10.939"/></svg></x-slot:icon>
                            {{ $t('send') }}
                        </x-zygma-btn>
                    </footer>
                </form>
            @endif
        </div>
    </div>
@endif
