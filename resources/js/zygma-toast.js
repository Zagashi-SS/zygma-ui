/*
 * El motor de <x-zygma-toast>: una pila de avisos que confirman sin
 * interrumpir.
 *
 * El componente va una vez en el layout y escucha `zygma-toast` en la
 * ventana, así que da igual quién lo lance: Livewire con el trait `Toasts`
 * o Alpine con `$dispatch('zygma-toast', {...})`. El evento trae `type`
 * —success, error, warning o info—, `title`, `description` y `timeout`, en
 * milisegundos; sin `timeout` dura lo que su tono.
 *
 * Cada aviso deja un recibo en los recientes. Los abre <x-zygma-toast-trigger>,
 * en la barra de la aplicación, con el evento `zygma-toast-recientes`; lee
 * cuántos hay y si están abiertos en `$store.zygmaToast`.
 *
 * Va inline en el componente con `@assets`, autocontenido, como el del select.
 */
(function () {
  // Lo que dura cada tono a la vista, en milisegundos: un error se lee más
  // despacio que un éxito.
  const POR_TONO = { success: 4000, info: 5000, warning: 7000, error: 10000 };

  // Lo que tarda la animación de salida: el motor espera eso antes de
  // retirar la tarjeta. Con movimiento reducido es un fundido de 100 ms.
  const quieto = matchMedia("(prefers-reduced-motion: reduce)");
  const salida = () => (quieto.matches ? 100 : 220);

  // Los recientes: hasta cien recibos por pestaña, en sessionStorage, que
  // sobrevive a recargar y a `wire:navigate` y se va al cerrar la pestaña.
  // Llevan montos y nombres: localStorage los dejaría en el equipo.
  const RECIENTES = 100;

  function register(Alpine) {
    if (Alpine.__zygmaToast) return;
    Alpine.__zygmaToast = true;

    // Lo que lee el disparador, que vive fuera del componente. Lo escribe
    // solo el motor.
    Alpine.store("zygmaToast", { cuenta: 0, abierta: false });

    Alpine.data("zygmaToast", () => {
      // Los relojes van fuera del estado: son identificadores de
      // `setTimeout`, no algo que la vista pinte.
      const relojes = new Map();

      return {
        toasts: [],
        serie: 0,
        cfg: { flash: [], close: "", owner: "", remove: "", now: "" },
        expandida: false,
        motivos: { puntero: false, foco: false, toque: false },
        tactil: false,
        recientes: [],
        abierta: false,
        ahora: 0,
        // A quien devolverle el foco al cerrar la lista: el disparador.
        origenRecientes: null,

        init() {
          // La configuración viaja en un `<script>` hijo y no en el `x-data`:
          // lo que dejó `flash()` cambia de una petición a otra.
          this.cfg = JSON.parse(
            this.$root.querySelector(":scope > script[data-zygma-cfg]")
              .textContent,
          );
          this.recientes = this.leerRecientes();

          const estado = Alpine.store("zygmaToast");
          estado.cuenta = this.recientes.length;
          estado.abierta = false;
          this.$watch("recientes", (lista) => (estado.cuenta = lista.length));
          this.$watch("abierta", (si) => (estado.abierta = si));

          this.alCambiarDePestana = () => {
            this.toasts.forEach((t) =>
              document.hidden
                ? this.pausar(t, "oculta")
                : this.reanudar(t, "oculta"),
            );
          };
          document.addEventListener(
            "visibilitychange",
            this.alCambiarDePestana,
          );

          // Lo que `flash()` dejó en la sesión llega con la página y se pinta
          // al arrancar. Con `wire:navigate` la página nueva trae su propio
          // componente con su propio flash: los toasts vivos de la anterior se
          // van con ella.
          this.$nextTick(() => this.cfg.flash.forEach((d) => this.recibir(d)));
        },

        destroy() {
          document.removeEventListener(
            "visibilitychange",
            this.alCambiarDePestana,
          );
          relojes.forEach((reloj) => clearTimeout(reloj.id));
        },

        // ── Llegar ────────────────────────────────────────────────────────

        // Livewire manda los datos por nombre y llegan como objeto; mandados
        // por posición llegarían en un arreglo.
        recibir(detalle) {
          const d = Array.isArray(detalle) ? detalle[0] : detalle;
          if (!d || !d.title) return;

          const t = {
            id: ++this.serie,
            tone: ["success", "error", "warning", "info"].includes(d.type)
              ? d.type
              : "info",
            title: String(d.title),
            description: d.description ? String(d.description) : "",
            alto: 0,
            saliendo: false,
            puestoFinal: 0,
            dura: Number(d.timeout) > 0 ? Number(d.timeout) : 0,
            resta: 0,
            corre: false,
            pausas: { pila: this.expandida, oculta: document.hidden },
            // A quien devolverle el foco: quien lo tenía al llegar el toast,
            // que suele ser el botón que lo lanzó.
            origen: document.activeElement,
          };
          t.dura ||= POR_TONO[t.tone];
          t.resta = t.dura;

          this.anunciar(t);
          this.apuntar(t);
          this.toasts.unshift(t);
          this.arrancar(this.toasts[0]);
          this.$nextTick(() => this.medir());
        },

        // ── El reloj ──────────────────────────────────────────────────────

        // Corre mientras nada lo detenga: la pila desplegada o la pestaña
        // oculta. La hoja lee `corre` y `dura` para el filo y el nivel del
        // azulejo, así que los tres cuentan lo mismo.
        arrancar(t) {
          if (t.saliendo || t.corre || Object.values(t.pausas).some(Boolean)) {
            return;
          }

          t.corre = true;
          relojes.set(t.id, {
            desde: performance.now(),
            id: setTimeout(() => this.cerrar(t.id), t.resta),
          });
        },

        detener(t) {
          const reloj = relojes.get(t.id);
          if (!reloj) return;

          clearTimeout(reloj.id);
          relojes.delete(t.id);
          t.resta = Math.max(0, t.resta - (performance.now() - reloj.desde));
          t.corre = false;
        },

        pausar(t, razon) {
          t.pausas[razon] = true;
          this.detener(t);
        },

        reanudar(t, razon) {
          t.pausas[razon] = false;
          this.arrancar(t);
        },

        // ── Irse ──────────────────────────────────────────────────────────

        // `aMano` es la × o Escape: solo entonces se mueve el foco. Al cerrar
        // el que lo tiene, pasa al siguiente toast o vuelve a quien lo lanzó.
        cerrar(id, aMano = false) {
          const t = this.toasts.find((otro) => otro.id === id);
          if (!t || t.saliendo) return;

          const conFoco =
            aMano && this.elemento(id)?.contains(document.activeElement);

          this.detener(t);
          t.puestoFinal = this.puesto(t);
          t.saliendo = true;

          // El foco se mueve ya, no al retirar la tarjeta: mientras sale, su ×
          // sigue en la página y el foco se quedaría en algo que va a
          // desaparecer.
          if (conFoco) {
            const siguiente = this.vivos()[0];
            const destino = siguiente
              ? this.elemento(siguiente.id)?.querySelector(
                  "[data-zygma-toast-cerrar]",
                )
              : t.origen?.isConnected
                ? t.origen
                : null;

            destino?.focus();
          }

          setTimeout(() => {
            this.toasts = this.toasts.filter((otro) => otro.id !== id);

            if (!this.toasts.length) {
              this.motivos = { puntero: false, foco: false, toque: false };
              this.expandida = false;
            }

            this.$nextTick(() => this.medir());
          }, salida());
        },

        // Escape cierra el toast que tiene el foco, no el más nuevo: una tecla
        // global le quitaría el Escape a los diálogos y a los menús.
        escapar(evento) {
          if (evento.target.closest("[data-zygma-toast-recientes]")) {
            evento.stopPropagation();
            this.cerrarRecientes(true);

            return;
          }

          const tarjeta = evento.target.closest("[data-zygma-toast]");
          if (!tarjeta) return;

          evento.stopPropagation();
          this.cerrar(Number(tarjeta.dataset.zygmaToast), true);
        },

        cerrarTodos() {
          const origen = this.vivos().at(-1)?.origen;

          this.vivos().forEach((t) => this.cerrar(t.id));
          if (origen?.isConnected) origen.focus();
        },

        // ── La pila ───────────────────────────────────────────────────────

        vivos() {
          return this.toasts.filter((t) => !t.saliendo);
        },

        puesto(t) {
          return t.saliendo
            ? t.puestoFinal
            : this.vivos().findIndex((otro) => otro.id === t.id);
        },

        elemento(id) {
          return this.$root.querySelector(`[data-zygma-toast="${id}"]`);
        },

        // El alto de cada tarjeta es el de su contenido: el motor lo fija a
        // mano porque las de atrás toman el de la del frente.
        medir() {
          this.toasts.forEach((t) => {
            const cuerpo = this.elemento(t.id)?.querySelector(
              ".zygma-toast-cuerpo",
            );
            if (cuerpo) t.alto = cuerpo.offsetHeight;
          });
        },

        // La pila se despliega mientras quede un motivo: el puntero encima, el
        // foco dentro o un toque.
        pila(razon, si) {
          this.motivos[razon] = si;

          const abierta =
            Object.values(this.motivos).some(Boolean) &&
            this.vivos().length > 0;
          if (abierta === this.expandida) return;

          // Desplegada, nadie cuenta: se está leyendo.
          this.expandida = abierta;
          this.toasts.forEach((t) =>
            abierta ? this.pausar(t, "pila") : this.reanudar(t, "pila"),
          );
        },

        // En una pantalla táctil el puntero «sale» al levantar el dedo: ahí
        // se despliega al tocar y se pliega al tocar fuera.
        tocar(evento) {
          if (this.tactil && !evento.target.closest("button")) {
            this.pila("toque", !this.motivos.toque);
          }
        },

        // Dónde va cada capa. Plegada, tres como máximo: la del frente y dos
        // que asoman 8 y 16 px, encogidas un 5 % cada una. La que se va pasa
        // por delante, para que su salida se vea.
        capa(t) {
          const i = this.puesto(t);
          const zIndex = t.saliendo ? 40 : 30 - i;

          if (this.expandida) {
            const y = this.vivos()
              .slice(0, i)
              .reduce((suma, otro) => suma + otro.alto + 10, 0);

            return {
              transform: `translateY(${y}px)`,
              zIndex,
              opacity: null,
              "--zygma-toast-puesto": i,
            };
          }

          const n = Math.min(i, 2);

          return {
            transform: `translateY(${n * 8}px) scale(${1 - n * 0.05})`,
            zIndex,
            opacity: i > 2 ? 0 : null,
            "--zygma-toast-puesto": i,
          };
        },

        altoTarjeta(t) {
          if (!t.alto) return null;

          const frente = this.vivos()[0]?.alto || t.alto;

          return (
            (this.expandida || this.puesto(t) === 0 ? t.alto : frente) + "px"
          );
        },

        altoPila() {
          const vivos = this.vivos();
          if (!vivos.length) return 0;
          if (!this.expandida) {
            return vivos[0].alto + Math.min(vivos.length - 1, 2) * 8;
          }

          return (
            vivos.reduce((suma, t) => suma + t.alto + 10, 0) +
            (vivos.length > 1 ? 28 : -10)
          );
        },

        // ── Los recientes ─────────────────────────────────────────────────

        clave() {
          return `zygma-toast-recientes:${this.cfg.owner}`;
        },

        // Al leer la suya borra las de otros: los recibos llevan nombres y no
        // se quedan en la pestaña cuando entra otro usuario o, si el layout de
        // invitado monta el toast, al salir.
        leerRecientes() {
          try {
            for (let i = sessionStorage.length - 1; i >= 0; i--) {
              const otra = sessionStorage.key(i);
              if (otra.startsWith("zygma-toast-recientes:") && otra !== this.clave()) {
                sessionStorage.removeItem(otra);
              }
            }

            const lista = JSON.parse(sessionStorage.getItem(this.clave()));

            return Array.isArray(lista) ? lista : [];
          } catch {
            return [];
          }
        },

        guardarRecientes() {
          try {
            sessionStorage.setItem(this.clave(), JSON.stringify(this.recientes));
          } catch {}
        },

        // La lista y la pila van en el mismo sitio: el aviso nuevo la cierra.
        apuntar(t) {
          this.recientes = [
            {
              id: `${Date.now()}-${t.id}`,
              tone: t.tone,
              title: t.title,
              description: t.description,
              at: Date.now(),
            },
            ...this.recientes,
          ].slice(0, RECIENTES);
          this.guardarRecientes();
          this.abierta = false;
        },

        // Al quitar uno, el foco pasa antes a la × del siguiente, o a la del
        // anterior, o a la del panel: después, la del que se va seguiría en
        // la página y el foco caería con ella.
        quitar(id) {
          const equis = this.$root.querySelectorAll("[data-zygma-toast-quitar]");
          const i = this.recientes.findIndex((r) => r.id === id);

          (equis[i + 1] ?? equis[i - 1] ?? this.cierreDeRecientes())?.focus();
          this.recientes = this.recientes.filter((r) => r.id !== id);
          this.guardarRecientes();
        },

        vaciar() {
          this.recientes = [];
          this.guardarRecientes();
          this.$nextTick(() => this.cierreDeRecientes()?.focus());
        },

        // El disparador abre y cierra. Al abrir se cierra la pila: la lista
        // va en su sitio.
        alternarRecientes(evento) {
          if (this.abierta) {
            this.cerrarRecientes();

            return;
          }

          this.origenRecientes = evento.target;
          this.vivos().forEach((t) => this.cerrar(t.id));
          this.abrirRecientes();
        },

        abrirRecientes() {
          this.ahora = Date.now();
          this.abierta = true;
          this.$nextTick(() => this.cierreDeRecientes()?.focus());
        },

        // `devolver` es la × o Escape: el foco vuelve al disparador. Con un
        // clic fuera se queda donde cayó.
        cerrarRecientes(devolver = false) {
          if (!this.abierta) return;

          this.abierta = false;
          if (devolver && this.origenRecientes?.isConnected) {
            this.origenRecientes.focus();
          }
        },

        cierreDeRecientes() {
          return this.$root.querySelector("[data-zygma-toast-recientes-cerrar]");
        },

        // «ahora», «hace 5 min», «hace 2 h», en el idioma de la página. La
        // hora se toma al abrir la lista: abierta, no corre.
        hace(at) {
          const min = Math.floor((this.ahora - at) / 60000);
          if (min < 1) return this.cfg.now;

          const formato = new Intl.RelativeTimeFormat(
            document.documentElement.lang || undefined,
            { style: "short" },
          );

          return min < 60
            ? formato.format(-min, "minute")
            : formato.format(-Math.floor(min / 60), "hour");
        },

        // ── El lector de pantalla ─────────────────────────────────────────

        // Se anuncia el texto, nunca el nombre de los botones: como `status`,
        // y el error como `alert`, que interrumpe. Va con `ariaNotify()` y,
        // donde no lo hay, en una región viva que ya estaba en la página.
        anunciar(t) {
          const urgente = t.tone === "error";
          const texto = [t.title, t.description]
            .filter(Boolean)
            .join(". ")
            .replaceAll("..", ".");

          if ("ariaNotify" in Element.prototype) {
            this.$root.ariaNotify(texto, {
              priority: urgente ? "high" : "normal",
            });

            return;
          }

          const voz = this.$refs[urgente ? "alert" : "status"];
          voz.textContent = "";
          setTimeout(() => {
            voz.textContent = texto;
          }, 50);
        },
      };
    });
  }

  if (window.Alpine) register(window.Alpine);
  else document.addEventListener("alpine:init", () => register(window.Alpine));
})();
