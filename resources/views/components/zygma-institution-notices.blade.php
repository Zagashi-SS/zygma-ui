{{--
    Lo que la administración resolvió de las solicitudes de institución, en
    el diálogo que la aplicación abre al iniciar sesión. Tiene dos caras, y
    se pinta una: con `requests`, la de la administración; si no, la del
    usuario.

    La del usuario recorre `items` de uno en uno, en grande, como una carta:
    «Sí, es este» a la que ya está en el catálogo (`ready`) y «Entendido» a
    la que no se agregó (`declined`). Responder corre `answer-action` con el
    id y pasa a la siguiente; la caja toma el tono de la de enfrente. El
    recorrido vive en Alpine (`wire:ignore`): da igual si la aplicación quita
    la leída de `items` o la deja.

    La de la administración: cuántas hay por revisar, el nombre que escribió
    cada usuario y a qué institución del catálogo se parece. Una sola acción,
    Revisar, que corre `review-action`.

    La X, Escape y el telón corren `dismiss` sin marcar nada. Detrás va la
    rueda de x-zygma-institution-request, que gira una muesca por respuesta.
--}}
@props([
    'open' => false,
    // Métodos públicos del componente de Livewire. `answer-action` recibe el id.
    'dismiss' => null,
    'answerAction' => null,
    'reviewAction' => null,
    // Cada uno: id, tone (ready o declined), title, message y match.
    'items' => [],
    // Cada una: name y match. El match de los dos es null, o name, logo
    // (una URL) y color (el de su marca).
    'requests' => [],
    'title' => null,
    // Prefijo de los id: dos en la misma pantalla necesitan uno distinto.
    'name' => 'zygma-institution-notices',
])

@php
    $Js = \Illuminate\Support\Js::class;
    $items = array_values(collect($items)->all());
    $requests = array_values(collect($requests)->all());
    $admin = $requests !== [];

    $t = fn (string $clave): string => __("zygma-ui::institution-notices.$clave");
    $trazo = 'viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"';

    // `declined` no es un error: su tinte es neutro.
    $tono = fn (array $aviso): string => ($aviso['tone'] ?? null) === 'declined' ? 'declined' : 'ready';
    $tintas = ['ready' => 'var(--ui-success)', 'declined' => 'oklch(0.62 0.01 260)'];
    $textos = ['ready' => 'text-success', 'declined' => 'text-content-muted'];
    $iconos = [
        'ready' => '<path d="M3.85 8.62a4 4 0 0 1 4.78-4.77 4 4 0 0 1 6.74 0 4 4 0 0 1 4.78 4.78 4 4 0 0 1 0 6.74 4 4 0 0 1-4.77 4.78 4 4 0 0 1-6.75 0 4 4 0 0 1-4.78-4.77 4 4 0 0 1 0-6.76Z"/><path d="m16 9-5.5 5.5L8 12"/>',
        'declined' => '<path d="m13.5 8.5-5 5"/><path d="m8.5 8.5 5 5"/><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
    ];

    // La primera letra que se ve, como en x-zygma-avatar.
    $inicial = function (?string $nombre): string {
        $nombre = trim((string) $nombre) ?: '?';

        return mb_strtoupper(function_exists('grapheme_substr') ? (string) grapheme_substr($nombre, 0, 1) : mb_substr($nombre, 0, 1));
    };
    // La marca sin su bloque de color: la inicial en el color, sobre un tinte suyo.
    $tinte = fn (string $color, int $fondo = 11): string => "background: color-mix(in oklab, $color {$fondo}%, transparent); color: color-mix(in oklab, $color 72%, var(--ui-content, currentColor)); box-shadow: inset 0 0 0 1px color-mix(in oklab, $color 22%, transparent)";

    $primero = $items[0] ?? [];
    $respuestas = ['ready' => $t('yes'), 'declined' => $t('understood')];
@endphp

