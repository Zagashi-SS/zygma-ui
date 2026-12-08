{{--
    El toast: el recibo de lo que acaba de pasar. Va UNA vez en el layout, al
    final del body; escucha `zygma-toast` en la ventana y pinta lo que `flash()`
    haya dejado en la sesión.

    Lo lanza cualquiera: Livewire con el trait `Zygma\Ui\Concerns\Toasts`
    —`$this->toast()->success('…', '…')->send()`— o Alpine con
    `$dispatch('zygma-toast', { type, title, description, timeout })`.

    Es una pila: el más nuevo al frente y hasta dos asomando. Con el puntero,
    con Tab o con un toque se despliega en lista y los relojes se detienen.
    Dura lo que su tono —éxito 4 s, información 5, aviso 7, error 10— o su
    `timeout`. Se anuncia como `status`, y el error como `alert`.

    Cada aviso deja un recibo en los recientes: hasta cien por pestaña, en
    sessionStorage y por usuario. `<x-zygma-toast-trigger />`, en la barra de
    la aplicación, dice cuántos hay y abre la lista en el sitio de la pila,
    con una × por recibo y «Vaciar».

    Dónde cuelga lo fija el layout con la variable `--zygma-toast-top`, por
    `style` o por clase, que van a la raíz. Con `wire:navigate` los toasts
    vivos se van con la página: lo que deba llegar a la siguiente va con
    `flash()`. Contrato y trampas en la skill `zygma-ui-components`.
--}}
@props([
    // La marca de agua: la URL de una imagen. Sin ella no hay marca, salvo que
    // la hoja de la aplicación defina `--zygma-toast-mark`.
    'mark' => null,
])

@php
    // La URL va dentro de un `url('…')`: lo que podría cerrarlo viaja
    // codificado, y un esquema que no sea de enlace se queda sin marca.
    $marca = \Zygma\Ui\Support\Url::safe($mark);
    $marca = $marca === null ? null : str_replace(
        ['\\', "'", '"', '(', ')', ' ', "\n", "\r"],
        ['%5C', '%27', '%22', '%28', '%29', '%20', '', ''],
        $marca,
    );

    // Lo que lee el motor al arrancar. Va en un `<script>` hijo y no en el
    // `x-data`: lo que dejó `flash()` cambia de una petición a otra.
    $config = [
        'flash' => array_values((array) (app()->bound('session') ? session(\Zygma\Ui\Support\Toast::EVENTO, []) : [])),
        'close' => __('zygma-ui::toast.close'),
        // Los recientes van por usuario: en un equipo compartido, quien entra
        // en la misma pestaña no ve los recibos de quien salió, y el motor
        // borra los suyos al arrancar.
        'owner' => app()->bound('auth') ? (string) auth()->id() : '',
        'remove' => __('zygma-ui::toast.recent_remove'),
        'now' => __('zygma-ui::toast.recent_now'),
    ];

    // Los glifos de Lucide, a mano: el paquete no trae librería de iconos.
    $trazo = 'viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"';
    $glifos = [
        'success' => '<circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/>',
        'error' => '<circle cx="12" cy="12" r="10"/><path d="m15 9-6 6"/><path d="m9 9 6 6"/>',
        'warning' => '<path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4"/><path d="M12 17h.01"/>',
        'info' => '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/>',
    ];

    // El azulejo, igual en el aviso vivo y en su recibo.
    $azulejo = '<span class="zygma-toast-azulejo" aria-hidden="true"><span class="zygma-toast-nivel"><span></span></span>'
        .collect($glifos)->map(fn (string $dibujo, string $tono): string => "<svg data-glifo=\"{$tono}\" {$trazo}>{$dibujo}</svg>")->implode('')
        .'</span>';
    $equis = '<svg '.$trazo.' aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>';
@endphp

@include('zygma-ui::parts.hojas.toast')
@assets
    <script>{!! app('zygma-ui.toast') !!}</script>
@endassets

<div
    {{ $attributes->class('zygma-toast')->style(["--zygma-toast-mark: url('{$marca}')" => $marca !== null]) }}
    role="region" aria-label="{{ __('zygma-ui::toast.region') }}"
    x-data="zygmaToast"
    x-on:zygma-toast.window="recibir($event.detail)"
    x-on:zygma-toast-recientes.window="alternarRecientes($event)"
    x-on:keydown.escape="escapar($event)"
    x-on:resize.window.debounce.150ms="medir()"
