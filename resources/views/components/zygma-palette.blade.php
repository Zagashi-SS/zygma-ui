@props([
    // La URL del índice, en el formato del paquete: groups, entries, scopes,
    // suggestions e icons. La paleta lo descarga la primera vez que se abre y
    // lo recorre en el navegador.
    'index',
    // La URL que busca en el texto. Recibe `q` y `scope` y devuelve
    // `results`. Sin ella, la paleta solo recorre el índice.
    'text' => null,
    // La URL de la IA. Recibe un POST con `q` y `scope`. Sin ella no hay fila
    // ni respuesta de IA.
    'ask' => null,
    // Los caracteres a partir de los que se pregunta al servidor.
    'min' => 2,
    // El prefijo de las claves de `localStorage` para lo reciente y lo fijado.
    'storage' => 'palette',
    // El nombre del diálogo y el texto del campo. Sin ellos, los del paquete.
    'title' => null,
    'placeholder' => null,
    // Las insignias que puede llevar una entrada en `badge`: clave => label,
    // y si se quiere tone e icon, los del distintivo del paquete.
    'badges' => [],
])
{{--
    La paleta de búsqueda (DUI-72): un `dialog` nativo abierto con
    `showModal()`, que trae la capa superior, el foco atrapado, Esc y el telón
    sin una línea de JavaScript. `closedby="any"` añade el clic fuera donde el
    navegador lo entiende, y donde no lo hace el `click.self`.

    Se abre con Ctrl K o Cmd K, con la barra fuera de un campo, y con el
    evento `zygma-palette-open`, que lanza el disparador o cualquier botón de
    la página. Si el evento trae `scope`, la clave de un alcance del índice,
    abre buscando solo dentro de él.

    Va en el layout, una sola vez y fuera de todo componente de Livewire: así
    un render no la cierra ni la vacía, y su hoja y su JS se pintan una vez.

    Cada fila tiene la forma de un tema del panel lateral: el panel chico con
    la luz de la esquina, el icono en su cuadro, título, subtítulo e insignia.
    Las filas nacen en el navegador, así que llevan las clases del panel y del
    cuadro, y la paleta trae sus hojas.

    La respuesta de la IA ocupa el sitio de la lista. Su texto se pinta como
    texto y nunca como HTML; una cita es un enlace solo si su número está
    entre las fuentes que mandó la aplicación.
--}}
@php
    $t = __('zygma-ui::palette');

    $trazo = 'viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"';
    $svg = fn (string $trazos): string => "<svg {$trazo}>{$trazos}</svg>";
    $iconos = [
        'search' => $svg('<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>'),
        'x' => $svg('<path d="M18 6 6 18"/><path d="m6 6 12 12"/>'),
        'star' => $svg('<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>'),
        'back' => $svg('<path d="m12 19-7-7 7-7"/><path d="M19 12H5"/>'),
    ];

    // Los iconos que pinta el navegador y no la aplicación: el del texto, el
    // de la IA, el de «Ver los 12» y el de una fuente.
    $propios = [
        'zygma:text' => $svg('<path d="M17 6.1H3"/><path d="M21 12.1H3"/><path d="M15.1 18H3"/>'),
        'zygma:sparkles' => $svg('<path d="M9.937 15.5A2 2 0 0 0 8.5 14.063l-6.135-1.582a.5.5 0 0 1 0-.962L8.5 9.936A2 2 0 0 0 9.937 8.5l1.582-6.135a.5.5 0 0 1 .963 0L14.063 8.5A2 2 0 0 0 15.5 9.937l6.135 1.581a.5.5 0 0 1 0 .964L15.5 14.063a2 2 0 0 0-1.437 1.437l-1.582 6.135a.5.5 0 0 1-.963 0z"/><path d="M20 3v4"/><path d="M22 5h-4"/>'),
        'zygma:chevron' => $svg('<path d="m6 9 6 6 6-6"/>'),
        'zygma:file' => $svg('<path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M16 13H8"/><path d="M16 17H8"/>'),
    ];

    $textos = collect($t)
        ->only(['count_one', 'count_many', 'show_all', 'pin', 'unpin', 'forget', 'remove_scope', 'no_results', 'ask_row', 'ask_sub', 'ask_no_sources', 'ask_limit', 'ask_unavailable'])
        ->merge(collect($t['groups'])->mapWithKeys(fn (string $texto, string $clave): array => ["group_{$clave}" => $texto]))
        ->merge(collect($t['announce'])->mapWithKeys(fn (string $texto, string $clave): array => ["announce_{$clave}" => $texto]))
        ->all();

    $datos = [
        'index' => $index,
        'text' => $text,
        'ask' => $ask,
        'min' => (int) $min,
        'storage' => $storage,
        'icons' => $propios,
        't' => $textos,
    ];

    $nombre = $title ?? $t['title'];

    $insignias = collect($badges)->map(fn (mixed $insignia): array => is_array($insignia) ? $insignia : ['label' => $insignia]);