@if ($open && ($admin || $items !== []))
    <div
        {{-- La lista se lee de la caja, que lleva `wire:ignore`: si viniera en
             este atributo, cambiaría al quitar la leída y Alpine empezaría el
             recorrido otra vez. --}}
        x-data="{
            orden: [], tonos: {}, respondidas: [],
            init() {
                this.orden = JSON.parse(this.$refs.caja.dataset.orden ?? '[]');
                this.tonos = JSON.parse(this.$refs.caja.dataset.tonos ?? '{}');
            },
            // La de enfrente: la primera sin responder. Con todas respondidas se
            // queda la última, hasta que la aplicación cierre.
            get actual() { return this.orden.find((id) => ! this.respondidas.includes(id)) ?? this.orden[this.orden.length - 1] },
            responder() {
                const id = this.actual;
                if (this.respondidas.includes(id)) { return }
                this.respondidas.push(id);
                @if ($answerAction) this.$wire.{{ $answerAction }}(id); @endif
            },
        }"
        x-init="$nextTick(() => ($el.querySelector('[autofocus]') ?? $refs.caja).focus())"
        {{-- Escape de un `<dialog>` modal abierto encima es suyo, no de esta caja. --}}
        @if ($dismiss) x-on:keydown.escape.window="document.querySelector('dialog:modal') || $wire.{{ $dismiss }}()" @endif
        {{ $attributes->class('fixed inset-0 z-50 flex items-end justify-center sm:items-center sm:p-6') }}
        role="dialog" aria-modal="true" aria-labelledby="{{ $name }}-title"
    >
        @include('zygma-ui::parts.hojas.dialog')
        @include('zygma-ui::parts.hojas.panel')

        <div
            class="zygma-dialog-backdrop absolute inset-0 transition-opacity duration-200 ease-out starting:opacity-0"
            @if ($dismiss) wire:click="{{ $dismiss }}" @endif
            aria-hidden="true"
        ></div>

        {{-- La superficie de x-zygma-institution-request. Entra con
             `@starting-style`: x-show la enseña en el siguiente cuadro, y el
             foco mandado antes caería sobre algo oculto. --}}
        <div
            x-ref="caja"
            tabindex="-1"
            @if ($admin)
                style="--zygma-panel-tinta: var(--ui-primary-500)"
            @else
                wire:ignore
                data-orden="{{ json_encode(array_column($items, 'id')) }}"
                data-tonos="{{ json_encode((object) collect($items)->mapWithKeys(fn (array $aviso): array => [$aviso['id'] => $tono($aviso)])->all()) }}"
                style="--zygma-panel-tinta: {{ $tintas[$tono($primero)] }}"
                x-bind:style="`--zygma-panel-tinta: ${ {{ $Js::from($tintas) }}[tonos[actual]] }`"
            @endif
            class="zygma-dialog-chrome zygma-panel-glow zygma-dialog-dawn transition-[opacity,translate,scale] duration-300 ease-[cubic-bezier(0.16,1,0.3,1)] motion-safe:starting:translate-y-4 starting:opacity-0 sm:motion-safe:starting:translate-y-2 sm:motion-safe:starting:scale-[0.98] relative flex max-h-[calc(100dvh-1rem)] w-full max-w-lg flex-col overflow-hidden rounded-t-2xl border border-line
                   shadow-[0_24px_64px_-16px_rgba(0,0,0,0.45)] backdrop-blur-md focus:outline-none sm:max-h-[calc(100dvh-3rem)] sm:rounded-2xl
                   dark:shadow-[0_28px_72px_-18px_rgba(0,0,0,0.8)]"
        >
            @if ($admin)
                <div class="relative min-h-0 flex-1 overflow-x-hidden overflow-y-auto px-6 pt-7 pb-6 sm:px-9" data-face="review">
                    @include('zygma-ui::parts.rueda', ['clase' => '-top-24 -right-24 size-72', 'giro' => '0', 'luz' => 'var(--zygma-panel-tinta)'])
                    <div class="relative">
                        <x-zygma-tile size="lg" :halo="true" class="text-(--ui-primary-500)">
                            <svg {!! $trazo !!} stroke-width="2"><polyline points="22 12 16 12 14 15 10 15 8 12 2 12"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/></svg>
                        </x-zygma-tile>
                        <h2 id="{{ $name }}-title" class="mt-5 max-w-[24ch] pr-8 text-xl font-semibold tracking-[-0.015em] text-balance text-content">{{ $title ?? trans_choice('zygma-ui::institution-notices.review_title', count($requests)) }}</h2>
                        <p class="mt-1.5 mb-5 max-w-[44ch] text-sm text-pretty text-content-muted">{{ trans_choice('zygma-ui::institution-notices.review_description', count($requests)) }}</p>

                        {{-- El nombre que escribió el usuario y a qué institución
                             se parece, con su marca en chico. --}}
                        <ul class="divide-y divide-line overflow-hidden rounded-xl bg-panel-alt/60 ring-1 ring-line ring-inset">
                            @foreach ($requests as $solicitud)
                                @php
                                    $parecida = $solicitud['match'] ?? null;
                                    $color = \Zygma\Ui\Support\Color::css($parecida['color'] ?? null);
                                @endphp
                                <li class="flex items-center gap-3 px-3.5 py-3" data-request>
                                    <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-panel text-sm font-semibold text-content-muted ring-1 ring-line ring-inset" aria-hidden="true">{{ $inicial($solicitud['name'] ?? '') }}</span>
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-sm font-semibold text-content">{{ $solicitud['name'] ?? '' }}</p>
                                        <p class="mt-0.5 flex min-w-0 items-center gap-1.5 text-xs text-content-muted">
                                            @if ($parecida)
                                                <span class="shrink-0">{{ $t('looks_like') }}</span>
                                                @if (filled($parecida['logo'] ?? null))
                                                    <img src="{{ $parecida['logo'] }}" alt="" class="size-4 shrink-0 rounded object-contain">
                                                @else
                                                    <span @class(['flex size-4 shrink-0 items-center justify-center rounded text-[10px] font-semibold', 'bg-panel ring-1 ring-line ring-inset' => ! $color])
                                                          @if ($color) style="{{ $tinte($color, 12) }}" @endif aria-hidden="true">{{ $inicial($parecida['name'] ?? '') }}</span>
                                                @endif
                                                <span class="truncate font-medium text-content">{{ $parecida['name'] ?? '' }}</span>
                                            @else
                                                {{ $t('no_match') }}
                                            @endif
                                        </p>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>

                @if ($reviewAction)
                    <footer class="relative flex justify-end border-t border-line/70 px-5 py-3.5 sm:px-8">
                        <x-zygma-btn variant="primary" type="button" autofocus wire:click="{{ $reviewAction }}" data-review>
                            {{ $t('review') }}
                            <svg {!! $trazo !!} stroke-width="2" class="size-4"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                        </x-zygma-btn>
                    </footer>
                @endif
            @else
                <div class="relative min-h-0 flex-1 overflow-x-hidden overflow-y-auto px-6 pt-7 pb-8 sm:px-9">
                    @include('zygma-ui::parts.rueda', ['clase' => '-top-24 -right-24 size-72 sm:top-1/2 sm:-right-24 sm:-translate-y-1/2', 'giro' => 'respondidas.length * 30', 'luz' => 'var(--zygma-panel-tinta)'])
                    <h2 id="{{ $name }}-title" class="relative text-xs font-medium text-content-muted">{{ $title ?? $t('title') }}</h2>

                    {{-- Todas en la misma celda: la caja mide lo que la más alta y no
                         salta al pasar. La respondida sale a la izquierda y la
                         siguiente entra por la derecha. --}}
                    <div class="relative mt-6 grid">
                        @foreach ($items as $n => $aviso)
                            @php
                                $id = $Js::from($aviso['id']);
                                $marca = $aviso['match'] ?? null;
                                $color = \Zygma\Ui\Support\Color::css($marca['color'] ?? null);
                                $suyo = $tono($aviso);
                            @endphp
                            <article class="col-start-1 row-start-1 transition duration-300 ease-out" data-item="{{ $suyo }}"
                                     x-bind:class="actual === {{ $id }} ? '' : (respondidas.includes({{ $id }}) ? 'pointer-events-none -translate-x-6 opacity-0' : 'pointer-events-none translate-x-6 opacity-0')"
                                     x-bind:inert="actual !== {{ $id }}"
                                     @if ($n > 0) x-cloak @endif>
                                {{-- La institución, como la fila de «¿Es este?»: el logo, o
                                     la inicial en el color de su marca, o en gris. El sello
                                     de la esquina dice el tono. Sin institución, el tono
                                     ocupa la caja. --}}
                                <span class="relative flex size-14" aria-hidden="true">
                                    @if (filled($marca['logo'] ?? null))
                                        <img src="{{ $marca['logo'] }}" alt="" class="size-full rounded-2xl bg-panel object-contain p-1.5 ring-1 ring-line ring-inset">
                                    @elseif ($marca)
                                        <span @class(['flex size-full items-center justify-center rounded-2xl text-xl font-semibold', 'bg-panel-alt text-content-muted ring-1 ring-line ring-inset' => ! $color])
                                              @if ($color) style="{{ $tinte($color) }}" @endif>{{ $inicial($marca['name'] ?? '') }}</span>
                                    @else
                                        <span class="flex size-full items-center justify-center rounded-2xl {{ $textos[$suyo] }}"
                                              style="background: color-mix(in oklab, currentColor 10%, transparent); box-shadow: inset 0 0 0 1px color-mix(in oklab, currentColor 24%, transparent)">
                                            <svg {!! $trazo !!} stroke-width="2" class="size-6">{!! $iconos[$suyo] !!}</svg>
                                        </span>
                                    @endif
                                    @if ($marca)
                                        <span class="absolute -right-1.5 -bottom-1.5 flex size-6 items-center justify-center rounded-full bg-panel shadow-sm ring-1 ring-line {{ $textos[$suyo] }}">
                                            <svg {!! $trazo !!} stroke-width="2" class="size-3.5">{!! $iconos[$suyo] !!}</svg>
                                        </span>
                                    @endif
                                </span>
                                <p class="mt-6 text-xs font-semibold {{ $textos[$suyo] }}">{{ $t('tones.'.$suyo) }}</p>
                                <h3 class="mt-1.5 max-w-[24ch] text-2xl font-semibold tracking-[-0.02em] text-balance text-content">{{ $aviso['title'] ?? '' }}</h3>
                                @if (filled($aviso['message'] ?? null))
                                    <p class="mt-2 max-w-[40ch] text-sm leading-relaxed text-pretty text-content-muted">{{ $aviso['message'] }}</p>
                                @endif
                            </article>
                        @endforeach
                    </div>
                </div>

                <footer class="relative flex items-center gap-3 border-t border-line/70 px-5 py-3.5 sm:px-8">
                    @if (count($items) > 1)
                        <p class="text-xs text-content-subtle tabular-nums"
                           x-text="{{ $Js::from($t('of')) }}.replace(':n', orden.indexOf(actual) + 1).replace(':total', orden.length)">{{ __('zygma-ui::institution-notices.of', ['n' => 1, 'total' => count($items)]) }}</p>
                    @endif
                    <x-zygma-btn variant="primary" type="button" class="ml-auto" autofocus x-on:click="responder()" data-answer>
                        <span x-text="{{ $Js::from($respuestas) }}[tonos[actual]]">{{ $respuestas[$tono($primero)] }}</span>
                    </x-zygma-btn>
                </footer>
            @endif

            {{-- Al final del orden: el foco abre en la respuesta, no en cerrar. --}}
            @if ($dismiss)
                <button type="button" wire:click="{{ $dismiss }}" aria-label="{{ $t('close') }}" data-close
                        class="absolute top-3 right-3 z-10 flex size-8 cursor-pointer items-center justify-center rounded-lg text-content-subtle transition-colors hover:bg-content/5 hover:text-content focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-(--ui-primary-500)">
                    <svg {!! $trazo !!} stroke-width="2" class="size-4"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                </button>
            @endif
        </div>
    </div>
@endif