>
    {{ \Zygma\Ui\Support\ConfigEnScript::script($config) }}

    <div
        class="zygma-toast-pila"
        x-bind:class="{ 'zygma-toast-viva': toasts.length }"
        x-bind:style="{ height: altoPila() + 'px' }"
        x-on:pointerdown="tactil = $event.pointerType !== 'mouse'"
        x-on:pointerenter="$event.pointerType === 'mouse' && pila('puntero', true)"
        x-on:pointerleave="$event.pointerType === 'mouse' && pila('puntero', false)"
        x-on:focusin="pila('foco', true)"
        x-on:focusout="$el.contains($event.relatedTarget) || pila('foco', false)"
        x-on:click="tocar($event)"
        x-on:click.outside="pila('toque', false)"
    >
        <template x-for="t in toasts" :key="t.id">
            <div
                class="zygma-toast-capa"
                x-bind:class="{ 'zygma-toast-sale': t.saliendo, 'zygma-toast-fondo': ! expandida && puesto(t) > 0 }"
                x-bind:style="capa(t)"
            >
                <div class="zygma-toast-tarjeta" x-bind:data-zygma-toast="t.id" x-bind:data-tone="t.tone" x-bind:style="{ height: altoTarjeta(t) }">
                    <div
                        class="zygma-toast-cuerpo"
                        x-bind:style="{ '--zygma-toast-dura': t.dura + 'ms', '--zygma-toast-reloj': t.corre ? 'running' : 'paused' }"
                    >
                        <span class="zygma-toast-luz" aria-hidden="true"></span>

                        <div class="zygma-toast-fila">
                            {!! $azulejo !!}

                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-semibold leading-5 text-content" x-text="t.title"></p>
                                <template x-if="t.description">
                                    <p class="mt-0.5 break-words text-xs leading-5 text-content-muted" x-text="t.description"></p>
                                </template>
                            </div>

                            <button
                                type="button"
                                class="zygma-toast-cerrar"
                                data-zygma-toast-cerrar
                                x-on:click="cerrar(t.id, true)"
                                x-bind:aria-label="cfg.close.replace(':titulo', () => t.title)"
                            >
                                {!! $equis !!}
                            </button>
                        </div>

                        <span class="zygma-toast-filo" aria-hidden="true"></span>
                    </div>
                </div>
            </div>
        </template>

        <template x-if="expandida && vivos().length > 1">
            <button type="button" class="zygma-toast-todos" x-on:click="cerrarTodos()" x-bind:style="{ top: (altoPila() - 24) + 'px' }">{{ __('zygma-ui::toast.close_all') }}</button>
        </template>
    </div>

    {{-- Los recientes: los abre `<x-zygma-toast-trigger>` en el sitio de la
         pila. Cada recibo lleva la tarjeta entera del aviso, con el reloj
         quieto y lleno. --}}
    <section
        class="zygma-toast-recientes"
        data-zygma-toast-recientes
        aria-label="{{ __('zygma-ui::toast.recent') }}"
        hidden
        x-bind:hidden="! abierta"
        x-on:click.outside="$event.target.closest('[data-zygma-toast-trigger]') || cerrarRecientes()"
    >
        <div class="zygma-toast-recientes-cabeza">
            <p>{{ __('zygma-ui::toast.recent') }}</p>
            <button type="button" class="zygma-toast-vaciar" x-show="recientes.length" x-on:click="vaciar()">{{ __('zygma-ui::toast.recent_clear') }}</button>
            <button type="button" class="zygma-toast-cerrar" data-zygma-toast-recientes-cerrar x-on:click="cerrarRecientes(true)" aria-label="{{ __('zygma-ui::toast.recent_close') }}">
                {!! $equis !!}
            </button>
        </div>

        <p class="zygma-toast-tarjeta zygma-toast-vacio" x-show="! recientes.length">{{ __('zygma-ui::toast.recent_empty') }}</p>

        <ul class="zygma-toast-lista">
            <template x-for="r in recientes" :key="r.id">
                <li class="zygma-toast-tarjeta" x-bind:data-tone="r.tone">
                    <div class="zygma-toast-cuerpo">
                        <span class="zygma-toast-luz" aria-hidden="true"></span>

                        <div class="zygma-toast-fila">
                            {!! $azulejo !!}

                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-semibold leading-5 text-content" x-text="r.title"></p>
                                <template x-if="r.description">
                                    <p class="mt-0.5 break-words text-xs leading-5 text-content-muted" x-text="r.description"></p>
                                </template>
                                <p class="zygma-toast-hace" x-text="hace(r.at)"></p>
                            </div>

                            <button
                                type="button"
                                class="zygma-toast-cerrar"
                                data-zygma-toast-quitar
                                x-on:click="quitar(r.id)"
                                x-bind:aria-label="cfg.remove.replace(':titulo', () => r.title)"
                            >
                                {!! $equis !!}
                            </button>
                        </div>

                        <span class="zygma-toast-filo" aria-hidden="true"></span>
                    </div>
                </li>
            </template>
        </ul>
    </section>

    {{-- Las dos regiones vivas del respaldo, en la página desde la carga: una
         cortés y otra que interrumpe. Una que se añade con su texto no se
         anuncia. --}}
    <div class="sr-only">
        <p>{{ __('zygma-ui::toast.announcements') }}</p>
        <div x-ref="status" role="status" aria-live="polite"></div>
        <div x-ref="alert" role="alert" aria-live="assertive"></div>
    </div>
</div>
