{{--
    Un día, y solo un día: [‹ | vie 2 oct | ›] en una sola pieza. Las flechas
    mueven un día sin salirse de `min` y `max`; el día abre un panel con Hoy,
    Ayer y otro día cualquiera. Para lo que se consulta día a día —una
    bitácora—, donde un rango sobra.

    Lo que viaja por `wire:model` es el día en ISO, `YYYY-MM-DD`. Las flechas
    se mueven en el cliente y el modelo manda el día nuevo; el servidor no
    tiene que saber sumar días. Con el foco en el día, ← y → hacen lo mismo
    que las flechas.

    El día se lee corto —«Vie 2 oct»— o largo —«Viernes 2 de octubre»—, con
    `format`. Su ancho no cambia al moverse: el botón reserva el de la
    etiqueta más larga del año en ese formato, apilándola invisible bajo el
    día, así que las flechas no se desplazan de un día a otro.

    Mide 32 px y habla el mismo lenguaje que `x-zygma-date-filter`: borde,
    radio de 8 y cifras tabulares. El panel sale al `body` y se ancla con
    `x-anchor`, así que no lo recorta una card con `overflow-hidden`; por eso
    el clic fuera lo excluye a mano.
--}}
@props([
    // El valor de partida sin `wire:model`, en ISO.
    'value' => null,
    // Los límites, en ISO. Con `max` en hoy, el día no pasa de hoy.
    'min' => null,
    'max' => null,
    // Hoy, en ISO. Sin él, el de la aplicación: Hoy y Ayer cuentan desde aquí.
    'today' => null,
    // Cómo se lee el día: `short`, «Vie 2 oct»; `long`, «Viernes 2 de octubre».
    'format' => 'short',
])

