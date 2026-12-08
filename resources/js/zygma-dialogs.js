/*
 * El motor de <x-zygma-dialogs>: un diálogo que pide una respuesta antes de
 * seguir.
 *
 * El componente va una vez en el layout y escucha `zygma-dialog` en la
 * ventana. Lo lanza Livewire con el trait `Dialogs`, y el evento trae `type`
 * —success, error, info, warning o question—, `title`, `description`, los
 * botones `confirm` y `cancel`, `hooks`, `persistent` y `reference`, el
 * componente al que se le llaman los métodos.
 *
 * Es un `<dialog>` nativo abierto con `showModal()`: el navegador pone el
 * telón, deja inerte lo de atrás, lo sube sobre cualquier modal y devuelve
 * el foco al cerrar. El motor solo decide qué pasa con cada respuesta.
 */
(function () {
  function register(Alpine) {
    if (Alpine.__zygmaDialogs) return;
    Alpine.__zygmaDialogs = true;

    Alpine.data("zygmaDialogs", () => ({
      d: null,
      cfg: { flash: null, ok: "", confirm: "", cancel: "", close: "" },
      // Si el puntero bajó en el telón. Un clic que empieza en la caja y se
      // suelta en el telón, como al seleccionar texto, no lo descarta.
      enTelon: false,

      init() {
        // La configuración viaja en un `<script>` hijo y no en el `x-data`:
        // lo que dejó `flash()` cambia de una petición a otra.
        this.cfg = JSON.parse(
          this.$root.querySelector(":scope > script[data-zygma-cfg]")
            .textContent,
        );

        if (this.cfg.flash) this.$nextTick(() => this.abrir(this.cfg.flash));
      },

      // Livewire manda los datos por nombre y llegan como objeto; mandados
      // por posición llegarían en un arreglo. Uno nuevo reemplaza al que
      // esté abierto, como en TallStackUI.
      abrir(detalle) {
        this.d = Array.isArray(detalle) ? detalle[0] : detalle;

        this.$nextTick(() => {
          if (!this.$root.open) this.$root.showModal();
          this.foco().focus();
        });
      },

      // Enter pulsa el botón que tiene el foco. En `error` y `warning` el de
      // aceptar es el rojo, así que el foco va a cancelar y Enter no ejecuta
      // lo que no se deshace. Sin cancelar, a la equis si aceptar llama algo.
      // En los demás tonos, a aceptar, como el Enter de TallStackUI.
      foco() {
        if (!this.peligro()) return this.$refs.confirmar;
        if (this.d.cancel) return this.$refs.cancelar;

        return this.d.confirm?.method
          ? this.$refs.cerrar
          : this.$refs.confirmar;
      },

      // ── Las cuatro salidas ──────────────────────────────────────────────

      aceptar() {
        const d = this.cerrar("accepted");
        if (!d) return;

        d.confirm?.method
          ? this.llamar(d, d.confirm.method, d.confirm.params)
          : this.llamar(d, d.hooks?.ok?.method, d.hooks?.ok?.params);
      },

      rechazar() {
        const d = this.cerrar("rejected");
        if (d?.cancel?.method) this.llamar(d, d.cancel.method, d.cancel.params);
      },

      // La equis: cierra aunque sea persistente, porque es un botón.
      cerrarConLaEquis() {
        const d = this.cerrar(null);
        if (d) this.llamar(d, d.hooks?.close?.method, d.hooks?.close?.params);
      },

      // Escape y el clic en el telón, que `persistent()` apaga.
      descartar() {
        if (!this.d || this.d.persistent) return;

        const d = this.cerrar("dismissed");
        this.llamar(d, d.hooks?.dismiss?.method, d.hooks?.dismiss?.params);
      },

      // Chrome cierra el diálogo por su cuenta si Escape llega dos veces sin
      // que la persona toque nada, aunque `cancel` se prevenga: así nadie
      // queda atrapado. Si se cerró así, cuenta como descartado.
      alCerrar() {
        if (!this.d) return;

        const d = this.d;
        this.d = null;
        this.avisar("dismissed", d);
        this.llamar(d, d.hooks?.dismiss?.method, d.hooks?.dismiss?.params);
      },

      // ── Piezas ──────────────────────────────────────────────────────────

      cerrar(motivo) {
        const d = this.d;
        if (!d) return null;

        this.d = null;
        this.$root.close();
        if (motivo) this.avisar(motivo, d);

        return d;
      },

      avisar(motivo, d) {
        window.dispatchEvent(
          new CustomEvent(`zygma-dialog:${motivo}`, { detail: d }),
        );
      },

      // Solo al componente que lo lanzó: con `flash()` ese componente ya no
      // existe en la página nueva, y entonces no se llama nada.
      llamar(d, metodo, params) {
        const componente =
          metodo && d.reference ? window.Livewire?.find(d.reference) : null;
        if (!componente) return;

        params === null || params === undefined
          ? componente.call(metodo)
          : componente.call(metodo, params);
      },

      peligro() {
        return this.d?.type === "error" || this.d?.type === "warning";
      },

      textoConfirmar() {
        if (!this.d?.confirm) return this.cfg.ok;

        return this.d.confirm.text ?? this.cfg.confirm;
      },
    }));
  }

  if (window.Alpine) register(window.Alpine);
  else document.addEventListener("alpine:init", () => register(window.Alpine));
})();
