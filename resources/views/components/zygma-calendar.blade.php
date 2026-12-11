{{--
    Un calendario en línea: el mes en una cuadrícula, la semana desde el lunes
    y ‹ › para cambiar de mes. Sustituye al calendario del navegador, que cada
    navegador pinta a su manera y que no sigue el tema.

    Elige un día o, con `range`, un rango: el primer clic marca el inicio, el
    segundo el fin —en el orden que sea— y los días de en medio se tiñen; al
    pasar el ratón se ve el rango antes de cerrarlo. Un tercer clic empieza
    otro.

    Lo que viaja por `wire:model` es ISO, `YYYY-MM-DD`: una cadena, o con
    `range` una lista de dos, `[desde, hasta]`. A medio elegir el rango, el
    segundo es `null`.

    Arriba, un campo para escribir la fecha, porque buscar un día de hace años
    a golpe de flecha es tedioso; con `range`, dos. Va por secciones —día,
    mes, año— y cada una llena salta a la siguiente: 12101998 queda en
    12/10/1998. El formato sale del idioma y el usuario lo cambia con el
    botón de al lado (dd/mm/aaaa, mm/dd/aaaa, aaaa-mm-dd); se guarda en el
    navegador y lo siguen los demás calendarios. Con Enter o al salir, el día
    se elige y el mes salta a él; si no es una fecha, o cae fuera de los
    límites, el campo se marca y no se aplica.

    Va sin marco: suelto en una pantalla, se mete en un panel; dentro del chip
    de fecha y del selector de día, el marco es el de su panel. El mes es una
    rejilla ARIA (DUI-63): con el foco en un día, las flechas mueven el día,
    Inicio y Fin van al lunes y al domingo, RePág y AvPág cambian de mes y,
    con Mayús, de año; Enter y Espacio eligen. Cada elección sale además como
    evento `pick`, con el valor en `detail`.

    Con `cell` es el editor de la fecha de una celda de captura (DUI-38), como
    el combobox de celda: el campo es la celda, de borde a borde, y el mes va
    en un panel pegado al borde del <td>, recto y sin sombra, que sigue a lo
    que se teclea. Se escribe de corrido —23/10, 23/10/26, 23/10/2026, en el
    orden del formato elegido, o «hoy»— y el modelo cambia solo al decidir:
    Enter, Tab, salir o un clic en un día. Enter avisa además con
    `zygma-cell-enter`, que burbujea, un tick después; con una fecha que no
    lo es, el campo se marca y Enter no sigue. Escape es de la celda.

    Con `field` es la fecha de un formulario, que es lo que pinta x-zygma-date
    (DUI-62): el campo por secciones en la caja del campo de texto, y el mes
    en un panel que abre el botón de la caja y que cierra al elegir. El
    formato no se elige aquí: sigue al que se eligió en otro calendario. El
    rótulo, la pista y el error salen de `Support\Campo`, como en los demás
    campos, y valen también para el calendario en línea.
--}}
@props([
    // El valor de partida sin `wire:model`: un ISO, o con `range` una lista de dos.
    'value' => null,
    // Elegir un rango en vez de un día.
    'range' => false,
    // Los límites, en ISO. Fuera de ellos el día no se puede elegir.
    'min' => null,
    'max' => null,
    // Hoy, en ISO. Sin él, el de la aplicación: es el día que se marca.
    'today' => null,
    // Llevar el foco al día elegido —o a hoy— al aparecer, como al abrirlo
    // dentro de un panel.
    'autofocus' => false,
    // La línea bajo el campo, de lado a lado del marco y no solo del ancho
    // del calendario. El marco tiene que estar posicionado (`relative`, o el
    // `fixed` de un panel): la línea estira hasta sus bordes.
    'bleed' => false,
    // El editor de la fecha de una celda de captura. Sin `range`.
    'cell' => false,
    // Una expresión de JS, como la de `x-model`: lo primero tecleado. La
    // celda le pasa la tecla con la que se abrió.
    'query' => null,
    // La fecha de un formulario: la caja y el mes en un panel. Sin `range`.
    'field' => false,
    // Rótulo, pista, id y obligatorio, como en el campo de texto. No van en
    // la celda: el encabezado de la columna ya dice lo que dirían.
    'label' => null,
    'hint' => null,
    'id' => null,
    'required' => false,
])

