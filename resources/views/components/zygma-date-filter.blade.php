{{--
    Un filtro de fecha con forma de chip: [Fecha | operador | valor | ×]. Se
    lee como una frase —«Fecha es el 18 ago»— y cada segmento se cambia por
    separado: el operador y el valor abren su menú, la × lo quita. Con
    `:removable="false"` no hay ×: el chip siempre lleva un rango.

    Lo que viaja por `wire:model` es un arreglo con el rango ya resuelto,
    `from` y `to` en ISO, con cualquiera de los dos en null: «después del 18
    ago» es `from` 19 ago y `to` null. El servidor solo filtra entre dos
    fechas. Junto al rango van `op`, `date` y `days`, que sirven para volver a
    pintar el chip como se puso; quien filtra puede ignorarlos. Quitar el chip
    deja `from` y `to` en null.

    Si el servidor manda solo `from` y `to`, el chip deduce el operador: un
    día es «es el», un extremo abierto es «después de» o «antes de», y dos
    fechas son «entre».

    Mide 32 px, como los controles de las tablas. Los iconos van incrustados:
    el paquete no obliga a instalar un set para pintar un calendario.

    El menú se teletransporta al `body` y se ancla con `x-anchor` al segmento
    que lo abrió: dentro de una card con `overflow-hidden` —la de una tabla,
    que la necesita por sus esquinas— un menú absoluto salía cortado. Como el
    panel ya no está dentro del chip, el clic fuera se comprueba a mano contra
    `$refs.panel`: `.outside` de Alpine mira `contains()` y lo daría por fuera.
    Cerrado, el ancla no apunta a nada, y al abrir apunta a un objeto nuevo
    que envuelve al segmento (`ancla()`): `x-anchor` solo recalcula cuando
    cambia la referencia, y con el mismo elemento de siempre se quedaba con la
    posición de cuando cargó la página —o de cuando el segmento estaba oculto,
    y el menú salía en la esquina de la ventana—.

    El ancho se anima: el chip pasa de «+ Fecha» a sus cuatro segmentos, o de
    «hoy» a «28 sept – 2 oct», y el salto era brusco. Una caja mide el
    contenido con un `ResizeObserver` y anima su `width` hasta él; con
    «reducir movimiento» cambia sin animar.
--}}
@props([
    // El nombre del campo, el primer segmento. Sin él, «Fecha».
    'label' => null,
    // Las claves de los atajos, en orden. Por defecto miran al pasado; para un
    // vencimiento: tomorrow, this_weekend, next_week, in_2_weeks, in_4_weeks.
    'shortcuts' => ['today', 'yesterday', 'this_week', 'this_month', 'last_month', 'last_30_days'],
    // El valor de partida sin `wire:model`: el mismo arreglo que viaja con él.
    'value' => null,
    // Hoy, en ISO. Sin él, el de la aplicación: los atajos cuentan desde aquí.
    'today' => null,
    // En false el chip no lleva la ×: para una pantalla que siempre filtra
    // por un rango, donde quitarlo dejaría «+ Fecha» y la lista filtrando igual.
    'removable' => true,
    // `xs` baja el chip a 28 px con radio de 6 y texto de 13: el de la piel
    // densa de una tabla (DUI-15). Sin él, 32 px.
    'size' => 'sm',
])