@php
    $config = [
        'value' => $value,
        'min' => $min,
        'max' => $max,
        'today' => $today ?? now()->toDateString(),
        'format' => $format === 'long' ? 'long' : 'short',
        'locale' => str_replace('_', '-', app()->getLocale()),
        'text' => [
            'choose' => __('zygma-ui::day-picker.choose'),
            'today' => __('zygma-ui::day-picker.today'),
            'yesterday' => __('zygma-ui::day-picker.yesterday'),
            'other' => __('zygma-ui::day-picker.other'),
        ],
    ];

    // La lógica va en el `x-data`, como en el chip de fecha: con
    // `wire:navigate` no hay garantía de que un script corra antes.
    $logica = <<<'JS'
    {
        cfg: cfg,
        valor: cfg.value,
        menu: false,
        vista: 'lista',
        activo: 0,
        borrador: '',
        reserva: [],

        // La etiqueta más ancha del año en este formato, que se apila invisible
        // bajo el día para que el botón mida siempre lo mismo. Del 22 al 28 de
        // cada mes salen los siete días de la semana con dos cifras. Se mide
        // con un canvas en la fuente del botón, porque «más letras» no es «más
        // ancho»: en inglés corto todas tienen diez, y una W pesa más que una
        // i. Se repite cuando cargan las fuentes; sin canvas, cuenta letras.
        init() {
            const año = Number(this.cfg.today.slice(0, 4));
            const todas = [];
            for (let mes = 0; mes < 12; mes++) {
                for (let dia = 22; dia <= 28; dia++) todas.push(this.etiqueta(this.iso(new Date(año, mes, dia))));
            }

            const reservar = () => {
                let ancho = (texto) => texto.length;
                try {
                    const lienzo = document.createElement('canvas').getContext('2d');
                    lienzo.font = getComputedStyle(this.$refs.boton).font;
                    ancho = (texto) => lienzo.measureText(texto).width;
                } catch (e) {}
                const mayor = todas.reduce((a, b) => (ancho(b) > ancho(a) ? b : a));
                this.reserva = [mayor, this.cfg.text.choose];
            };

            reservar();
            this.$nextTick(reservar);
            globalThis.document?.fonts?.ready.then(reservar);
        },

        // Una referencia virtual nueva por apertura, como en el chip de fecha:
        // así `x-anchor` mide al abrir y no se queda con la posición de la
        // carga de la página.
        ancla(el) { return { getBoundingClientRect: () => el.getBoundingClientRect(), contextElement: el } },

        d(iso) { const [y, m, d] = iso.split('-').map(Number); return new Date(y, m - 1, d) },
        iso(f) { return [String(f.getFullYear()).padStart(4, '0'), String(f.getMonth() + 1).padStart(2, '0'), String(f.getDate()).padStart(2, '0')].join('-') },
        mas(iso, n) { const f = this.d(iso); f.setDate(f.getDate() + n); return this.iso(f) },
        corta(iso) { return new Intl.DateTimeFormat(this.cfg.locale, { day: 'numeric', month: 'short' }).format(this.d(iso)).replace('.', '') },
        dentro(iso) { return (! this.cfg.min || iso >= this.cfg.min) && (! this.cfg.max || iso <= this.cfg.max) },

        etiqueta(iso) {
            const largo = this.cfg.format === 'long';
            const texto = new Intl.DateTimeFormat(this.cfg.locale, { weekday: largo ? 'long' : 'short', day: 'numeric', month: largo ? 'long' : 'short' })
                .format(this.d(iso)).replaceAll('.', '').replaceAll(',', '');
            return texto.charAt(0).toUpperCase() + texto.slice(1);
        },

        get texto() { return this.valor ? this.etiqueta(this.valor) : this.cfg.text.choose },
        get puedeAtras() { return !! this.valor && this.dentro(this.mas(this.valor, -1)) },
        get puedeAdelante() { return !! this.valor && this.dentro(this.mas(this.valor, 1)) },

        mover(n) {
            if (! this.valor) {
                this.valor = this.dentro(this.cfg.today) ? this.cfg.today : (this.cfg.max ?? this.cfg.min);
                return;
            }
            const siguiente = this.mas(this.valor, n);
            if (this.dentro(siguiente)) this.valor = siguiente;
        },

        get opciones() {
            const hoy = this.cfg.today;
            return [
                { key: 'today', label: this.cfg.text.today, iso: hoy },
                { key: 'yesterday', label: this.cfg.text.yesterday, iso: this.mas(hoy, -1) },
            ]
                .filter(o => this.dentro(o.iso))
                .map(o => ({ ...o, hint: this.corta(o.iso) }))
                .concat({ key: 'custom', label: this.cfg.text.other, hint: '', aparte: true });
        },

        elegida(o) { return o.iso === this.valor },

        abrir() {
            this.menu = true;
            this.vista = 'lista';
            this.activo = Math.max(0, this.opciones.findIndex(o => this.elegida(o)));
            this.$nextTick(() => this.$refs.lista?.focus());
        },

        cerrar(devolver = true) {
            const estaba = this.menu;
            this.menu = false;
            if (devolver && estaba) this.$nextTick(() => this.$refs.boton?.focus());
        },

        // Tab en la última parada de la vista del calendario —o Mayús+Tab en
        // la primera— vuelve al disparador y cierra (DUI-63): el panel vive al
        // final del `body`, y desde ahí el foco salía de la página con el
        // panel abierto. Tab no se previene: sigue su camino desde el
        // disparador. Mayús+Tab sí, para quedarse en él.
        tabFuera(e, disparador) {
            const paradas = [...this.$refs.panel.querySelectorAll('input, button, [tabindex="0"]')].filter((el) => ! el.disabled && el.offsetParent !== null);
            if (e.target !== (e.shiftKey ? paradas[0] : paradas.at(-1))) return;
            if (e.shiftKey) e.preventDefault();
            disparador?.focus();
            this.cerrar(false);
        },

        elegir(i) {
            const o = this.opciones[i];
            if (o.key === 'custom') { this.abrirPersonal(); return }
            this.valor = o.iso;
            this.cerrar();
        },

        abrirPersonal() {
            this.borrador = this.valor ?? (this.dentro(this.cfg.today) ? this.cfg.today : (this.cfg.max ?? ''));
            this.vista = 'personal';
        },

        aplicarPersonal() {
            if (this.borrador && this.dentro(this.borrador)) this.valor = this.borrador;
            this.cerrar();
        },

        teclas(e) {
            // Enter a media composición (IME) lo confirma el compositor, no elige.
            if (e.isComposing || e.keyCode === 229) return;
            const n = this.opciones.length;
            const acciones = {
                ArrowDown: () => this.activo = (this.activo + 1) % n,
                ArrowUp: () => this.activo = (this.activo - 1 + n) % n,
                Home: () => this.activo = 0,
                End: () => this.activo = n - 1,
                Enter: () => this.elegir(this.activo),
                ' ': () => this.elegir(this.activo),
                Escape: () => this.cerrar(),
            };
            // Al disparador antes de que el navegador mueva el foco: la lista
            // vive al final del `body`, y desde ahí el Tab salía de la página.
            if (e.key === 'Tab') { this.$refs.boton?.focus(); this.cerrar(false); return }
            if (acciones[e.key]) { e.preventDefault(); acciones[e.key]() }
        },
    }
    JS;

    // La configuración viaja en un `<script>` hijo y no en el `x-data`
    // (DUI-56): si el `x-data` cambia entre renders, Alpine reinicia el
    // componente y vacía el dato.
    $estado = \Zygma\Ui\Support\ConfigEnScript::xData($logica);
    $lista = \Zygma\Ui\Support\Campo::de($attributes, 'zygma-day-picker')->id.'-lista';

    $flecha = 'inline-flex w-8 cursor-pointer items-center justify-center text-content-muted transition-colors hover:bg-panel-alt hover:text-content focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-primary-600 disabled:cursor-default disabled:opacity-40 disabled:hover:bg-transparent';
    $icono = 'size-3.5 shrink-0 fill-none stroke-current';