@endphp

{{-- Los datos van como JSON en su propia etiqueta y no dentro de un literal
     de JavaScript, donde escapados pesarían el triple. --}}
<script type="application/json" data-zygma-palette>{!! json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR) !!}</script>

@foreach ($insignias as $clave => $insignia)
    <template data-zygma-palette-badge="{{ $clave }}"><x-zygma-badge :tone="$insignia['tone'] ?? null" :icon="$insignia['icon'] ?? null">{{ $insignia['label'] ?? $clave }}</x-zygma-badge></template>
@endforeach

@include('zygma-ui::parts.hojas.palette')
@once
    {{-- Las hojas del panel y del cuadro: las filas llevan sus clases. Si la
         página ya las trae, se repiten reglas iguales y no cambia nada. --}}
    <style>{!! app('zygma-ui.panel-styles') !!}{!! app('zygma-ui.tile-styles') !!}</style>
    <script>{!! app('zygma-ui.palette') !!}</script>
@endonce

<dialog
    {{ $attributes->class('zygma-palette') }}
    id="zygma-palette"
    aria-label="{{ $nombre }}"
    closedby="any"
    x-data="zygmaPalette"
    x-on:keydown.window="shortcut($event)"
    x-on:zygma-palette-open.window="open($event.detail || {})"
    x-on:zygma-palette-warm.window="loadIndex()"
    x-on:close="onClose()"
    x-on:click.self="close()"