@php
    $cell = $cell && ! $range;
    $field = $field && ! $range && ! $cell;

    // Enlace, id y error, los de todos los campos (DUI-62). En la celda, el
    // enlace va a la raíz, que es la de Alpine, y lo demás que pone la celda
    // —su nombre, su error— al campo, como en el combobox.
    $pieza = \Zygma\Ui\Support\Campo::de($attributes, $field ? 'zygma-date' : 'zygma-calendar', $id, $errors ?? null);
    $enlace = $pieza->enlace;
    $uid = $pieza->id;
    $describe = $cell ? null : $pieza->describe($hint);

    $config = [
        'value' => $value,
        'cell' => $cell,
        'field' => $field,
        // El error del servidor viaja aquí y no en un atributo: lo que
        // cambia entre renders tiene que ir en la configuración (DUI-56).
        'invalid' => $pieza->error !== null,
        'describe' => $describe,
        'hoy' => __('zygma-ui::day-picker.today'),
        // El aviso de una fecha que no lo es, con el patrón del formato.
        'aviso' => __('zygma-ui::calendar.invalid'),
        'range' => (bool) $range,
        'min' => $min,
        'max' => $max,
        'today' => $today ?? now()->toDateString(),
        'autofocus' => (bool) $autofocus,
        'locale' => str_replace('_', '-', app()->getLocale()),
        'letters' => __('zygma-ui::calendar.letters'),
        'sections' => __('zygma-ui::calendar.sections'),
    ];

    // La lógica va en el `x-data`, como en el resto de los paneles de fecha:
    // con `wire:navigate` no hay garantía de que un script corra antes.
    $logica = <<<'JS'
    {
        cfg: cfg,
        valor: cfg.value ?? (cfg.range ? [null, null] : null),
        mes: '',
        foco: '',
        sobre: null,
        // Solo la primera vez: al cambiar de mes los días se vuelven a crear,
        // y el foco tiene que quedarse en la flecha que se pulsó. Y nunca si
        // el foco ya está dentro: quien empezó a escribir la fecha lo perdería.
        enfocar: cfg.autofocus,
        // Las secciones de cada campo —uno, o con `range` Desde y Hasta— y
        // el formato en que se escriben, que el usuario puede cambiar.
        seg: [{ day: '', month: '', year: '' }, { day: '', month: '', year: '' }],
        error: [false, false],
        formato: null,
        menuFormato: false,
        // Si el último cambio del valor salió de aquí dentro: entonces el mes
        // ya está donde debe y no hay que saltar.
        propio: false,
        // En la celda: lo que enseña el campo, si es tecleado —y entonces
        // no se pisa con lo que llegue de fuera—, si no es una fecha, y la
        // que se lee mientras se teclea, que el mes resalta.
        texto: '',
        escrito: false,
        // El cursor lo colocó quien escribe —flechas, Inicio, Fin, un clic—:
        // desde ahí lo tecleado va donde lo puso.
        colocado: false,
        invalido: false,
        propuesta: null,
        // En el formulario: si el mes está abierto en su panel.
        abierto: false,

        // Abre en el mes de lo elegido; sin nada, en el de hoy si cabe, y si
        // no, en el del límite. El valor de `x-model` o `wire:model` llega una
        // vuelta después de `init`: el `$watch` lleva el mes a lo que llegue de
        // fuera.
        init() {
            let guardado = null;
            try { guardado = localStorage.getItem('zygma-ui.calendar.formato') } catch (e) {}
            this.formato = ['dmy', 'mdy', 'ymd'].includes(guardado) ? guardado : this.formatoDelIdioma();
            this.irA(this.inicio);
            this.sincronizar();
            this.$watch('valor', () => {
                if (! this.propio) this.irA(this.inicio);
                this.propio = false;
                this.sincronizar();
                if (this.cfg.cell && ! this.escrito) this.texto = this.enTexto(this.valor);
            });

            // La tecla que abrió la celda entra como lo primero tecleado.
            const consulta = __QUERY__;
            if (this.cfg.cell && consulta != null && consulta !== '') {
                this.texto = String(consulta);
                this.teclearCelda();
            }
        },

        // La fecha como se escribe, en el formato elegido: 23/10/2026.
        enTexto(iso) {
            if (! iso) return '';
            const partes = { day: iso.slice(8), month: iso.slice(5, 7), year: iso.slice(0, 4) };
            return this.orden.map(t => partes[t]).join(this.separador);
        },

        // Lo tecleado en la celda a ISO: `null` si está vacío, `false` si no
        // es una fecha o cae fuera de los límites. Con dos partes, el año es
        // el de hoy; con cuatro cifras delante, va primero.
        leerTexto(texto) {
            const t = texto.trim();
            if (! t) return null;
            const pliega = (s) => s.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();
            if (pliega(t) === pliega(this.cfg.hoy)) return this.dentro(this.cfg.today) ? this.cfg.today : false;
            const g = t.match(/\d+/g);
            if (/[^\d\s\/.-]/.test(t) || ! g || g.length < 2 || g.length > 3) return false;
            const orden = g[0].length === 4 ? ['year', 'month', 'day'] : (this.formato === 'dmy' ? ['day', 'month', 'year'] : ['month', 'day', 'year']);
            const v = { year: this.cfg.today.slice(0, 4) };
            orden.forEach((tipo, k) => { if (g[k] !== undefined) v[tipo] = g[k] });
            if (! v.day || ! v.month || v.day.length > 2 || v.month.length > 2 || ! [2, 4].includes(v.year.length)) return false;
            const iso = this.aIso(v);
            return iso && this.dentro(iso) ? iso : false;
        },

        // Teclear en la celda: el mes sigue a la fecha que se lee. La primera
        // tecla sobre la fecha que había la reemplaza, como en el combobox: la
        // selección del texto llega un tick después, y quien tecleaba al
        // llegar escribía «29/10/20263». Si ya colocó el cursor, no: el día
        // seleccionado con Mayús+→ se reemplaza solo.
        teclearCelda(e = null) {
            if (! this.escrito && ! this.colocado) {
                if (e?.inputType === 'insertText') this.texto = e.data;
                else if (e?.inputType?.startsWith('delete')) this.texto = '';
            }
            this.escrito = true;
            this.invalido = false;
            this.propuesta = this.leerTexto(this.texto) || null;
            if (this.propuesta) { this.mes = this.propuesta.slice(0, 7); this.foco = this.propuesta }
        },

        // Fijar el valor de la celda: lo único que cambia el modelo.
        fijar(iso) {
            this.escrito = false;
            this.invalido = false;
            this.propuesta = null;
            this.texto = this.enTexto(iso);
            if (iso) { this.mes = iso.slice(0, 7); this.foco = iso }
            if (iso !== (this.valor || null)) { this.propio = true; this.valor = iso }
        },

        // Decidir lo tecleado: si es una fecha —o nada—, se fija. Si no, no.
        decidir() {
            if (! this.escrito) return true;
            const iso = this.leerTexto(this.texto);
            if (iso === false) return false;
            this.fijar(iso);
            return true;
        },

        // Enter fija y avisa a la celda en el siguiente tick, cuando el valor
        // ya llegó al `x-model`; con una fecha que no lo es, marca el campo y
        // no sigue. El Enter nativo no sigue nunca: nadie guarda el de antes.
        enter(e) {
            e.stopPropagation();
            // A media composición (IME), Enter confirma el carácter, no la fecha.
            if (e.isComposing || e.keyCode === 229) return;
            e.preventDefault();
            // Lo que no es una fecha se marca y se avisa a la celda con
            // `zygma-cell-invalid` y cómo escribirla (DUI-66): el tinte solo no
            // le decía nada al motor ni al lector.
            if (! this.decidir()) {
                this.invalido = true;
                this.$root.dispatchEvent(new CustomEvent('zygma-cell-invalid', { bubbles: true, detail: { message: this.cfg.aviso.replace(':patron', this.patronDe(this.formato)) } }));
                return;
            }
            const raiz = this.$root;
            this.$nextTick(() => raiz.dispatchEvent(new CustomEvent('zygma-cell-enter', { bubbles: true, detail: { value: this.valor, ctrlKey: e.ctrlKey, metaKey: e.metaKey } })));
        },

        // Tab y salir fijan lo tecleado si es una fecha; si no, lo descartan.
        // Tab no se previene: el foco sigue su camino y la celda guarda.
        soltar() {
            if (this.decidir()) return;
            this.fijar(this.valor);
        },

        // Abrir el mes del formulario: lo tecleado se aplica antes, para abrir
        // en su mes, y el foco cae en el día. Cerrarlo devuelve el foco al
        // botón, salvo con Tab, que sigue su camino desde él.
        abrirMes() {
            this.escribir(0);
            this.irA(this.inicio);
            this.abierto = true;
            this.$nextTick(() => this.$refs.dias.querySelector('[data-dia="' + this.foco + '"]')?.focus());
        },
        cerrarMes(devolver = true) {
            if (! this.abierto) return;
            this.abierto = false;
            if (devolver) this.$nextTick(() => this.$refs.abre.focus());
        },

        irA(iso) {
            const hoy = this.cfg.today;
            // `||` y no `??`: una celda vacía llega como '' y no como null.
            const base = iso || (this.dentro(hoy) ? hoy : (this.cfg.max ?? this.cfg.min ?? hoy));
            this.mes = base.slice(0, 7);
            this.foco = base;
        },

        // El formato del idioma, del orden de las partes de un día cualquiera
        // con día, mes y año distintos: dmy, mdy o ymd.
        formatoDelIdioma() {
            const orden = new Intl.DateTimeFormat(this.cfg.locale, { day: '2-digit', month: '2-digit', year: 'numeric' })
                .formatToParts(new Date(2026, 10, 23)).filter(p => p.type !== 'literal').map(p => p.type[0]).join('');
            return ['dmy', 'mdy', 'ymd'].includes(orden) ? orden : 'dmy';
        },
        get orden() { return { dmy: ['day', 'month', 'year'], mdy: ['month', 'day', 'year'], ymd: ['year', 'month', 'day'] }[this.formato] },
        get separador() { return this.formato === 'ymd' ? '-' : '/' },
        patronDe(f) {
            const orden = { dmy: ['day', 'month', 'year'], mdy: ['month', 'day', 'year'], ymd: ['year', 'month', 'day'] }[f];
            return orden.map(t => this.cfg.letters[t]).join(f === 'ymd' ? '-' : '/');
        },
        largo(tipo) { return tipo === 'year' ? 4 : 2 },

        // Cambiar el formato: para este calendario y, guardado en el
        // navegador, para todos los de la página y las siguientes visitas.
        elegirFormato(f) {
            this.formato = f;
            this.menuFormato = false;
            try { localStorage.setItem('zygma-ui.calendar.formato', f) } catch (e) {}
            window.dispatchEvent(new CustomEvent('zygma-calendar-formato', { detail: f }));
        },

        sincronizar() {
            const partes = (iso) => iso ? { day: iso.slice(8), month: iso.slice(5, 7), year: iso.slice(0, 4) } : { day: '', month: '', year: '' };
            this.seg = [partes(this.inicio), partes(this.fin)];
            this.error = [false, false];
        },

        // Las secciones del campo `i` a ISO: `null` si están vacías, `false`
        // si falta una o no es una fecha. Un año de dos cifras es de este
        // siglo salvo que caiga más de diez años en el futuro: 26 es 2026 y
        // 98, 1998.
        leer(i) {
            const v = this.seg[i];
            if (! v.day && ! v.month && ! v.year) return null;
            if (! v.day || ! v.month || ! v.year) return false;
            return this.aIso(v);
        },

        // Día, mes y año en texto a ISO, o `false` si no es una fecha.
        aIso(v) {
            // Uno, dos o cuatro dígitos: con tres, «202» llegaba al modelo como `202-10-12`.
            if (! [1, 2, 4].includes(v.year.length)) return false;
            const corto = Number(v.year), pivote = Number(this.cfg.today.slice(2, 4)) + 10;
            const y = v.year.length <= 2 ? corto + (corto > pivote ? 1900 : 2000) : corto, m = Number(v.month), d = Number(v.day);
            const f = new Date(y, m - 1, d);
            if (f.getFullYear() !== y || f.getMonth() !== m - 1 || f.getDate() !== d) return false;
            return this.iso(f);
        },

        seccion(i, tipo) { return this.$refs['campo' + i]?.querySelector('[data-seg="' + tipo + '"]') },
        saltar(i, tipo, paso) {
            const k = this.orden.indexOf(tipo) + paso;
            const destino = this.orden[k] && this.seccion(i, this.orden[k]);
            if (destino) { destino.focus(); destino.select() }
            return !! destino;
        },

        // Escribir en una sección: solo cifras; llena, salta a la siguiente.
        // Un día que empieza por 4-9 o un mes que empieza por 2-9 no admite
        // otra cifra: se completa con un cero y salta.
        teclear(i, tipo, el) {
            let v = el.value.replace(/\D/g, '').slice(0, this.largo(tipo));
            if (v.length === 1 && ((tipo === 'day' && v > '3') || (tipo === 'month' && v > '1'))) v = '0' + v;
            this.seg[i][tipo] = v;
            el.value = v;
            this.error[i] = false;
            if (v.length === this.largo(tipo)) this.saltar(i, tipo, 1);
        },

        teclaSeccion(i, tipo, e) {
            const el = e.target, vacio = el.value === '';
            if (e.key === 'Backspace' && vacio) { e.preventDefault(); this.saltar(i, tipo, -1); return }
            if (['/', '-', '.', ' '].includes(e.key)) {
                e.preventDefault();
                if (el.value.length === 1 && tipo !== 'year') { this.seg[i][tipo] = '0' + el.value; el.value = this.seg[i][tipo] }
                this.saltar(i, tipo, 1);
                return;
            }
            if (e.key === 'ArrowLeft' && el.selectionStart === 0 && this.saltar(i, tipo, -1)) { e.preventDefault(); return }
            if (e.key === 'ArrowRight' && el.selectionStart === el.value.length && this.saltar(i, tipo, 1)) { e.preventDefault(); return }
            if (e.key === 'Enter') this.escribir(i, e);
        },

        // Pegar una fecha entera en cualquier sección la reparte: con
        // separadores, por grupos; sin ellos, por el largo de cada sección.
        pegar(i, e) {
            const texto = (e.clipboardData ?? window.clipboardData).getData('text');
            const grupos = texto.match(/\d+/g);
            if (! grupos) return;
            e.preventDefault();
            let trozos = grupos;
            if (grupos.length === 1) {
                const cifras = grupos[0];
                let n = 0;
                trozos = this.orden.map(t => { const t2 = cifras.slice(n, n + this.largo(t)); n += this.largo(t); return t2 });
            }
            const orden = trozos[0]?.length === 4 ? ['year', 'month', 'day'] : this.orden;
            orden.forEach((t, k) => this.seg[i][t] = (trozos[k] ?? '').slice(0, this.largo(t)));
            this.seccion(i, this.orden[2])?.focus();
            this.escribir(i);
        },

        // Al salir del campo —no de una sección a otra del mismo—, aplicar.
        salir(i, e) {
            if (! this.$refs['campo' + i]?.contains(e.relatedTarget)) this.escribir(i);
        },

        // Aplicar el campo `i`: con Enter o al salir. Enter dentro de un
        // formulario lo enviaría: en un rango, Enter en Desde pasa a Hasta, y
        // en Hasta solo se deja pasar con los dos puestos.
        escribir(i, e = null) {
            // Enter a media composición (IME) lo confirma el compositor, no elige.
            if (e && (e.isComposing || e.keyCode === 229)) return;
            const iso = this.leer(i);
            // En el formulario, vaciar las secciones vacía la fecha, con `''`:
            // cabe en una propiedad `string` y en una `?string`, y un null en
            // la primera sería un 500. Fuera de él, vuelven a lo que había.
            if (iso === null) {
                if (this.cfg.field && this.valor) { this.propio = true; this.valor = ''; this.$dispatch('pick', '') }
                this.sincronizar();
                return;
            }
            if (iso === false || ! this.dentro(iso)) { this.error[i] = true; e?.preventDefault(); return }
            this.error[i] = false;

            let nuevo = iso;
            if (this.cfg.range) {
                const [a, b] = this.valor ?? [null, null];
                nuevo = i === 0 ? [iso, b] : [a, iso];
                if (nuevo[0] && nuevo[1] && nuevo[1] < nuevo[0]) nuevo = [nuevo[1], nuevo[0]];
            }
            this.mes = iso.slice(0, 7);
            this.foco = iso;
            if (JSON.stringify(nuevo) !== JSON.stringify(this.valor)) {
                this.propio = true;
                this.valor = nuevo;
                this.$dispatch('pick', this.valor);
            } else {
                this.sincronizar();
                // Enter aplica aunque la fecha no cambie, como el clic. Al salir
                // del campo, no: cerraría el panel al pulsar un día.
                if (e) this.$dispatch('pick', this.valor);
            }

            if (e && this.cfg.range && (i === 0 || ! this.valor[0])) {
                e.preventDefault();
                this.seccion(i === 0 ? 1 : 0, this.orden[0])?.focus();
            }
        },

        d(iso) { const [y, m, d] = iso.split('-').map(Number); return new Date(y, m - 1, d) },
        iso(f) { return [String(f.getFullYear()).padStart(4, '0'), String(f.getMonth() + 1).padStart(2, '0'), String(f.getDate()).padStart(2, '0')].join('-') },
        mas(iso, n) { const f = this.d(iso); f.setDate(f.getDate() + n); return this.iso(f) },
        mesMas(n) { const [y, m] = this.mes.split('-').map(Number); return this.iso(new Date(y, m - 1 + n, 1)).slice(0, 7) },
        dentro(iso) { return (! this.cfg.min || iso >= this.cfg.min) && (! this.cfg.max || iso <= this.cfg.max) },

        get inicio() { return this.cfg.range ? (this.valor?.[0] ?? null) : this.valor },
        get fin() { return this.cfg.range ? (this.valor?.[1] ?? null) : null },

        get titulo() {
            const t = new Intl.DateTimeFormat(this.cfg.locale, { month: 'long' }).format(this.d(this.mes + '-01'));
            return t.charAt(0).toUpperCase() + t.slice(1) + ' ' + this.mes.slice(0, 4);
        },

        // El 1 de enero de 2024 fue lunes: de ahí salen las iniciales en orden,
        // y los nombres enteros, que es lo que oye el lector en la cabecera.
        get semana() { return this.diasDeLaSemana('narrow').map(d => d.toUpperCase()) },
        get semanaLarga() { return this.diasDeLaSemana('long') },
        diasDeLaSemana(estilo) {
            const f = new Intl.DateTimeFormat(this.cfg.locale, { weekday: estilo });
            return [...Array(7)].map((_, i) => f.format(new Date(2024, 0, 1 + i)));
        },

        // Los huecos antes del día 1 son `null`, para que el lunes caiga en la
        // primera columna.
        get celdas() {
            const [y, m] = this.mes.split('-').map(Number);
            const hueco = (new Date(y, m - 1, 1).getDay() + 6) % 7;
            const dias = new Date(y, m, 0).getDate();
            return [...Array(hueco).fill(null), ...[...Array(dias)].map((_, i) => this.mes + '-' + String(i + 1).padStart(2, '0'))];
        },

        // Las celdas en semanas, las filas de la rejilla: la última se completa
        // con huecos para que tenga sus siete columnas.
        get semanas() {
            const c = this.celdas;
            return [...Array(Math.ceil(c.length / 7))].map((_, f) => [...c.slice(f * 7, f * 7 + 7), ...Array(7).fill(null)].slice(0, 7));
        },

        get puedeAtras() { return ! this.cfg.min || this.mesMas(-1) >= this.cfg.min.slice(0, 7) },
        get puedeAdelante() { return ! this.cfg.max || this.mesMas(1) <= this.cfg.max.slice(0, 7) },

        navegar(n) {
            if (n < 0 ? ! this.puedeAtras : ! this.puedeAdelante) return;
            this.mes = this.mesMas(n);
            // El 1, o el mínimo si cae a mitad de este mes: un 1 apagado
            // dejaba la rejilla sin ninguna parada de Tab.
            const primero = this.mes + '-01';
            this.foco = this.cfg.min && primero < this.cfg.min ? this.cfg.min : primero;
        },

        // Cada elección sale también como evento `pick`, con el valor nuevo en
        // `detail`: quien lo envuelve puede actuar sin esperar a que el
        // modelo se sincronice.
        elegir(iso) {
            if (! this.dentro(iso)) return;
            this.foco = iso;
            const [a, b] = this.cfg.range ? (this.valor ?? [null, null]) : [];
            const nuevo = ! this.cfg.range ? iso : (! a || b ? [iso, null] : (iso < a ? [iso, a] : [a, iso]));
            if (JSON.stringify(nuevo) !== JSON.stringify(this.valor)) {
                this.propio = true;
                this.valor = nuevo;
            }
            this.$dispatch('pick', this.valor);
            if (this.cfg.field) this.cerrarMes();
        },

        // El tramo teñido: el rango cerrado, o mientras se elige, hasta el
        // día bajo el ratón.
        get tramo() {
            const a = this.inicio, b = this.fin ?? (this.cfg.range ? this.sobre : null);
            if (! a || ! b || a === b) return null;
            return a < b ? [a, b] : [b, a];
        },

        elegido(iso) { return iso === this.inicio || iso === this.fin },
        // Lo que la rejilla anuncia como elegido: los extremos y, con el rango
        // cerrado, los días de en medio. La vista previa del ratón, no.
        seleccionado(iso) { return this.elegido(iso) || (!! this.fin && iso > this.inicio && iso < this.fin) },
        entre(iso) { return !! this.tramo && iso > this.tramo[0] && iso < this.tramo[1] },

        // El tinte de la celda, no del botón: así los días de en medio se
        // tocan y el rango se lee como una banda. Los extremos se tiñen solo
        // hacia dentro.
        banda(iso) {
            if (! iso || ! this.tramo) return '';
            if (this.entre(iso)) return 'bg-primary-500/10';
            if (iso === this.tramo[0]) return 'bg-linear-to-r from-transparent from-50% to-primary-500/10 to-50%';
            if (iso === this.tramo[1]) return 'bg-linear-to-l from-transparent from-50% to-primary-500/10 to-50%';
            return '';
        },

        // El día fuera de los límites se apaga y no reacciona al ratón: antes
        // era un botón `disabled`, y ahora es la celda la que lo dice.
        tono(iso) {
            if (this.elegido(iso)) return 'cursor-pointer bg-primary-600 font-medium text-white dark:bg-primary-500';
            if (! this.dentro(iso)) return 'cursor-default text-content opacity-35';
            if (iso === this.propuesta) return 'cursor-pointer bg-panel-alt font-medium text-content ring-1 ring-inset ring-line-strong';
            if (iso === this.cfg.today) return 'cursor-pointer font-semibold text-primary-600 hover:bg-panel-alt dark:text-primary-400';
            return 'cursor-pointer text-content hover:bg-panel-alt';
        },

        // Elegir un día con el clic, Enter o Espacio. En la celda, fijarlo.
        activar(iso) {
            if (! iso || ! this.dentro(iso)) return;
            this.cfg.cell ? this.fijar(iso) : this.elegir(iso);
        },

        larga(iso) { return new Intl.DateTimeFormat(this.cfg.locale, { dateStyle: 'full' }).format(this.d(iso)) },

        // El teclado de la rejilla, el del patrón de calendario de las guías
        // de ARIA: flechas por día y semana, Inicio y Fin al lunes y al
        // domingo, RePág y AvPág por mes y, con Mayús, por año. Enter y
        // Espacio eligen el día con el foco.
        teclas(e) {
            if (e.key === 'Enter' || e.key === ' ') {
                if (! e.target.dataset?.dia) return;
                e.preventDefault();
                this.activar(e.target.dataset.dia);
                return;
            }
            const semana = (this.d(this.foco).getDay() + 6) % 7;
            const pasos = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7, Home: -semana, End: 6 - semana };
            let destino = null;
            if (e.key in pasos) destino = this.mas(this.foco, pasos[e.key]);
            if (e.key === 'PageUp' || e.key === 'PageDown') {
                // El mismo día del mes de al lado, o su último si no lo tiene:
                // `setMonth` desbordaba, y del 31 de enero se caía en marzo.
                const f = this.d(this.foco), dia = f.getDate();
                f.setDate(1);
                f.setMonth(f.getMonth() + (e.key === 'PageUp' ? -1 : 1) * (e.shiftKey ? 12 : 1));
                f.setDate(Math.min(dia, new Date(f.getFullYear(), f.getMonth() + 1, 0).getDate()));
                destino = this.iso(f);
            }
            if (! destino) return;
            e.preventDefault();
            if (! this.dentro(destino)) return;
            this.foco = destino;
            this.mes = destino.slice(0, 7);
            this.$nextTick(() => this.$refs.dias.querySelector('[data-dia="' + destino + '"]')?.focus());
        },
    }
    JS;

    // La configuración viaja en un `<script>` hijo y no en el `x-data`
    // (DUI-56). `__QUERY__` sí se queda: es código del marcado, y solo cambia
    // si cambia la vista.
    $estado = \Zygma\Ui\Support\ConfigEnScript::xData(str_replace('__QUERY__', $query ?? 'null', $logica));

    $ancla = "(\$refs.celda.closest('td') ?? \$refs.celda)";
    // El formulario ocupa su fila, como el campo de texto, salvo que `class`
    // traiga su ancho.
    $anchoPropio = (bool) preg_match('/(^|\s)!?w-/', (string) $attributes->get('class'));

    $flecha = 'inline-flex size-8 cursor-pointer items-center justify-center rounded-lg text-content-muted transition-colors hover:bg-panel-alt hover:text-content focus-visible:outline-2 focus-visible:outline-primary-600 disabled:cursor-default disabled:opacity-40 disabled:hover:bg-transparent';
    $icono = 'size-3.5 shrink-0 fill-none stroke-current';
