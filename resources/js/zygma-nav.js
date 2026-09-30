/*
 * El cerebro de <x-zygma-nav>: una barra de navegación horizontal con paneles.
 *
 * Dos movimientos, y el orden en que ocurren es lo que hace que se vea caro:
 *
 *   1. El panel entrante llega por el lado del que sale.
 *   2. La caja cambia de tamaño con transición, en vez de dar un salto.
 *
 * El disparador señalado se marca con un fondo tintado, no con una píldora que
 * se desliza: es lo que hace laravel.com y es la mitad de código —se va la
 * medición de cajas y la compensación del primer reflow— para un efecto que a
 * ese tamaño casi nadie distingue.
 *
 * Va inline en el componente con `@once`, autocontenido: cada aplicación que
 * instale el paquete lo tiene sin tocar su Vite.
 */
(function () {
  function register(Alpine) {
    if (Alpine.__zygmaNav) return;
    Alpine.__zygmaNav = true;

    Alpine.data("zygmaNav", ({ abrirTras = 120, cerrarTras = 220 } = {}) => ({
      /** El id del ítem abierto, o null. */
      abierto: null,
      /** Índice del abierto en el orden de la barra, para saber por dónde entra. */
      indiceAbierto: -1,
      /** -1 el panel entra por la izquierda, 1 por la derecha. */
      sentido: 1,

      caja: { ancho: 0, alto: 0 },
      /** Mientras es falso, la caja salta en vez de transicionar: no hay desde. */
      cajaMedida: false,

      temporizador: null,

      // ── Registro ──────────────────────────────────────────────────────────
      // El disparador y su panel viven en slots distintos —la barra y la
      // caja—, así que se apuntan por separado y se encuentran por el `id`.
      //
      // El orden del array lo fija el disparador, que es quien manda: es el
      // orden visual de la barra, y de ahí sale por qué lado entra un panel.
      items: [],

      buscar(id) {
        let item = this.items.find((i) => i.id === id);

        if (!item) {
          item = { id, disparador: null, panel: null };
          this.items.push(item);
        }

        return item;
      },

      registrarDisparador(id, el) {
        this.buscar(id).disparador = el;
      },

      registrarPanel(id, el) {
        this.buscar(id).panel = el;
      },

      indiceDe(id) {
        return this.items.findIndex((i) => i.id === id);
      },

      // ── Los paneles ───────────────────────────────────────────────────────
      /**
       * Mide el panel destino y lleva la caja a ese tamaño.
       *
       * Se puede medir aunque esté oculto porque los paneles están absolutos:
       * no ocupan sitio, así que leer su `offsetWidth` no mueve nada de lo que
       * ya está pintado.
       */
      medirCaja(panel) {
        if (!panel) return;
        this.caja = { ancho: panel.offsetWidth, alto: panel.offsetHeight };
      },

      abrir(id) {
        clearTimeout(this.temporizador);

        const indice = this.indiceDe(id);
        const item = this.items[indice];
        if (!item || !item.panel) return;

        // El sentido sale de la posición relativa, no del tiempo: ir de la
        // primera a la tercera entra por la derecha, y al revés por la
        // izquierda. Con la barra cerrada no hay «desde», así que no hay
        // deslizamiento lateral y solo queda el fundido.
        this.sentido = this.indiceAbierto === -1 || indice > this.indiceAbierto ? 1 : -1;

        this.medirCaja(item.panel);
        this.abierto = id;
        this.indiceAbierto = indice;

        // La primera apertura no transiciona el tamaño: no hay medida previa
        // de la que salir y se vería crecer desde cero.
        if (!this.cajaMedida) {
          this.$nextTick(() => (this.cajaMedida = true));
        }
      },

      cerrar() {
        this.abierto = null;
        this.indiceAbierto = -1;
        this.cajaMedida = false;
      },

      // ── Puntero ───────────────────────────────────────────────────────────
      // Abrir con retardo evita que barrer la barra de un lado a otro dispare
      // cuatro paneles. Cerrar con más retardo da margen para bajar en
      // diagonal del disparador al panel sin perderlo por el camino.
      entrar(id) {
        clearTimeout(this.temporizador);

        if (this.abierto) {
          this.abrir(id);
          return;
        }

        this.temporizador = setTimeout(() => this.abrir(id), abrirTras);
      },

      salir() {
        clearTimeout(this.temporizador);
        this.temporizador = setTimeout(() => this.cerrar(), cerrarTras);
      },

      sostener() {
        clearTimeout(this.temporizador);
      },

      // ── Teclado ───────────────────────────────────────────────────────────
      /** Las flechas recorren la barra; Enter y Espacio abren; Escape cierra. */
      mover(delta) {
        const actual = this.items.findIndex((i) => i.disparador === document.activeElement);
        if (actual === -1) return;

        const siguiente = (actual + delta + this.items.length) % this.items.length;
        this.items[siguiente].disparador.focus();
      },

      alternar(id) {
        this.abierto === id ? this.cerrar() : this.abrir(id);
      },
    }));
  }

  // Alpine puede estar ya arrancado (wire:navigate) o arrancar después.
  if (window.Alpine) register(window.Alpine);
  else document.addEventListener("alpine:init", () => register(window.Alpine));
})();