>
    <div class="zygma-palette-head">
        <div class="zygma-palette-field">
            <span class="zygma-palette-field-icon">{!! $iconos['search'] !!}</span>

            <span class="zygma-palette-scope" x-show="scope" x-cloak>
                <span class="zygma-palette-scope-name" x-text="scopeLabel"></span>
                <button
                    type="button"
                    tabindex="-1"
                    aria-keyshortcuts="Backspace"
                    x-bind:aria-label="say('remove_scope', { name: scopeLabel })"
                    x-on:click="clearScope(); $refs.field.focus()"
                >{!! $iconos['x'] !!}</button>
            </span>

            <input
                x-ref="field"
                id="zygma-palette-field"
                class="zygma-palette-input"
                type="text"
                role="combobox"
                aria-autocomplete="list"
                aria-controls="zygma-palette-list"
                aria-label="{{ $nombre }}"
                x-bind:aria-expanded="opened"
                x-bind:aria-activedescendant="active && !answer ? optionId(active) : null"
                autocomplete="off"
                autocapitalize="off"
                spellcheck="false"
                enterkeyhint="search"
                placeholder="{{ $placeholder ?? $t['placeholder'] }}"
                x-model="q"
                x-on:input="onInput()"
                x-on:keydown="onKey($event)"
                autofocus
            >

            <span class="zygma-palette-field-key" aria-hidden="true"><x-zygma-kbd size="xs" text="Esc" /></span>
            <button type="button" class="zygma-palette-cancel" x-on:click="close()">{{ $t['cancel'] }}</button>
        </div>
    </div>

    <div class="zygma-palette-results" x-show="!answer">
        <p class="zygma-palette-notice" x-show="!store.ready && !error">{{ $t['loading'] }}</p>
        <p class="zygma-palette-notice" x-show="error" x-cloak>{{ $t['error'] }}</p>
        <p class="zygma-palette-notice" x-show="store.ready && searching && !found.length" x-cloak>{{ $t['searching'] }}</p>

        <div class="zygma-palette-empty" x-show="empty" x-cloak>
            <x-zygma-empty cause="filter" size="sm" />
            <p class="zygma-palette-empty-title" x-text="say('no_results', { q: q.trim() })"></p>
            <p class="zygma-palette-empty-sub">{{ $t['no_results_sub'] }}</p>
        </div>

        {{-- Un listbox con un grupo por sección. La fila es un contenedor sin
             rol: dentro van la opción y, fuera de ella, la estrella y la
             equis, que no se tabulan. Se usan con el puntero, con Mayús Enter
             y con Supr. La opción es un enlace de verdad, para que Ctrl o Cmd
             con clic la abra en otra pestaña. --}}
        <div
            class="zygma-palette-list"
            id="zygma-palette-list"
            role="listbox"
            aria-label="{{ $t['results'] }}"
            x-on:mousedown.prevent
        >
            <template x-for="g in groups" x-bind:key="g.key">
                <div role="group" x-bind:aria-labelledby="labelId(g.key)">
                    <div class="zygma-palette-label" role="presentation" x-bind:id="labelId(g.key)">
                        <span class="zygma-palette-label-icon" aria-hidden="true" x-show="g.icon" x-html="icon(g.icon)"></span>
                        <span class="zygma-palette-label-name" x-text="g.label"></span>
                        <span class="zygma-palette-count" x-show="g.counted" x-text="count(g.total)"></span>
                    </div>

                    <template x-for="r in g.rows" x-bind:key="r.key">
                        <div
                            class="zygma-palette-row"
                            role="none"
                            x-bind:class="{
                                'zygma-panel-glow zygma-panel-corner': (r.kind === 'entry' && !r.nested) || r.kind === 'body',
                                'zygma-palette-nested': r.nested,
                                'zygma-palette-plain': r.kind === 'more' || r.kind === 'ask',
                                'zygma-palette-active': active === r.key,
                            }"
                            x-on:mousemove="active = r.key"
                        >
                            <a
                                class="zygma-palette-option"
                                role="option"
                                tabindex="-1"
                                x-bind:id="optionId(r.key)"
                                x-bind:aria-selected="active === r.key"
                                x-bind:href="r.e.url || '#'"
                                x-on:click="onClick($event, r)"
                            >
                                <span class="zygma-tile zygma-tile-sm size-8 rounded-lg" aria-hidden="true" x-show="!r.nested && r.kind !== 'more'" x-html="icon(r.e.icon)"></span>
                                <span class="zygma-palette-small-icon" aria-hidden="true" x-show="r.nested || r.kind === 'more'" x-html="icon(r.e.icon)"></span>
                                <span class="zygma-palette-option-text">
                                    <span class="zygma-palette-option-line">
                                        <span class="zygma-palette-code" x-show="r.e.code" x-text="r.e.code"></span>
                                        <span class="zygma-palette-title" x-bind:class="{ 'zygma-palette-whole': r.whole }" x-html="r.html"></span>
                                    </span>
                                    <span class="zygma-palette-sub" x-show="r.sub" x-text="r.sub"></span>
                                    <span class="zygma-palette-sub zygma-palette-snippet" x-show="r.subHtml" x-html="r.subHtml"></span>
                                </span>
                                <span class="zygma-palette-badge" x-show="r.e.badge" x-html="badge(r.e.badge)"></span>
                            </a>

                            <button
                                type="button"
                                class="zygma-palette-action"
                                tabindex="-1"
                                aria-keyshortcuts="Shift+Enter"
                                x-show="r.pinnable"
                                x-bind:aria-pressed="store.isPinned(r.id)"
                                x-bind:aria-label="say(store.isPinned(r.id) ? 'unpin' : 'pin', { title: name(r) })"
                                x-on:click="togglePin(r)"
                            >{!! $iconos['star'] !!}</button>
                            <button
                                type="button"
                                class="zygma-palette-action"
                                tabindex="-1"
                                aria-keyshortcuts="Delete"
                                x-show="g.key === 'recent'"
                                x-bind:aria-label="say('forget', { title: name(r) })"
                                x-on:click="forget(r)"
                            >{!! $iconos['x'] !!}</button>
                        </div>
                    </template>
                </div>
            </template>
        </div>
    </div>

    <div class="zygma-palette-answer" x-show="answer" x-cloak x-bind:data-status="answer?.status">
        <div class="zygma-palette-answer-head">
            <button type="button" class="zygma-palette-back" x-on:click="backToList()">{!! $iconos['back'] !!}{{ $t['answer']['back'] }}</button>
            <span class="zygma-palette-answer-q" x-text="answer?.q"></span>
        </div>

        <div class="zygma-palette-wait" aria-hidden="true" x-show="answer?.status === 'loading'"><span></span><span></span><span></span></div>
        <p class="zygma-palette-answer-error" x-show="answer?.status === 'error'" x-text="answer?.error"></p>

        <p class="zygma-palette-answer-text" x-show="answer?.text"><template x-for="s in segments" x-bind:key="s.k"><span><a class="zygma-palette-cite" x-show="s.n" x-bind:href="s.url" x-bind:title="s.title" x-text="s.n" x-on:click="store.visit(s.id)"></a><span x-show="!s.n" x-text="s.text"></span></span></template></p>

        <div class="zygma-palette-sources" x-show="answer?.sources.length">
            <div class="zygma-palette-label">
                <span class="zygma-palette-label-name">{{ $t['answer']['sources'] }}</span>
                <span class="zygma-palette-count" x-text="answer?.sources.length"></span>
            </div>
            <template x-for="s in (answer?.sources || [])" x-bind:key="s.n">
                <div class="zygma-palette-row zygma-panel-glow zygma-panel-corner">
                    <a class="zygma-palette-option" x-bind:href="s.url" x-on:click="store.visit(s.id)">
                        <span class="zygma-tile zygma-tile-sm size-8 rounded-lg" aria-hidden="true" x-html="icon('zygma:file')"></span>
                        <span class="zygma-palette-option-text">
                            <span class="zygma-palette-option-line">
                                <span class="zygma-palette-code" x-text="s.n"></span>
                                <span class="zygma-palette-title zygma-palette-whole" x-text="s.title"></span>
                            </span>
                            <span class="zygma-palette-sub" x-show="s.document" x-text="s.document"></span>
                        </span>
                    </a>
                </div>
            </template>
        </div>

        <p class="zygma-palette-note" x-show="answer?.status === 'done'">{{ $t['answer']['note'] }}</p>
    </div>

    {{-- El pie: las teclas. En un teléfono no hay teclado que las pulse y no
         sale. --}}
    <div class="zygma-palette-foot" x-show="!answer">
        <span><x-zygma-kbd size="xs" text="↑" /><x-zygma-kbd size="xs" text="↓" /> {{ $t['keys']['move'] }}</span>
        <span><x-zygma-kbd size="xs" text="↵" /> {{ $t['keys']['open'] }}</span>
        <span><x-zygma-kbd size="xs" text="⇧" /><x-zygma-kbd size="xs" text="↵" /> {{ $t['keys']['pin'] }}</span>
        <span class="zygma-palette-foot-end"><x-zygma-kbd size="xs" text="Esc" /> {{ $t['keys']['close'] }}</span>
    </div>

    <div class="sr-only" role="status" aria-live="polite" x-text="announcement"></div>
</dialog>
