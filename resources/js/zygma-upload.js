/*
 * Lo que comparten <x-zygma-file> y <x-zygma-photo>: subir un archivo a una
 * propiedad de Livewire, saber qué archivo tiene el campo y quitarlo.
 *
 * Va aparte, en su parcial, para que las dos piezas suban igual: la misma
 * lógica escrita en cada una se separa a la primera vez que se arregle algo
 * en una sola. Cada pieza pone encima lo suyo —la caja donde se suelta, el
 * editor del recorte— con `zygmaUpload.con(...)`.
 */
(function () {
  if (window.zygmaUpload) return;

  /** Lo que pesa, como se lee: «850 KB», «1.2 MB». Como `Support.Archivo::peso`. */
  const peso = (bytes) => {
    if (bytes == null) return "";
    const cifra = (v) => String(Math.round(v * 10) / 10);
    if (bytes >= 1024 ** 3) return cifra(bytes / 1024 ** 3) + " GB";
    if (bytes >= 1024 ** 2) return cifra(bytes / 1024 ** 2) + " MB";
    if (bytes >= 1024) return Math.round(bytes / 1024) + " KB";
    return bytes + " B";
  };

  const clase = (file) =>
    file.type.startsWith("image/") ? "imagen" : file.type === "application/pdf" ? "pdf" : "otro";

  /**
   * Sube `file` a `propiedad` con la API de Livewire (`$wire.$upload`), que
   * es la misma que usa un `<input type="file" wire:model>`: la propiedad
   * recibe un archivo temporal y el componente necesita `WithFileUploads`.
   *
   * No va por un `<input wire:model>` porque lo que se sube no siempre sale
   * de uno: un archivo soltado en la caja, o un recorte que nace en un
   * `<canvas>`. A cambio, emite desde `raiz` los mismos eventos que emitiría
   * ese input —`livewire-upload-start`, `-progress`, `-finish`, `-error` y
   * `-cancel`, con su mismo `detail`—, así que un formulario que apaga su
   * botón mientras sube, o un `wire:loading` con `wire:target`, no notan la
   * diferencia.
   *
   * Devuelve la función que cancela.
   */
  const subir = ({ wire, raiz, propiedad, file, avance, listo, fallo, cancelado }) => {
    const avisar = (nombre, detail) =>
      raiz.dispatchEvent(new CustomEvent("livewire-upload-" + nombre, { bubbles: true, detail }));
    const quien = { id: wire.$id, property: propiedad };

    // Livewire avisa de un fallo con una petición al servidor, así que sin
    // red no avisa nunca y la barra se quedaría a medias para siempre. La
    // caída de la conexión se oye aquí y cuenta como fallo.
    let caida = false;
    const alCaer = () => {
      caida = true;
      wire.$cancelUpload(propiedad);
    };
    const cerrar = () => window.removeEventListener("offline", alCaer);

    if (!navigator.onLine) {
      queueMicrotask(fallo);
      return () => {};
    }

    window.addEventListener("offline", alCaer);
    avisar("start", quien);
    wire.$upload(
      propiedad,
      file,
      () => {
        cerrar();
        avisar("finish", quien);
        listo();
      },
      () => {
        cerrar();
        avisar("error", quien);
        fallo();
      },
      (e) => {
        avisar("progress", { progress: e.detail.progress });
        avance(e.detail.progress);
      },
      () => {
        cerrar();
        avisar(caida ? "error" : "cancel", quien);
        caida ? fallo() : cancelado();
      },
    );

    return () => wire.$cancelUpload(propiedad);
  };

  /**
   * El campo que sube: qué archivo tiene y por qué estados pasa.
   *
   * Hay dos verdades y cada una manda en lo suyo:
   *
   *   - `servidor`: lo que el campo ya tenía al pintarse —el archivo
   *     guardado, o la subida temporal que sigue en la propiedad—. Llega en
   *     el `<script>` de configuración y se vuelve a leer en cada render.
   *   - `local`: lo que la persona acaba de elegir, con su `File` para
   *     reintentar y su dirección `blob:` para verlo. Vale mientras la
   *     propiedad siga llena: cuando el servidor la vacía —al guardar, al
   *     quitar—, lo local se suelta con ella.
   *
   * Lo que se enseña sale de la primera que haya: lo local recién subido, y
   * si no, lo del servidor.
   *
   * Pide a la vista un `<script data-zygma-cfg>` hijo de la raíz —con
   * `propiedad`, `archivo`, `quitar`, `evento` y `textos`— y un
   * `x-ref="entrada"` en su `<input type="file">`.
   */
  const campo = () => ({
    cfg: {},
    servidor: null,
    local: null,
    // Lo que había antes de elegir otro: si la subida se cancela o falla y
    // se descarta, el campo vuelve a ello.
    previo: null,
    // Si lo local ya llegó al servidor. Antes de eso es solo una intención.
    subido: false,
    // `reposo`, `subiendo` o `error`.
    estado: "reposo",
    avance: 0,
    falla: "",
    // Reintentar solo tiene sentido si el mismo archivo puede pasar: tras un
    // corte de red sí, tras «pesa demasiado» no.
    reintentable: false,
    // Lo que se anuncia por la región viva.
    aviso: "",
    // Se pidió borrar el guardado y el servidor aún no responde: el campo ya
    // se enseña vacío.
    quitando: false,
    cancelarSubida: null,

    iniciarCampo() {
      // La configuración va en un `<script>` hijo y no en el `x-data`: el
      // archivo guardado cambia de un render a otro, y un `x-data` nuevo
      // reiniciaría la pieza a media subida. El script cambia en cada render
      // (`latido`), así que `leer` corre cada vez que el servidor responde:
      // lo que diga manda, también sobre un borrado que al final no ocurrió.
      const fuente = this.$root.querySelector(":scope > script[data-zygma-cfg]");
      const leer = () => {
        this.cfg = JSON.parse(fuente.textContent);
        this.servidor = this.cfg.archivo;
        this.quitando = false;
      };
      leer();
      new MutationObserver(leer).observe(fuente, { childList: true, characterData: true, subtree: true });

      if (this.cfg.propiedad) {
        this.$wire.$watch(this.cfg.propiedad, (valor) => {
          if (!valor && this.estado !== "subiendo") this.soltar();
        });
      }
    },

    destroy() {
      if (this.estado === "subiendo") this.cancelarSubida?.();
      this.liberar(this.local);
      this.liberar(this.previo);
    },

    /** El archivo que tiene el campo, o null. */
    get archivo() {
      if (this.subido && this.local) return this.local;
      return this.quitando ? null : this.servidor;
    },

    /** ¿Se puede quitar lo que hay? Lo guardado, solo si la aplicación dijo cómo. */
    get quitable() {
      const archivo = this.archivo;
      return !!archivo && (archivo.temporal || !!this.cfg.quitar);
    },

    peso(bytes) {
      return peso(bytes);
    },

    examinar() {
      if (this.cfg.apagado) return;
      // Vacío antes de abrir: elegir dos veces el mismo archivo no dispara
      // `change` si el valor no cambió. Sin `wire:model` no: ahí el archivo
      // vive en el `<input>`, y vaciarlo lo perdería al cancelar el selector.
      if (this.cfg.propiedad) this.$refs.entrada.value = "";
      this.$refs.entrada.click();
    },

    /** Toma `file` como lo elegido: todavía no sube. */
    tomar(file) {
      // Lo ya subido se guarda por si esta vez no sale; un intento que no
      // llegó a subir no era nada, y se libera.
      if (this.subido) this.previo = this.local;
      else this.liberar(this.local);

      this.local = {
        file,
        nombre: file.name,
        peso: file.size,
        clase: clase(file),
        url: URL.createObjectURL(file),
        temporal: true,
      };
      this.subido = false;
    },

    subir() {
      this.falla = "";
      this.avance = 0;
      this.estado = "subiendo";
      this.aviso = this.cfg.textos.subiendo.replace(":name", this.local.nombre);

      // Sin `wire:model` no hay a dónde subir: el archivo se queda en el
      // `<input>` y viaja con el formulario de siempre, por su `name`.
      if (!this.cfg.propiedad) {
        const bolsa = new DataTransfer();
        bolsa.items.add(this.local.file);
        this.$refs.entrada.files = bolsa.files;
        return this.terminar();
      }

      this.cancelarSubida = subir({
        wire: this.$wire,
        raiz: this.$root,
        propiedad: this.cfg.propiedad,
        file: this.local.file,
        avance: (porcentaje) => (this.avance = porcentaje),
        listo: () => this.terminar(),
        fallo: () => this.fallar(this.cfg.textos.fallo, true),
        cancelado: () => this.descartar(),
      });
    },

    terminar() {
      this.liberar(this.previo);
      this.previo = null;
      this.subido = true;
      this.estado = "reposo";
      this.aviso = this.cfg.textos.subido.replace(":name", this.local.nombre);
    },

    fallar(mensaje, reintentable) {
      this.falla = mensaje;
      this.reintentable = reintentable;
      this.estado = "error";
      this.aviso = mensaje;
    },

    cancelar() {
      if (this.estado === "subiendo") this.cancelarSubida?.();
    },

    /** Deja el campo como estaba antes de elegir: tras cancelar o tras un error. */
    descartar() {
      this.liberar(this.local);
      this.local = this.previo;
      this.subido = this.previo !== null;
      this.previo = null;
      this.estado = "reposo";
      this.falla = "";
      this.aviso = "";
    },

    quitar() {
      const archivo = this.archivo;
      if (!archivo) return;

      this.$root.dispatchEvent(
        new CustomEvent(this.cfg.evento, {
          bubbles: true,
          detail: { property: this.cfg.propiedad, name: archivo.nombre, stored: !archivo.temporal },
        }),
      );

      if (archivo.temporal) {
        // Una subida que aún no se guarda: se vacía la propiedad, y el campo
        // vuelve al archivo guardado si lo había. Si el servidor dijo cómo
        // se llama en el disco temporal, con `$removeUpload`, que además lo
        // borra de ahí en vez de dejarlo a la limpieza de las 24 horas: lo
        // que se sube aquí suele ser una identificación.
        if (!this.cfg.propiedad) this.$refs.entrada.value = "";
        else if (this.servidor?.fichero) this.$wire.$removeUpload(this.cfg.propiedad, this.servidor.fichero);
        else this.$wire.$set(this.cfg.propiedad, null);
        // Lo que el servidor decía de esa subida ya no vale, y su dirección
        // tampoco: pedirla ahora fallaría. Si había un guardado debajo, lo
        // trae la respuesta.
        if (this.servidor?.temporal) this.servidor = null;
        this.soltar();
      } else if (this.cfg.quitar) {
        // El guardado lo borra la aplicación: `remove` es la expresión de un
        // `wire:click`, y se evalúa igual. El campo se vacía ya, sin esperar:
        // si el servidor no lo borra, su respuesta lo devuelve.
        this.quitando = true;
        window.Alpine.evaluate(this.$root, "$wire." + this.cfg.quitar);
      }

      this.aviso = this.cfg.textos.quitado.replace(":name", archivo.nombre);
    },

    soltar() {
      this.liberar(this.local);
      this.liberar(this.previo);
      this.local = null;
      this.previo = null;
      this.subido = false;
      if (this.estado !== "error") this.estado = "reposo";
    },

    // Una dirección `blob:` retiene el archivo en memoria hasta que se libera
    // o se cierra la página.
    liberar(archivo) {
      if (archivo?.url?.startsWith("blob:")) URL.revokeObjectURL(archivo.url);
    },
  });

  /**
   * El campo con lo propio de una pieza encima. Copia descriptores y no
   * valores: con `{ ...campo(), ...lo }` los getters se evaluarían al
   * copiar y `archivo` dejaría de seguir a `local` y a `servidor`.
   */
  const con = (propio) =>
    Object.defineProperties(campo(), Object.getOwnPropertyDescriptors(propio));

  window.zygmaUpload = { peso, con };
})();