@endphp

{{-- En el formulario, la caja es la del campo de texto: su brillo y su aviso
     de inválido viven en su hoja. --}}
@if ($field)
    @include('zygma-ui::parts.hojas.input')
@endif

<div
    @unless ($cell) {{ $attributes->except('class') }} @endunless
    x-data="{{ $estado }}"
    x-init="{{ \Zygma\Ui\Support\ConfigEnScript::RELEER }}"
    x-id="['zygma-calendar-mes']"
    x-modelable="valor"
    @if ($cell) {{ $enlace }} @endif
    {{-- Con `range` es más ancho: los dos campos, Desde y Hasta, necesitan
         aire para leerse. En la celda no mide nada: el campo se coloca
         contra el <td> y el mes va en su panel. --}}
    {{ $attributes->only('class')->class([
        'select-none text-sm' => ! $cell && ! $field,
        'w-72' => $range,
        'w-64' => ! $range && ! $cell && ! $field,
        'w-full' => $field && ! $anchoPropio,
        'relative' => ! $bleed && ! $cell && ! $field,
    ]) }}
>
    @if ($label && ! $cell)
        {{-- Sin `for`: el control es un grupo de secciones, que no es un
             campo. El rótulo lo nombra y lleva el foco a la primera. --}}
        <label id="{{ $uid }}-label" x-on:click="seccion(0, orden[0])?.focus()" class="mb-1 block text-sm font-medium text-content">
            {{ $label }}

            @if ($required)
                <span class="text-danger" aria-hidden="true">*</span>
                <span class="sr-only">{{ __('zygma-ui::input.required') }}</span>
            @endif
        </label>
    @endif

    @if ($cell)
        {{-- El campo es la celda: el editor del contrato de la celda de
             captura, sin borde, radio, sombra ni anillo propios. El error de
             la celda lo pone ella con `aria-invalid`; el de una fecha que no
             lo es, este, con `data-invalido`. Los dos tiñen igual. --}}
        <input
            type="text"
            x-ref="celda"
            x-model="texto"
            autocomplete="off"
            spellcheck="false"
            x-init="$el.focus(); escrito || $nextTick(() => escrito || colocado || $el.select())"
            x-on:input="teclearCelda($event)"
            x-on:keydown="['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes($event.key) && (colocado = true)"
            x-on:mousedown="colocado = true"
            x-on:keydown.enter="enter($event)"
            x-on:keydown.tab="soltar()"
            x-on:blur="soltar()"
            x-bind:data-invalido="invalido"
            x-bind:placeholder="patronDe(formato)"
            @unless ($attributes->has('x-bind:aria-invalid')) x-bind:aria-invalid="invalido ? 'true' : null" @endunless
            {{ $attributes->except(['class', ...array_keys($enlace->getAttributes())])->class([
                'absolute inset-0 z-10 size-full min-w-0 border-0 bg-panel px-4 text-base sm:text-sm text-content tabular-nums outline-none',
                'aria-invalid:bg-[color-mix(in_oklab,var(--ui-danger)_7%,var(--ui-panel))] data-invalido:bg-[color-mix(in_oklab,var(--ui-danger)_7%,var(--ui-panel))]',
            ]) }}
        >

        {{-- El mes sale al `body` y se ancla al <td>, como la lista del
             combobox de celda: pegado a su borde, recto y sin sombra. No toma
             el foco (`mousedown.prevent`), que se queda en el campo. --}}
        <template x-teleport="body">
        <div
            x-anchor.fixed.bottom-start="{ getBoundingClientRect: () => {{ $ancla }}.getBoundingClientRect(), contextElement: {{ $ancla }} }"
            x-on:mousedown.prevent
            class="z-50 w-64 select-none border border-line-strong bg-panel p-2 text-sm"
        >
    @else
    {{-- Escribir la fecha por secciones —día, mes, año— en el formato que el
         usuario prefiera; con `range`, Desde y Hasta. Cada sección llena
         salta a la siguiente. --}}
    {{-- En el formulario, la fila es solo la caja. El clic fuera cierra
         también su mes, que vive en el `body`, y Escape lo cierra desde la
         caja, adonde se puede volver con el mes abierto. --}}
    <div
        @class(['relative mb-2 flex items-center pb-2.5' => ! $field, 'gap-2' => $range, 'gap-1.5' => ! $range && ! $field])
        x-on:zygma-calendar-formato.window="formato = $event.detail"
        x-on:click.outside="menuFormato = false; if (abierto && ! $refs.mes.contains($event.target)) cerrarMes(false)"
        x-on:keydown.escape="if (abierto) { $event.stopPropagation(); cerrarMes() }"
    >
        @foreach ($range ? [0 => 'from', 1 => 'to'] : [0 => 'date'] as $i => $rotulo)
            <div
                @if ($i === 0) id="{{ $uid }}" @endif
                x-ref="campo{{ $i }}"
                role="group"
                @if ($label && $i === 0 && ! $range) aria-labelledby="{{ $uid }}-label" @else aria-label="{{ __('zygma-ui::calendar.'.$rotulo) }}" @endif
                x-on:focusout="salir({{ $i }}, $event)"
                {{-- En el formulario, la caja del campo de texto: su alto, su
                     borde y su anillo. Con el error del servidor, su aviso,
                     corrido a la izquierda del botón. --}}
                @class([
                    'zygma-campo flex h-9 w-full items-center gap-1 rounded-md border ps-3 pe-1 text-content tabular-nums transition-colors focus-within:ring-2 focus-within:ring-primary-600 dark:focus-within:ring-primary-500' => $field,
                    'flex h-8 min-w-0 flex-1 items-center justify-center rounded-lg border bg-panel px-2 text-[13px] text-content tabular-nums focus-within:outline-none' => ! $field,
                ])
                @if ($field)
                    x-bind:class="{ 'border-danger': error[0], 'border-content-subtle hover:border-content-muted': ! error[0], 'zygma-campo-invalid zygma-campo-invalid-sufijo': cfg.invalid }"
                @else
                    x-bind:class="error[{{ $i }}] ? 'border-danger' : 'border-line focus-within:border-primary-500'"
                @endif
                x-bind:aria-invalid="error[{{ $i }}] || cfg.invalid"
            >
                <template x-for="(tipo, k) in orden" x-bind:key="tipo">
                    <span class="flex items-center">
                        <span x-show="k > 0" class="px-px font-mono text-content-subtle" x-text="separador" aria-hidden="true"></span>
                        <input
                            type="text"
                            inputmode="numeric"
                            autocomplete="off"
                            x-bind:data-seg="tipo"
                            x-bind:value="seg[{{ $i }}][tipo]"
                            x-bind:placeholder="cfg.letters[tipo]"
                            x-bind:maxlength="largo(tipo)"
                            x-bind:aria-label="cfg.sections[tipo]"
                            x-on:input="teclear({{ $i }}, tipo, $event.target)"
                            x-on:keydown="teclaSeccion({{ $i }}, tipo, $event)"
                            x-on:paste="pegar({{ $i }}, $event)"
                            x-on:focus="$event.target.select()"
                            {{-- El lector anuncia el error y la pista en cada sección,
                                 que es lo que toma el foco. Las secciones las clona
                                 Alpine al montarse, y un error que llega después no
                                 las vuelve a clonar: lo que cambia sale de `cfg`. --}}
                            @if ($describe) aria-describedby="{{ $describe }}" @endif
                            @if ($pieza->error !== null) aria-invalid="true" @endif
                            x-bind:aria-describedby="cfg.describe"
                            x-bind:aria-invalid="error[{{ $i }}] || cfg.invalid ? 'true' : null"
                            {{-- Monoespaciada: cada letra del patrón mide lo que la
                                 cifra que la sustituye, así «mm» o «aaaa» caben
                                 enteros en la caja de sus cifras con cualquier
                                 fuente. Sin borde ni anillo propios: el marco es el
                                 del campo, y @tailwindcss/forms le pondría los suyos
                                 a cada sección. --}}
                            class="min-w-0 border-0 bg-transparent p-0 text-center font-mono text-base shadow-none sm:text-sm placeholder:text-content-subtle focus:outline-none focus:ring-0"
                            x-bind:class="tipo === 'year' ? 'w-[4.5ch]' : 'w-[2.5ch]'"
                        >
                    </span>
                </template>

                @if ($field)
                    <button
                        type="button"
                        x-ref="abre"
                        x-on:click="abierto ? cerrarMes() : abrirMes()"
                        aria-haspopup="dialog"
                        aria-label="{{ __('zygma-ui::calendar.open') }}"
                        x-bind:aria-expanded="abierto"
                        title="{{ __('zygma-ui::calendar.open') }}"
                        class="{{ $flecha }} ms-auto shrink-0"
                    >
                        <svg class="{{ $icono }}" viewBox="0 0 24 24" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 2v4"/><path d="M16 2v4"/><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M3 10h18"/></svg>
                    </button>
                @endif
            </div>
        @endforeach

        @unless ($field)
        <button
            type="button"
            x-on:click="menuFormato = ! menuFormato"
            x-bind:aria-expanded="menuFormato"
            aria-label="{{ __('zygma-ui::calendar.format') }}"
            title="{{ __('zygma-ui::calendar.format') }}"
            class="{{ $flecha }} shrink-0"
        >
            <svg class="{{ $icono }}" viewBox="0 0 24 24" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 7h-9"/><path d="M14 17H5"/><circle cx="17" cy="17" r="3"/><circle cx="7" cy="7" r="3"/></svg>
        </button>

        <div x-show="menuFormato" x-cloak x-transition.opacity.duration.100ms class="zygma-dialog-chrome absolute end-0 top-10 z-10 w-40 rounded-xl border border-line bg-panel p-1 backdrop-blur-md shadow-[0_24px_64px_-16px_rgba(0,0,0,0.45)] dark:shadow-[0_28px_72px_-18px_rgba(0,0,0,0.8)]">
            <template x-for="f in ['dmy', 'mdy', 'ymd']" x-bind:key="f">
                <button type="button" x-bind:aria-pressed="formato === f" x-on:click="elegirFormato(f)"
                        class="flex w-full cursor-pointer items-center justify-between rounded-lg px-2.5 py-1.5 font-mono text-xs transition-colors hover:bg-panel-alt"
                        x-bind:class="formato === f ? 'text-content' : 'text-content-muted'">
                    <span x-text="patronDe(f)"></span>
                    <svg x-show="formato === f" class="size-3.5 shrink-0 fill-none stroke-current" viewBox="0 0 24 24" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                </button>
            </template>
        </div>
        @endunless
    </div>

    @if ($field)
        {{-- El mes sale al `body` y se ancla a la caja, como el panel del
             selector de día: no lo recorta una card con `overflow-hidden`.
             Escape lo cierra sin llegar a un diálogo de fuera; Tab lo cierra
             y sigue desde el botón, porque desde el final del `body` saldría
             de la página. --}}
        <template x-teleport="body">
        <div
            x-ref="mes"
            x-show="abierto"
            x-cloak
            x-transition.opacity.duration.100ms
            x-anchor.fixed.bottom-start.offset.6="abierto && { getBoundingClientRect: () => $refs.campo0.getBoundingClientRect(), contextElement: $refs.campo0 }"
            x-on:keydown.escape.stop.prevent="cerrarMes()"
            x-on:keydown.tab="$refs.abre.focus(); cerrarMes(false)"
            role="dialog"
            aria-label="{{ $label ?? __('zygma-ui::calendar.date') }}"
            class="zygma-dialog-chrome z-50 w-64 select-none rounded-xl border border-line bg-panel p-3 text-sm backdrop-blur-md shadow-[0_24px_64px_-16px_rgba(0,0,0,0.45)] dark:shadow-[0_28px_72px_-18px_rgba(0,0,0,0.8)]"
        >
    @else
    {{-- Una línea separa el campo del mes: arriba se escribe, abajo se
         elige. Absoluta y sin `top`: se queda a la altura de la fila de
         arriba y estira hasta los lados del contenedor posicionado —el propio
         calendario, o el marco con `bleed`—. --}}
    <div class="absolute inset-x-0 -mt-2 border-b border-line" aria-hidden="true"></div>
    @endif
    @endif

    <div class="mb-1 flex items-center justify-between">
        <span x-bind:id="$id('zygma-calendar-mes')" class="ps-1.5 font-medium text-content" x-text="titulo" aria-live="polite"></span>

        <div class="flex">
            <button type="button" x-on:click="navegar(-1)" x-bind:disabled="! puedeAtras" aria-label="{{ __('zygma-ui::calendar.previous') }}" class="{{ $flecha }}">
                <svg class="{{ $icono }}" viewBox="0 0 24 24" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
            </button>
            <button type="button" x-on:click="navegar(1)" x-bind:disabled="! puedeAdelante" aria-label="{{ __('zygma-ui::calendar.next') }}" class="{{ $flecha }}">
                <svg class="{{ $icono }}" viewBox="0 0 24 24" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
            </button>
        </div>
    </div>

    {{-- El mes es una rejilla, con el patrón de calendario de las guías de
         ARIA (DUI-63): la nombra el título del mes, cada columna dice su día
         entero y la celda toma el foco —una sola parada de Tab, la del día
         del foco— y dice si está elegida, si es hoy y si se puede elegir.
         Con `range` es de selección múltiple: los días de en medio también
         salen elegidos. --}}
    <div
        x-ref="dias"
        role="grid"
        x-bind:aria-labelledby="$id('zygma-calendar-mes')"
        @if ($range) aria-multiselectable="true" @endif
        x-on:keydown="teclas($event)"
        x-on:mouseleave="sobre = null"
        class="space-y-0.5"
    >
        <div role="row" class="grid grid-cols-7 text-center text-xs text-content-subtle">
            <template x-for="(inicial, i) in semana" x-bind:key="i">
                <span role="columnheader" class="py-1.5" x-bind:aria-label="semanaLarga[i]" x-text="inicial"></span>
            </template>
        </div>

        <template x-for="(fila, f) in semanas" x-bind:key="mes + '-' + f">
            <div role="row" class="grid grid-cols-7">
                <template x-for="(dia, i) in fila" x-bind:key="i">
                    {{-- La banda del rango va en la celda, de borde a borde, para
                         que los días de en medio se toquen; el día, en la pastilla
                         de dentro, que lleva también el anillo del foco. --}}
                    <div
                        role="gridcell"
                        x-bind:data-dia="dia"
                        x-bind:tabindex="dia ? (! cfg.cell && dia === foco ? 0 : -1) : null"
                        x-bind:aria-label="dia ? larga(dia) : null"
                        x-bind:aria-selected="dia ? seleccionado(dia) : null"
                        x-bind:aria-current="dia && dia === cfg.today ? 'date' : null"
                        x-bind:aria-disabled="dia && ! dentro(dia) ? 'true' : null"
                        x-on:click="activar(dia)"
                        x-on:mouseenter="sobre = dia"
                        x-on:focus="dia && (foco = dia)"
                        x-init="if (enfocar && dia && dia === foco) { enfocar = false; $nextTick(() => $root.contains(document.activeElement) || $el.focus()) }"
                        class="group flex justify-center outline-none"
                        x-bind:class="banda(dia)"
                    >
                        <span
                            x-show="dia"
                            class="flex size-8 items-center justify-center rounded-lg tabular-nums transition-colors group-focus-visible:outline-2 group-focus-visible:outline-primary-600"
                            x-bind:class="dia && tono(dia)"
                            x-text="dia && Number(dia.slice(8))"
                        ></span>
                    </div>
                </template>
            </div>
        </template>
    </div>

    @if ($cell || $field)
        </div>
        </template>
    @endif

    @unless ($cell)
        @include('zygma-ui::parts.pie', ['pieza' => $pieza, 'hint' => $hint])
    @endunless

    {{ \Zygma\Ui\Support\ConfigEnScript::script($config) }}
</div>