@endphp

<div
    {{ $attributes->except('class') }}
    role="group"
    x-data="{{ $estado }}"
    x-init="{{ \Zygma\Ui\Support\ConfigEnScript::RELEER }}"
    x-modelable="valor"
    x-id="['zygma-day-picker-opcion']"
    x-on:click.outside="menu && ! $refs.panel?.contains($event.target) && cerrar(false)"
    {{ $attributes->only('class')->class(['inline-flex h-8 items-stretch divide-x divide-line overflow-hidden rounded-lg border border-line bg-panel text-sm']) }}
>
    <button
        type="button"
        x-on:click="mover(-1)"
        x-bind:disabled="valor && ! puedeAtras"
        aria-label="{{ __('zygma-ui::day-picker.previous') }}"
        class="{{ $flecha }}"
    >
        <svg class="{{ $icono }}" viewBox="0 0 24 24" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
    </button>

    <button
        type="button"
        x-ref="boton"
        aria-controls="{{ $lista }}"
        x-on:click="menu ? cerrar() : abrir()"
        x-on:keydown.arrow-down.prevent="abrir()"
        x-on:keydown.arrow-left.prevent="mover(-1)"
        x-on:keydown.arrow-right.prevent="mover(1)"
        aria-haspopup="listbox"
        x-bind:aria-expanded="menu"
        class="inline-flex cursor-pointer items-center whitespace-nowrap px-2.5 font-medium text-content tabular-nums transition-colors hover:bg-panel-alt focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-primary-600"
        x-bind:class="! valor && 'font-normal text-content-muted'"
    >
        {{-- El día y, debajo e invisibles en la misma celda, las etiquetas
             más largas: la celda mide lo de la más ancha. --}}
        <span class="grid justify-items-center">
            <span class="col-start-1 row-start-1" x-text="texto"></span>
            <template x-for="r in reserva" x-bind:key="r">
                <span class="invisible col-start-1 row-start-1" aria-hidden="true" x-text="r"></span>
            </template>
        </span>
    </button>

    <button
        type="button"
        x-on:click="mover(1)"
        x-bind:disabled="valor && ! puedeAdelante"
        aria-label="{{ __('zygma-ui::day-picker.next') }}"
        class="{{ $flecha }}"
    >
        <svg class="{{ $icono }}" viewBox="0 0 24 24" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
    </button>

    <template x-teleport="body">
    <div
        x-ref="panel"
        x-show="menu"
        x-cloak
        x-transition.opacity.duration.100ms
        x-anchor.fixed.bottom-start.offset.6="menu && ancla($refs.boton)"
        class="zygma-dialog-chrome z-50 rounded-xl border border-line bg-panel p-1 backdrop-blur-md shadow-[0_24px_64px_-16px_rgba(0,0,0,0.45)] dark:shadow-[0_28px_72px_-18px_rgba(0,0,0,0.8)]"
        {{-- La superficie del diálogo si la aplicación importa
             zygma-dialog.css; si no, bg-panel. No se inyecta aquí: dentro del
             x-teleport rompe Alpine, y en la raíz Livewire la añade en una
             respuesta y no en la otra, y el morph desordena el árbol. --}}
        x-bind:class="vista === 'personal' ? 'w-auto' : 'w-56'"
    >
        <template x-if="vista === 'lista'">
            <div
                x-ref="lista"
                role="listbox"
                id="{{ $lista }}"
                aria-label="{{ $attributes->get('aria-label') ?? __('zygma-ui::day-picker.choose') }}"
                tabindex="-1"
                x-bind:aria-activedescendant="$id('zygma-day-picker-opcion') + '-' + activo"
                x-on:keydown="teclas($event)"
                class="focus:outline-none"
            >
                <template x-for="(o, i) in opciones" x-bind:key="o.key">
                    <div>
                        <div x-show="o.aparte" class="my-1 border-t border-line" aria-hidden="true"></div>
                        <div
                            role="option"
                            x-bind:id="$id('zygma-day-picker-opcion') + '-' + i"
                            x-bind:aria-selected="elegida(o)"
                            x-on:click="elegir(i)"
                            x-on:mousemove="activo = i"
                            class="flex cursor-pointer items-center justify-between gap-3 rounded-lg px-2.5 py-1.5 text-sm"
                            x-bind:class="activo === i ? 'bg-panel-alt text-content' : 'text-content-muted'"
                        >
                            <span class="flex min-w-0 items-center gap-2">
                                <svg x-show="o.aparte" class="{{ $icono }} text-content-subtle" viewBox="0 0 24 24" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 2v3"/><path d="M16 2v3"/><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18"/></svg>
                                <span class="truncate" x-bind:class="elegida(o) && 'font-medium text-content'" x-text="o.label"></span>
                            </span>
                            <span class="shrink-0 text-xs text-content-subtle tabular-nums" x-text="o.hint"></span>
                        </div>
                    </div>
                </template>
            </div>
        </template>

        <template x-if="vista === 'personal'">
            {{-- Elegir el día lo aplica: es un solo día, no hay nada más que
                 confirmar. --}}
            <div
                x-ref="personal"
                x-on:pick="borrador = $event.detail; aplicarPersonal()"
                x-on:keydown.escape.stop.prevent="cerrar()"
                x-on:keydown.tab="tabFuera($event, $refs.boton)"
                class="space-y-1 p-1.5"
            >
                <x-zygma-calendar x-model="borrador" :min="$min" :max="$max" :today="$config['today']" autofocus bleed />

                <div class="flex justify-end">
                    <button type="button" x-on:click="vista = 'lista'; $nextTick(() => $refs.lista?.focus())" class="h-8 cursor-pointer rounded-lg px-3 text-sm text-content-muted hover:bg-panel-alt hover:text-content">{{ __('zygma-ui::day-picker.back') }}</button>
                </div>
            </div>
        </template>
    </div>
    </template>

    {{ \Zygma\Ui\Support\ConfigEnScript::script($config) }}
</div>
