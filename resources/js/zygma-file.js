/*
 * Lo propio de <x-zygma-file>: la caja donde se suelta el documento, lo que
 * se revisa antes de mandarlo, verlo y la confirmación de quitarlo.
 *
 * Subir, saber qué archivo tiene el campo y quitarlo es de `zygma-upload.js`,
 * que comparte con <x-zygma-photo>.
 */
(function () {
  /**
   * ¿Entra en `accept`? Lee la lista como el atributo nativo: tipos MIME,
   * comodines (`image/*`) y extensiones (`.pdf`). El selector del sistema ya
   * filtra, pero lo que se suelta en la caja no pasa por él.
   */
  const admite = (file, accept) => {
    const reglas = String(accept ?? "")
      .split(",")
      .map((regla) => regla.trim().toLowerCase())
      .filter(Boolean);
    if (!reglas.length) return true;

    const tipo = file.type.toLowerCase();
    const nombre = file.name.toLowerCase();

    return reglas.some((regla) => {
      if (regla.startsWith(".")) return nombre.endsWith(regla);
      if (regla.endsWith("*")) return tipo.startsWith(regla.slice(0, -1));
      return tipo === regla;
    });
  };

  function register(Alpine) {
    if (Alpine.__zygmaFile) return;
    Alpine.__zygmaFile = true;

    Alpine.data("zygmaFile", () =>
      window.zygmaUpload.con({
        // Hay un archivo sobre la caja, a punto de soltarse.
        sobre: false,
        // El visor está abierto: el PDF solo se carga mientras se mira.
        viendo: false,
        // La caja ya se vio. El visor de PDF del navegador toma el ancho que
        // tiene al cargar: montado dentro de algo oculto se queda en cero y no
        // se reajusta. La miniatura espera a que la caja aparezca.
        visible: false,

        init() {
          this.iniciarCampo();

          const vigia = new IntersectionObserver(([entrada]) => {
            if (!entrada.isIntersecting) return;
            this.visible = true;
            vigia.disconnect();
          });
          vigia.observe(this.$refs.caja);
        },

        get vacio() {
          return this.estado === "reposo" && !this.archivo;
        },

        /** Si lo que hay se puede pintar: una imagen con dirección. */
        get conMiniatura() {
          return this.archivo?.clase === "imagen" && !!this.archivo.url;
        },

        /**
         * Un PDF con dirección se pinta con el visor del propio navegador,
         * sin librería. Donde no lo hay —Chrome en Android— queda el icono.
         */
        get conPdf() {
          return this.archivo?.clase === "pdf" && !!this.archivo.url && navigator.pdfViewerEnabled !== false;
        },

        /** La primera página a todo lo ancho, sin barra ni panel lateral. */
        get pdfUrl() {
          return this.conPdf ? this.archivo.url + "#toolbar=0&navpanes=0&view=FitH" : null;
        },

        /** «PDF», «DOCX»: lo que dice el icono de lo que no se puede pintar. */
        get extension() {
          const partes = (this.archivo?.nombre ?? "").split(".");
          return partes.length > 1 ? partes.pop().toUpperCase() : "";
        },

        // ── Soltar ────────────────────────────────────────────────────────

        arrastrar(e) {
          if (this.cfg.apagado || !e.dataTransfer?.types?.includes("Files")) return;
          e.preventDefault();
          this.sobre = true;
        },

        // `dragleave` salta también al pasar de la caja a uno de sus hijos:
        // solo cuenta cuando el puntero sale de ella.
        salir(e) {
          if (!this.$refs.caja.contains(e.relatedTarget)) this.sobre = false;
        },

        soltarEnCaja(e) {
          if (!this.sobre) return;
          e.preventDefault();
          this.sobre = false;
          const file = e.dataTransfer.files[0];
          if (file) this.elegir(file);
        },

        // ── Elegir ────────────────────────────────────────────────────────

        elegir(file) {
          if (!file || this.estado === "subiendo") return;

          this.tomar(file);

          // Lo que el servidor va a rechazar se dice antes de mandarlo: subir
          // 40 MB para enterarse de que el tope eran 10 es hacer esperar a
          // alguien para nada. El servidor valida igual.
          if (!admite(file, this.cfg.accept)) return this.fallar(this.cfg.textos.tipo, false);
          if (this.cfg.max && file.size > this.cfg.max * 1024) {
            return this.fallar(
              this.cfg.textos.pesado
                .replace(":size", this.peso(file.size))
                .replace(":max", this.peso(this.cfg.max * 1024)),
              false,
            );
          }

          this.subir();
        },

        // ── Ver, quitar ───────────────────────────────────────────────────

        /**
         * Una imagen o un PDF se ven aquí mismo, en el visor; lo demás —o un
         * PDF donde el navegador no tiene visor—, en una pestaña nueva.
         */
        ver() {
          const archivo = this.archivo;
          if (!archivo?.url) return;

          if (this.conMiniatura || this.conPdf) {
            this.viendo = true;
            this.$refs.visor.showModal();
          } else window.open(archivo.url, "_blank", "noopener");
        },

        pedirQuitar() {
          if (this.archivo) this.$refs.confirmacion.showModal();
        },

        confirmarQuitar() {
          this.$refs.confirmacion.close();
          this.quitar();
        },
      }),
    );
  }

  if (window.Alpine) register(window.Alpine);
  else document.addEventListener("alpine:init", () => register(window.Alpine));
})();