@php
    // Un icono por opción, incrustado: el paquete no obliga a un set. Son los
    // trazos de lucide, y se pintan con `x-html` dentro de un <svg> común.
    $iconos = [
        'on' => '<line x1="5" x2="19" y1="9" y2="9"/><line x1="5" x2="19" y1="15" y2="15"/>',
        'after' => '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>',
        'before' => '<path d="m12 19-7-7 7-7"/><path d="M19 12H5"/>',
        'between' => '<path d="M8 3 4 7l4 4"/><path d="M4 7h16"/><path d="m16 21 4-4-4-4"/><path d="M20 17H4"/>',
        'last' => '<path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M12 7v5l4 2"/>',
        'today' => '<path d="M8 2v3"/><path d="M16 2v3"/><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18"/><path d="m9 15 2 2 4-4"/>',
        'yesterday' => '<path d="M16 18h6"/><path d="M16 2v3"/><path d="M21 14V5a2 2 0 00-2-2H5a2 2 0 00-2 2v14a2 2 0 002 2h8.3"/><path d="M3 9h18"/><path d="M8 2v3"/>',
        'this_week' => '<rect x="3" y="3" width="18" height="18" rx="2"/><path d="M16 2v3"/><path d="M3 9h18"/><path d="M8 2v3"/><path d="M17 13h-6"/><path d="M13 17H7"/><path d="M7 13h.01"/><path d="M17 17h.01"/>',
        'this_month' => '<path d="M8 2v3"/><path d="M16 2v3"/><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18"/><path d="M8 13h.01"/><path d="M12 13h.01"/><path d="M16 13h.01"/><path d="M8 17h.01"/><path d="M12 17h.01"/><path d="M16 17h.01"/>',
        'last_month' => '<path d="m14 17 4-4 4 4"/><path d="M16 2v3"/><path d="M18 21v-8"/><path d="M21 10.343V5a2 2 0 00-2-2H5a2 2 0 00-2 2v14a2 2 0 002 2h9"/><path d="M3 9h18"/><path d="M8 2v3"/>',
        'tomorrow' => '<path d="M16 18h6"/><path d="M16 2v3"/><path d="M19 15v6"/><path d="M21 11.5V5a2 2 0 00-2-2H5a2 2 0 00-2 2v14a2 2 0 002 2h8.3"/><path d="M3 9h18"/><path d="M8 2v3"/>',
        'this_weekend' => '<path d="M12.127 21H5a2 2 0 01-2-2V5a2 2 0 012-2h14a2 2 0 012 2v5.125"/><path d="M14.62 17.8A2.25 2.25 0 1118 14.836a2.25 2.25 0 113.38 2.966l-2.626 2.856a.998.998 0 01-1.507 0z"/><path d="M16 2v3"/><path d="M3 9h18"/><path d="M8 2v3"/>',
        'next_week' => '<path d="m14 17 4 4 4-4"/><path d="M16 2v3"/><path d="M18 13v8"/><path d="M21 10.354V5a2 2 0 00-2-2H5a2 2 0 00-2 2v14a2 2 0 002 2h7.343"/><path d="M3 9h18"/><path d="M8 2v3"/>',
        'en_semanas' => '<path d="M16 14v2.2l1.6 1"/><path d="M16 2v3"/><path d="M21 7.338V5a2 2 0 00-2-2H5a2 2 0 00-2 2v14a2 2 0 002 2h2.338"/><path d="M3 9h5.859"/><path d="M8 2v3"/><circle cx="16" cy="16" r="6"/>',
        'custom' => '<path d="M13 21h8"/><path d="m15 5 4 4"/><path d="M21.174 6.812a1 1 0 0 0-3.986-3.987L3.842 16.174a2 2 0 0 0-.5.83l-1.321 4.352a.5.5 0 0 0 .623.622l4.353-1.32a2 2 0 0 0 .83-.497z"/>',
    ];
    $iconos['last_week'] = $iconos['last_month'];
    $iconos['last_15_days'] = $iconos['last_30_days'] = $iconos['days'] = $iconos['last'];
    $iconos['in_2_weeks'] = $iconos['in_4_weeks'] = $iconos['en_semanas'];

    $config = [
        'icons' => $iconos,
        'value' => $value,
        'today' => $today ?? now()->toDateString(),
        'locale' => str_replace('_', '-', app()->getLocale()),
        'ops' => collect(__('zygma-ui::date-filter.ops'))
            ->map(fn (string $etiqueta, string $clave): array => ['key' => $clave, 'label' => $etiqueta])
            ->values(),
        'shortcuts' => collect($shortcuts)
            ->map(fn (string $clave): array => ['key' => $clave, 'label' => __("zygma-ui::date-filter.shortcuts.$clave")])
            ->values(),
        'text' => [
            'choose' => __('zygma-ui::date-filter.choose'),
            'day' => __('zygma-ui::date-filter.day'),
            'days' => __('zygma-ui::date-filter.days'),
            'custom' => __('zygma-ui::date-filter.custom'),
            'otherDays' => __('zygma-ui::date-filter.other_days'),
        ],
    ];

    // Toda la lógica va en el `x-data` y no en un `Alpine.data` registrado:
    // con `wire:navigate` no hay garantía de que un script de la página corra
    // antes de que Alpine inicialice el chip.
    $logica = <<<'JS'
    {
        cfg: cfg,
        valor: cfg.value,
        menu: null,
        vista: 'lista',
        activo: 0,
        ancho: null,
        // Lo que se edita en el panel, sin tocar `valor` hasta Aplicar. `op`
        // lleva el operador elegido mientras tanto: escribirlo en `valor`
        // filtraba la tabla con el panel todavía abierto (DUI-16).
        borrador: { op: null, a: '', b: '', days: 30 },

        init() {
            this.$nextTick(() => {
                const contenido = this.$refs.contenido;
                const medir = () => { this.ancho = contenido.offsetWidth };
                medir();
                new ResizeObserver(medir).observe(contenido);
            });
        },

        // Una referencia virtual nueva por apertura: obliga a `x-anchor` a
        // medir de nuevo. Floating UI la acepta con su `contextElement`.
        ancla(el) { return { getBoundingClientRect: () => el.getBoundingClientRect(), contextElement: el } },

        d(iso) { const [y, m, d] = iso.split('-').map(Number); return new Date(y, m - 1, d) },
        iso(f) { return [String(f.getFullYear()).padStart(4, '0'), String(f.getMonth() + 1).padStart(2, '0'), String(f.getDate()).padStart(2, '0')].join('-') },
        mas(iso, n) { const f = this.d(iso); f.setDate(f.getDate() + n); return this.iso(f) },
        // El año solo cuando no es el de hoy: «18 nov» este año, «18 nov 2025»
        // otro. Y un rango entre años los dice los dos.
        otroAño(...isos) { return isos.some((i) => i.slice(0, 4) !== this.cfg.today.slice(0, 4)) },
        fecha(conAño) { return new Intl.DateTimeFormat(this.cfg.locale, { day: 'numeric', month: 'short', ...(conAño ? { year: 'numeric' } : {}) }) },
        corta(iso) { return this.fecha(this.otroAño(iso)).format(this.d(iso)).replaceAll('.', '') },
        semanal(iso) { return new Intl.DateTimeFormat(this.cfg.locale, { weekday: 'short' }).format(this.d(iso)).replace('.', '') },
        rango(a, b) {
            if (a === b) return this.corta(a);
            // `formatRange` junta lo que se repite en cada idioma: «5–9 oct».
            return this.fecha(this.otroAño(a, b)).formatRange(this.d(a), this.d(b)).replaceAll('.', '');
        },

        armar(op, date, from = null, to = null, days = null) {
            const hoy = this.cfg.today;
            if (op === 'last') return { op, date: null, from: this.mas(hoy, 1 - days), to: hoy, days };
            if (op === 'between') {
                if (from > to) [from, to] = [to, from];
                return { op, date: null, from, to, days: null };
            }
            if (date === null) return { op, date: null, from: null, to: null, days: null };
            if (op === 'after') return { op, date, from: this.mas(date, 1), to: null, days: null };
            if (op === 'before') return { op, date, from: null, to: this.mas(date, -1), days: null };
            return { op: 'on', date, from: date, to: date, days: null };
        },

        // El valor tal como se pinta. Si el servidor mandó solo el rango, el
        // operador se deduce de qué extremos tiene.
        get v() {
            const v = this.valor;
            if (! v) return null;
            if (v.op) return v;
            if (! v.from && ! v.to) return null;
            if (v.from === v.to) return this.armar('on', v.from);
            if (! v.to) return this.armar('after', this.mas(v.from, -1));
            if (! v.from) return this.armar('before', this.mas(v.to, 1));
            return this.armar('between', null, v.from, v.to);
        },

        atajo(clave) {
            const hoy = this.cfg.today, lunes = (this.d(hoy).getDay() + 6) % 7, mes = hoy.slice(0, 8) + '01';
            const finPasado = this.mas(mes, -1);
            return {
                today: () => this.armar('on', hoy),
                yesterday: () => this.armar('on', this.mas(hoy, -1)),
                this_week: () => this.armar('between', null, this.mas(hoy, -lunes), hoy),
                this_month: () => this.armar('between', null, mes, hoy),
                last_month: () => this.armar('between', null, finPasado.slice(0, 8) + '01', finPasado),
                last_week: () => this.armar('between', null, this.mas(hoy, -lunes - 7), this.mas(hoy, -lunes - 1)),
                last_15_days: () => this.armar('last', null, null, null, 15),
                last_30_days: () => this.armar('last', null, null, null, 30),
                tomorrow: () => this.armar('on', this.mas(hoy, 1)),
                // El sábado de este fin de semana: el que viene, o el que está en curso.
                this_weekend: () => this.armar('on', this.mas(hoy, 5 - lunes)),
                next_week: () => this.armar('on', this.mas(hoy, 7 - lunes)),
                in_2_weeks: () => this.armar('on', this.mas(hoy, 14)),
                in_4_weeks: () => this.armar('on', this.mas(hoy, 28)),
            }[clave]();
        },

        pista(clave) {
            const v = this.atajo(clave);
            if (v.op === 'last') return '';
            if (v.op === 'between') return this.rango(v.from, v.to);
            const distancia = Math.abs((this.d(v.date) - this.d(this.cfg.today)) / 864e5);
            return distancia < 7 ? this.semanal(v.date) : this.corta(v.date);
        },

        get opPanel() { return this.borrador.op ?? this.v?.op },

        get textoOp() { return this.cfg.ops.find(o => o.key === this.v?.op)?.label ?? '' },
        get textoValor() {
            const v = this.v;
            if (! v) return '';
            if (v.op === 'last') return (v.days === 1 ? this.cfg.text.day : this.cfg.text.days).replace(':n', v.days);
            if (v.op === 'between') return this.rango(v.from, v.to);
            return v.date ? this.corta(v.date) : this.cfg.text.choose;
        },

        // «En los últimos 30 días» no dice desde cuándo: el valor lleva sus fechas.
        get textoRango() {
            const v = this.v;
            return v?.op === 'last' ? this.rango(v.from, v.to) : '';
        },

        get opciones() {
            if (this.menu === 'op') return this.cfg.ops.map(o => ({ ...o, hint: '' }));
            const enDias = this.v?.op === 'last';
            const personal = { key: 'custom', label: enDias ? this.cfg.text.otherDays : this.cfg.text.custom, hint: '', aparte: true };
            if (enDias) return [...[7, 15, 30, 90].map(n => ({ key: 'n' + n, icon: 'days', label: this.cfg.text.days.replace(':n', n), hint: '' })), personal];
            return [...this.cfg.shortcuts.map(s => ({ ...s, hint: this.pista(s.key) })), personal];
        },

        elegida(o) {
            const v = this.v;
            if (this.menu === 'op') return o.key === v?.op;
            if (o.key === 'n' + v?.days) return true;
            if (o.key === 'custom' || o.key.startsWith('n')) return false;
            const a = this.atajo(o.key);
            return a.op === v?.op && a.from === v?.from && a.to === v?.to;
        },

        abrir(menu) {
            this.menu = menu;
            this.vista = 'lista';
            this.activo = Math.max(0, this.opciones.findIndex(o => this.elegida(o)));
            this.$nextTick(() => this.$refs.lista?.focus());
        },

        cerrar(devolver = true) {
            const menu = this.menu;
            this.menu = null;
            if (devolver && menu) this.$nextTick(() => this.$refs[menu === 'op' ? 'botonOp' : 'botonValor']?.focus());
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

        cambiarOp(op) {
            const v = this.v ?? {};
            const base = v.date ?? v.from ?? v.to ?? null;
            if (op === 'last') this.valor = this.armar('last', null, null, null, v.days ?? 30);
            else if (op === 'between') this.valor = v.date
                ? this.armar('between', null, v.date, v.date)
                : this.armar('between', null, v.from ?? this.cfg.today, v.to ?? this.cfg.today);
            else this.valor = this.armar(op, base);
        },

        elegir(i) {
            const o = this.opciones[i];
            if (this.menu === 'op') {
                if (o.key === 'between') { this.menu = 'valor'; this.abrirPersonal('between'); return }
                this.cambiarOp(o.key);
                if (o.key !== 'last' && ! this.v?.date) { this.abrir('valor'); return }
                this.cerrar();
                return;
            }
            if (o.key === 'custom') { this.abrirPersonal(); return }
            this.valor = o.key.startsWith('n') ? this.armar('last', null, null, null, Number(o.key.slice(1))) : this.atajo(o.key);
            this.cerrar();
        },

        abrirPersonal(op = null) {
            const v = this.v ?? {}, hoy = this.cfg.today;
            const a = v.date ?? v.from ?? hoy, b = v.to ?? v.date ?? hoy;
            this.borrador = { op, a, b, rango: [a, b], days: v.days ?? 30 };
            this.vista = 'personal';
            // El foco lo pone el propio formulario al montarse (su `x-init`):
            // en el tick siguiente todavía no existe.
        },

        aplicarPersonal() {
            const op = this.opPanel ?? 'on', b = this.borrador;
            if (op === 'last') this.valor = this.armar('last', null, null, null, Math.min(3650, Math.max(1, Math.trunc(Number(b.days)) || 1)));
            else if (op === 'between') this.valor = this.armar('between', null, b.rango[0], b.rango[1] ?? b.rango[0]);
            else this.valor = this.armar(op, b.a);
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
            if (e.key === 'Tab') { this.$refs[this.menu === 'op' ? 'botonOp' : 'botonValor']?.focus(); this.cerrar(false); return }
            if (acciones[e.key]) { e.preventDefault(); acciones[e.key]() }
        },

        quitar() {
            this.valor = { from: null, to: null };
            this.menu = null;
            this.$nextTick(() => this.$refs.anadir?.focus());
        },

        // El menú se abre una vuelta después: el `x-show` del chip termina de
        // aplicarse tras el `$nextTick`, y anclado antes, el ancla medía un
        // segmento todavía oculto y el menú salía en la esquina de la ventana.
        poner() {
            this.valor = this.armar('on', null);
            this.$nextTick(() => setTimeout(() => this.abrir('valor')));
        },
    }
    JS;

    // La configuración viaja en un `<script>` hijo y no en el `x-data`
    // (DUI-56): si el `x-data` cambia entre renders, Alpine reinicia el
    // componente y vacía el dato.
    $estado = \Zygma\Ui\Support\ConfigEnScript::xData($logica);
    $base = \Zygma\Ui\Support\Campo::de($attributes, 'zygma-date-filter')->id;
    $lista = $base.'-lista';

    $mini = $size === 'xs';
    // El alto, el radio, el texto y el relleno del chip: los de una barra de
    // tabla en `sm`, o los de la densa en `xs`.
    [$altoChip, $radio, $texto, $px] = $mini ? ['h-7', 'rounded-md', 'text-[13px]', 'px-2'] : ['h-8', 'rounded-lg', 'text-sm', 'px-2.5'];
    $segmento = 'inline-flex cursor-pointer items-center '.$px.' transition-colors hover:bg-panel-alt focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-primary-600';
    $campo = 'h-7 w-full rounded-md border border-line bg-panel px-2 text-base sm:text-[13px] text-content tabular-nums focus:border-primary-500 focus:outline-none dark:[color-scheme:dark]';
    $icono = 'shrink-0 fill-none stroke-current';
@endphp

<div
    {{ $attributes->except('class') }}
    role="group"
    x-data="{{ $estado }}"
    x-init="{{ \Zygma\Ui\Support\ConfigEnScript::RELEER }}"
    x-modelable="valor"
    x-id="['zygma-date-filter-opcion']"
    x-on:click.outside="menu && ! $refs.panel?.contains($event.target) && cerrar(false)"
    {{ $attributes->only('class')->class(['relative inline-flex']) }}
>
    {{-- La caja que anima el ancho: lo toma del contenido que lleva dentro. --}}
    <div
        x-ref="marco"
        x-bind:style="ancho !== null && { width: ancho + 'px' }"
        class="inline-flex overflow-hidden transition-[width] duration-200 ease-out motion-reduce:transition-none"
    >
    <div x-ref="contenido" class="inline-flex w-max shrink-0 whitespace-nowrap">
    <div x-show="v" class="inline-flex {{ $altoChip }} items-stretch divide-x divide-line overflow-hidden {{ $radio }} border border-line bg-panel {{ $texto }}">
        {{-- Cada botón se nombra con el campo delante —«Vence es el 18 ago»—:
             «es el» y «18 ago» sueltos no dicen de qué son (DUI-63). --}}
        <span id="{{ $base }}-campo" class="inline-flex items-center gap-1.5 {{ $px }} font-medium text-content">
            <svg class="size-3.5 {{ $icono }} text-content-subtle" viewBox="0 0 24 24" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 2v3"/><path d="M16 2v3"/><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18"/><path d="M8 13h.01"/><path d="M12 13h.01"/><path d="M16 13h.01"/><path d="M8 17h.01"/><path d="M12 17h.01"/><path d="M16 17h.01"/></svg>
            {{ $label ?? __('zygma-ui::date-filter.field') }}
        </span>

        <button
            type="button"
            x-ref="botonOp"
            id="{{ $base }}-op"
            aria-labelledby="{{ $base }}-campo {{ $base }}-op"
            aria-controls="{{ $lista }}"
            x-on:click="menu === 'op' ? cerrar() : abrir('op')"
            x-on:keydown.arrow-down.prevent="abrir('op')"
            aria-haspopup="listbox"
            x-bind:aria-expanded="menu === 'op'"
            class="{{ $segmento }} text-content-subtle hover:text-content-muted"
            x-text="textoOp"
        ></button>

        <button
            type="button"
            x-ref="botonValor"
            id="{{ $base }}-valor"
            aria-labelledby="{{ $base }}-campo {{ $base }}-op {{ $base }}-valor"
            aria-controls="{{ $lista }}"
            x-on:click="menu === 'valor' ? cerrar() : abrir('valor')"
            x-on:keydown.arrow-down.prevent="abrir('valor')"
            aria-haspopup="listbox"
            x-bind:aria-expanded="menu === 'valor'"
            class="{{ $segmento }} gap-2 font-medium text-content tabular-nums"
        >
            <span x-text="textoValor"></span>
            <span x-show="textoRango" class="font-normal text-content-subtle" x-text="textoRango"></span>
        </button>

        @if ($removable)
            <button
                type="button"
                x-on:click="quitar()"
                aria-label="{{ __('zygma-ui::date-filter.remove') }}"
                class="{{ $segmento }} px-2 text-content-subtle hover:text-content"
            >
                <svg class="size-3.5 {{ $icono }}" viewBox="0 0 24 24" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
            </button>
        @endif
    </div>

    <button
        type="button"
        x-ref="anadir"
        x-show="! v"
        x-on:click="poner()"
        class="inline-flex {{ $altoChip }} cursor-pointer items-center gap-1.5 {{ $radio }} border border-dashed border-line {{ $px }} {{ $texto }} text-content-muted transition-colors hover:border-line-strong hover:text-content focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-primary-600"
    >
        <svg class="size-3.5 {{ $icono }}" viewBox="0 0 24 24" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
        {{ __('zygma-ui::date-filter.add') }}
    </button>
    </div>
    </div>

    <template x-teleport="body">
    <div
        x-ref="panel"
        x-show="menu"
        x-cloak
        x-transition.opacity.duration.100ms
        x-anchor.fixed.bottom-start.offset.6="menu && ancla(menu === 'op' ? $refs.botonOp : $refs.botonValor)"
        class="zygma-dialog-chrome z-50 rounded-xl border border-line bg-panel p-1 backdrop-blur-md shadow-[0_24px_64px_-16px_rgba(0,0,0,0.45)] dark:shadow-[0_28px_72px_-18px_rgba(0,0,0,0.8)]"
        {{-- La superficie del diálogo si la aplicación importa
             zygma-dialog.css; si no, bg-panel. No se inyecta aquí: dentro del
             x-teleport rompe Alpine, y en la raíz Livewire la añade en una
             respuesta y no en la otra, y el morph desordena el árbol. --}}
        x-bind:class="vista === 'personal' && opPanel !== 'last' ? 'w-auto' : 'w-56'"
    >
        <template x-if="vista === 'lista'">
            <div
                x-ref="lista"
                role="listbox"
                id="{{ $lista }}"
                aria-label="{{ $label ?? __('zygma-ui::date-filter.field') }}"
                tabindex="-1"
                x-bind:aria-activedescendant="$id('zygma-date-filter-opcion') + '-' + activo"
                x-on:keydown="teclas($event)"
                class="focus:outline-none"
            >
                <template x-for="(o, i) in opciones" x-bind:key="o.key">
                    <div>
                        <div x-show="o.aparte" class="my-1 border-t border-line" aria-hidden="true"></div>
                        <div
                            role="option"
                            x-bind:id="$id('zygma-date-filter-opcion') + '-' + i"
                            x-bind:aria-selected="elegida(o)"
                            x-on:click="elegir(i)"
                            x-on:mousemove="activo = i"
                            class="flex cursor-pointer items-center justify-between gap-2.5 rounded-lg px-2 py-1 text-[13px]"
                            x-bind:class="activo === i ? 'bg-panel-alt text-content' : 'text-content-muted'"
                        >
                            <span class="flex min-w-0 items-center gap-2">
                                <svg class="size-3.5 {{ $icono }} text-content-subtle" viewBox="0 0 24 24" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" x-html="cfg.icons[o.icon ?? o.key] ?? ''"></svg>
                                <span class="truncate" x-bind:class="elegida(o) && 'font-medium text-content'" x-text="o.label"></span>
                            </span>
                            <span class="shrink-0 text-xs text-content-subtle tabular-nums" x-text="o.hint"></span>
                        </div>
                    </div>
                </template>
            </div>
        </template>

        <template x-if="vista === 'personal'">
            <form
                x-ref="personal"
                {{-- El campo de los días, o el día elegido del calendario. El
                     `autofocus` de este no alcanza dentro del panel, y el primer
                     `input` era la sección «dd», que en el celular abre el
                     teclado encima del calendario. Y solo si el foco no está ya
                     dentro: quien empezó a escribir la fecha lo perdería. --}}
                x-init="$nextTick(() => $el.contains(document.activeElement) || ($el.querySelector('input[type=number]') ?? $el.querySelector('[data-dia][tabindex=\'0\']'))?.focus())"
                x-on:submit.prevent="aplicarPersonal()"
                x-on:keydown.escape.stop.prevent="cerrar()"
                x-on:keydown.tab="tabFuera($event, $refs[menu === 'op' ? 'botonOp' : 'botonValor'])"
                class="space-y-2 p-1.5"
            >
                <template x-if="opPanel === 'last'">
                    <label class="block space-y-1 text-xs font-medium text-content-subtle">
                        <span>{{ __('zygma-ui::date-filter.days_label') }}</span>
                        <input type="number" min="1" max="3650" step="1" x-model.number="borrador.days" class="{{ $campo }}">
                    </label>
                </template>

                {{-- El rango en un solo calendario: el primer clic marca Desde y
                     el segundo Hasta. El `pick` copia el valor en el acto: Enter
                     en el campo de fecha envía el formulario antes de que el
                     `x-model` llegue. --}}
                <template x-if="opPanel === 'between'">
                    <x-zygma-calendar range x-model="borrador.rango" x-on:pick="borrador.rango = $event.detail" :today="$config['today']" autofocus bleed />
                </template>

                <template x-if="opPanel && opPanel !== 'last' && opPanel !== 'between'">
                    <x-zygma-calendar x-model="borrador.a" x-on:pick="borrador.a = $event.detail" :today="$config['today']" autofocus bleed />
                </template>

                <div class="flex justify-end gap-2">
                    <button type="button" x-on:click="vista = 'lista'; $nextTick(() => $refs.lista?.focus())" class="h-8 cursor-pointer rounded-lg px-2.5 text-[13px] text-content-muted hover:bg-panel-alt hover:text-content">{{ __('zygma-ui::date-filter.back') }}</button>
                    <x-zygma-btn type="submit">{{ __('zygma-ui::date-filter.apply') }}</x-zygma-btn>
                </div>
            </form>
        </template>
    </div>
    </template>

    {{ \Zygma\Ui\Support\ConfigEnScript::script($config) }}
</div>
