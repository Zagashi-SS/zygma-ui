/*
 * El cerebro de <x-zygma-flow>: coloca las cajas y dibuja las aristas.
 *
 * El reparto de trabajo es el punto de todo esto. Dagre hace lo caro —decidir
 * en qué capa va cada nodo, en qué orden dentro de la capa, y por dónde pasa
 * cada arista— y devuelve coordenadas y puntos de quiebre. Aquí sólo se
 * traducen a CSS y a una `<path>`, que son treinta líneas.
 *
 * Sin eso, las aristas ortogonales que esquivan cajas serían varios cientos de
 * líneas de geometría con muchos casos raros. Con eso, no hay geometría.
 *
 * `dagre` es el global que deja `dagre.min.js`, que el componente inyecta justo
 * antes que este archivo. No se importa: el paquete lleva el bundle dentro
 * para no obligar a ninguna aplicación a tocar su Vite, que es la regla que
 * cumplen todos los demás componentes.
 */
(function () {
  /**
   * Una polilínea con las esquinas redondeadas.
   *
   * Dagre da los quiebres como vértices en ángulo recto. Redondearlos es acortar
   * el tramo antes y después de cada vértice y unirlos con un cuadrático que usa
   * el propio vértice como control: el codo sale exacto sin trigonometría.
   */
  function ruta(puntos, radio = 12) {
      if (puntos.length < 2) return '';

      const hacia = (desde, hasta, d) => {
          const dx = hasta.x - desde.x;
          const dy = hasta.y - desde.y;
          const largo = Math.hypot(dx, dy) || 1;
          // Nunca más de la mitad del tramo, o dos codos seguidos se comen.
          const t = Math.min(d, largo / 2) / largo;

          return { x: desde.x + dx * t, y: desde.y + dy * t };
      };

      let d = `M${puntos[0].x} ${puntos[0].y}`;

      for (let i = 1; i < puntos.length - 1; i++) {
          const antes = hacia(puntos[i], puntos[i - 1], radio);
          const despues = hacia(puntos[i], puntos[i + 1], radio);

          d += `L${antes.x} ${antes.y}Q${puntos[i].x} ${puntos[i].y} ${despues.x} ${despues.y}`;
      }

      const fin = puntos[puntos.length - 1];

      return `${d}L${fin.x} ${fin.y}`;
  }

  /**
   * Parte en dos los tramos diagonales, para que la polilínea salga en codos.
   *
   * Dagre elige los carriles —qué punto de quiebre evita qué caja— pero une los
   * puntos en línea recta, y cuando las capas están separadas eso sale en
   * diagonal. Aquí sólo se parte cada tramo diagonal por la mitad del eje de
   * avance: los carriles que eligió dagre se respetan intactos y lo único que
   * cambia es cómo se llega de uno al siguiente.
   */
  function ortogonal(puntos, horizontal, sesgo = 0.5) {
      const eje = horizontal ? 'x' : 'y';
      const otro = horizontal ? 'y' : 'x';
      const salida = [puntos[0]];

      for (let i = 1; i < puntos.length; i++) {
          const a = salida[salida.length - 1];
          const b = puntos[i];

          if (a[eje] !== b[eje] && a[otro] !== b[otro]) {
              const quiebre = a[eje] + (b[eje] - a[eje]) * sesgo;

              salida.push({ [eje]: quiebre, [otro]: a[otro] });
              salida.push({ [eje]: quiebre, [otro]: b[otro] });
          }

          salida.push(b);
      }

      return salida;
  }

  function register(Alpine) {
    if (Alpine.__zygmaFlow) return;
    Alpine.__zygmaFlow = true;

    Alpine.data('zygmaFlow', ({ nodos, aristas, direccion = 'TB', separacion, ramas = {}, compuertas = [] }) => ({
        colocado: false,
        rama: null,
        /** Lo que la señal ya alcanzó: nodos por id y aristas por índice. */
        encendidos: { nodos: {}, aristas: {} },
        cajas: {},
        rutas: [],
        lienzo: { ancho: 0, alto: 0 },
        vista: { x: 0, y: 0, k: 1 },
        arrastrando: false,
        /** Si alguien movió o acercó la vista: entonces no se reencaja sola. */
        movido: false,
        /** La pista de cómo acercar, mientras la rueda sola pasa de largo. */
        pista: false,

        init() {
            // Las cajas se miden pintadas: el texto decide su tamaño y dagre
            // necesita el tamaño para decidir dónde va cada una. Por eso se
            // pintan primero en el origen, invisibles, y se colocan después.
            this.$nextTick(() => {
                this.colocar();
                // Una segunda pasada tras las fuentes: si el texto se remide
                // con la tipografía cargada, las cajas cambian de alto.
                if (document.fonts?.ready) {
                    document.fonts.ready.then(() => this.colocar());
                }
            });

            // El marco y no la ventana. Un flujo montado oculto —una pestaña,
            // un pliegue— se coloca al primer tamaño no nulo, y uno que cambia
            // de ancho se reencaja si nadie ha movido la vista.
            this._ro = new ResizeObserver(() => {
                if (!this.colocado) this.colocar();
                else if (!this.movido) this.encuadrar();
            });
            this._ro.observe(this.$refs.marco);
        },

        destroy() {
            this._ro?.disconnect();
        },

        colocar() {
            // Oculto, cada caja mide 0 y dagre las encimaría: lo coloca el
            // observador cuando el marco tenga tamaño.
            if (!this.$refs.marco.offsetWidth) return;

            const g = new dagre.graphlib.Graph({ multigraph: true });

            g.setGraph({
                rankdir: direccion,
                nodesep: separacion?.nodos ?? 28,
                ranksep: separacion?.capas ?? 72,
                marginx: 16,
                marginy: 16,
            });
            g.setDefaultEdgeLabel(() => ({}));

            for (const n of nodos) {
                const el = this.$el.querySelector(`[data-nodo="${CSS.escape(n.id)}"]`);
                if (!el) continue;

                g.setNode(n.id, { width: el.offsetWidth, height: el.offsetHeight });
            }

            aristas.forEach((a, i) => {
                // Las etiquetas entran como nodo de arista para que dagre les
                // reserve sitio; si no, «Sí» y «No» se pisan con las cajas.
                g.setEdge(a.desde, a.hasta, a.etiqueta
                    ? { width: 34, height: 18, labelpos: 'c' }
                    : {}, String(i));
            });

            dagre.layout(g);

            const cajas = {};
            for (const id of g.nodes()) {
                const n = g.node(id);
                // Dagre da el centro; el DOM coloca por la esquina. El tamaño
                // se guarda porque las aristas se anclan a los lados.
                cajas[id] = {
                    x: n.x - n.width / 2,
                    y: n.y - n.height / 2,
                    ancho: n.width,
                    alto: n.height,
                };
            }

            this.cajas = cajas;

            // Dónde hacer el codo. Un nodo del que salen varias líneas las
            // abre en abanico nada más salir; uno al que llegan varias las
            // junta justo antes de entrar. En los dos casos el quiebre va en
            // el cuello, que es donde el ojo espera verlo, y las líneas que
            // comparten destino comparten también su último tramo.
            const salidas = {};
            for (const a of aristas) {
                salidas[a.desde] = (salidas[a.desde] ?? 0) + 1;
            }

            const horizontal = direccion === 'LR' || direccion === 'RL';

            /**
             * El punto por el que una línea toca un nodo: el centro del lado
             * de avance, nunca una esquina.
             *
             * Dagre devuelve el corte exacto de la recta con el rectángulo,
             * que en cuanto el nodo destino está desplazado cae en un punto
             * cualquiera del borde y a veces en la esquina. Anclar al centro
             * cuesta cuatro líneas y trae de regalo lo que hace falta: todas
             * las líneas que salen de un nodo salen del mismo punto y se
             * abren en abanico, y todas las que llegan convergen en el suyo.
             */
            const ancla = (id, saliendo) => {
                const c = cajas[id];

                return horizontal
                    ? { x: c.x + (saliendo ? c.ancho : 0), y: c.y + c.alto / 2 }
                    : { x: c.x + c.ancho / 2, y: c.y + (saliendo ? c.alto : 0) };
            };

            this.rutas = aristas.map((a, i) => {
                const e = g.edge(a.desde, a.hasta, String(i));
                const sesgo = salidas[a.desde] > 1 ? 0.3 : 0.75;

                // Los quiebres de en medio son de dagre —son los que esquivan
                // cajas cuando la arista salta capas— y sólo se le cambian
                // los dos extremos.
                const puntos = [
                    ancla(a.desde, true),
                    ...e.points.slice(1, -1),
                    ancla(a.hasta, false),
                ];

                return {
                    d: ruta(ortogonal(puntos, horizontal, sesgo)),
                    etiqueta: a.etiqueta ?? null,
                    x: e.x ?? null,
                    y: e.y ?? null,
                };
            });

            const { width, height } = g.graph();
            this.lienzo = { ancho: width, alto: height };
            this.colocado = true;

            if (!this.movido) this.encuadrar();
        },

        /**
         * Encaja el flujo en el marco, con un suelo de legibilidad.
         *
         * Por debajo del 55% los rótulos de las cajas no se leen, y un diagrama
         * que cabe entero pero no se puede leer no sirve para documentar nada.
         * A partir de ahí se deja a tamaño legible anclado al principio, que es
         * por donde se empieza a leer, y lo demás se alcanza arrastrando.
         */
        encuadrar() {
            if (!this.colocado) return;

            const marco = this.$refs.marco.getBoundingClientRect();
            const cabe = Math.min(
                1,
                (marco.width - 32) / this.lienzo.ancho,
                (marco.height - 32) / this.lienzo.alto,
            );
            const k = Math.max(0.55, cabe);
            const sobra = (largo, disponible) => Math.max(16, (disponible - largo * k) / 2);

            this.movido = false;
            this.vista = {
                k,
                x: sobra(this.lienzo.ancho, marco.width),
                y: sobra(this.lienzo.alto, marco.height),
            };
        },

        // ── Pan y zoom ────────────────────────────────────────────────────
        empezar(e) {
            // Un control dentro del lienzo —el botón de una rama, el de una
            // compuerta— no arrastra. Con el puntero capturado, Chrome manda
            // el `pointerup` y el `click` al lienzo y el botón nunca se
            // entera: los botones no respondían al ratón. Lo vigila la prueba
            // e2e del sandbox (`tests/e2e/flujo.spec.js`).
            if (e.target.closest('button, a, input, select, textarea')) return;

            this.arrastrando = true;
            this.$refs.marco.setPointerCapture(e.pointerId);
            this._desde = { x: e.clientX - this.vista.x, y: e.clientY - this.vista.y };
        },

        mover(e) {
            if (!this.arrastrando) return;
            this.movido = true;
            this.vista = { ...this.vista, x: e.clientX - this._desde.x, y: e.clientY - this._desde.y };
        },

        soltar(e) {
            this.arrastrando = false;
            this.$refs.marco.releasePointerCapture?.(e.pointerId);
        },

        /**
         * Rueda: acerca hacia el puntero, no hacia el centro. Solo con Ctrl o
         * ⌘ (DUI-74): sin modificador la rueda es de la página, que tiene que
         * seguir bajando aunque el puntero pase por el diagrama, y sale la
         * pista de cómo acercar. El pellizco del trackpad llega con Ctrl.
         */
        rueda(e) {
            if (!e.ctrlKey && !e.metaKey) {
                this.pista = true;
                clearTimeout(this._pista);
                this._pista = setTimeout(() => (this.pista = false), 1500);
                return;
            }

            e.preventDefault();

            const marco = this.$refs.marco.getBoundingClientRect();
            const px = e.clientX - marco.left;
            const py = e.clientY - marco.top;
            const k = Math.min(2.5, Math.max(0.25, this.vista.k * (e.deltaY < 0 ? 1.12 : 1 / 1.12)));
            const razon = k / this.vista.k;

            this.movido = true;
            this.vista = {
                k,
                x: px - (px - this.vista.x) * razon,
                y: py - (py - this.vista.y) * razon,
            };
        },

        acercar(factor) {
            const marco = this.$refs.marco.getBoundingClientRect();
            const k = Math.min(2.5, Math.max(0.25, this.vista.k * factor));
            const razon = k / this.vista.k;
            const px = marco.width / 2;
            const py = marco.height / 2;

            this.movido = true;
            this.vista = {
                k,
                x: px - (px - this.vista.x) * razon,
                y: py - (py - this.vista.y) * razon,
            };
        },

        /**
         * Elegir la rama que se sigue. Volver a pulsar la misma la suelta:
         * un flujo sin elegir es un estado válido —es el proceso entero— y
         * si no, la única forma de salir sería recargar.
         */
        elegir(clave) {
            this.rama = this.rama === clave ? null : clave;
        },

        // ── La compuerta ──────────────────────────────────────────────────
        /**
         * Aprobar un nodo deja pasar la señal: entra por las aristas que le
         * llegan, atraviesa el nodo y sigue aguas abajo hasta el final. Otra
         * compuerta cerrada la detiene, que es lo que hace una compuerta.
         *
         * Se acumula sobre lo ya encendido y no se apaga: una aprobación no
         * se deshace desde aquí. Quien monte el flujo recibe el evento y
         * decide si la persiste.
         */
        aprobar(id) {
            // Desde el botón, `this.$el` es el botón: el nodo se busca en el marco.
            const caja = [...this.$refs.marco.querySelectorAll('[data-nodo]')].find((el) => el.dataset.nodo === id);
            const teniaFoco = caja?.contains(document.activeElement);
            const nodos = { ...this.encendidos.nodos, [id]: true };
            const encendidas = { ...this.encendidos.aristas };

            aristas.forEach((a, i) => { if (a.hasta === id) encendidas[i] = true; });

            const cola = [id];
            while (cola.length) {
                const actual = cola.shift();
                aristas.forEach((a, i) => {
                    if (a.desde !== actual || encendidas[i]) return;
                    encendidas[i] = true;
                    if (nodos[a.hasta] || compuertas.includes(a.hasta)) return;
                    nodos[a.hasta] = true;
                    cola.push(a.hasta);
                });
            }

            this.encendidos = { nodos, aristas: encendidas };
            // El botón se esconde y el foco pasa a la insignia que lo
            // sustituye, para que no caiga en `body`. `x-show` la enseña en un
            // requestAnimationFrame; el nuestro va detrás, que se atienden en
            // orden.
            if (teniaFoco) this.$nextTick(() => requestAnimationFrame(() => caja.querySelector('[data-aprobado]')?.focus()));
            this.$dispatch('zygma-flow-accion', { nodo: id });
        },

        encendido(id) {
            return !! this.encendidos.nodos[id];
        },

        encendida(i) {
            return !! this.encendidos.aristas[i];
        },

        /** El tronco está en todos los caminos; una rama, sólo en el suyo. */
        enCamino(rama) {
            return ! rama || rama === this.rama;
        },

        /** El color de la rama elegida, que el CSS reparte desde la raíz. */
        get estiloRama() {
            return this.rama ? `--zygma-rama: var(--ui-${ramas[this.rama]})` : '';
        },

        get porcentaje() {
            return Math.round(this.vista.k * 100);
        },
    }));
  }

  // Alpine puede estar ya arrancado (wire:navigate) o arrancar después.
  if (window.Alpine) register(window.Alpine);
  else document.addEventListener("alpine:init", () => register(window.Alpine));
})();
