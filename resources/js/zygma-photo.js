/*
 * Lo propio de <x-zygma-photo>: el editor donde la foto se encuadra antes de
 * subir —mover, acercar, girar—, y el recorte que sale de él.
 *
 * Es un `<canvas>` 2D con Pointer Events, sin librerías: un recorte con la
 * imagen debajo cabe en unas cuentas de escala y de tope, y una librería de
 * recorte trae diez veces más de lo que este campo pide. El marco es
 * cuadrado, o apaisado en la proporción de una tarjeta (`proporcion`): el
 * lienzo sale de su ancho, así que con una tarjeta también es apaisado.
 *
 * Lo que sube no es la foto elegida sino el recorte, ya del tamaño de
 * salida: el servidor recibe un archivo pequeño y listo, y la foto original
 * —que puede pesar 12 MB— no sale del navegador.
 *
 * Subir, saber qué foto tiene el campo y quitarla es de `zygma-upload.js`,
 * que comparte con <x-zygma-file>.
 */
(function () {
  // Hasta cuánto se acerca: cuatro veces lo que cubre el marco.
  const ZOOM_MAX = 4;
  // El aire entre el marco y el borde del lienzo, en proporción de su ancho.
  // La vista calcula con él el alto del lienzo antes de abrir.
  const MARGEN = 0.08;

  const acotar = (v, min, max) => Math.min(Math.max(v, min), max);

  /**
   * La foto, lista para pintarse: derecha y de un tamaño que se pueda mover.
   *
   * Derecha, porque un celular guarda los píxeles como cayeron en el sensor
   * y apunta el giro en una etiqueta EXIF: `imageOrientation: "from-image"`
   * la aplica. Donde `createImageBitmap` no existe o no admite la opción, un
   * `<img>` hace lo mismo: el navegador lo endereza al decodificar.
   *
   * Y de un tamaño que se pueda mover, porque una foto de 48 megapíxeles son
   * 190 MB en memoria y cada cuadro del arrastre la volvería a pintar
   * entera. Se reduce hasta que su lado corto mida lo que hace falta para
   * que el recorte más cerrado siga saliendo nítido: la salida por el zoom
   * máximo.
   */
  const preparar = async (file, salida) => {
    let fuente;
    try {
      fuente = await createImageBitmap(file, { imageOrientation: "from-image" });
    } catch (e) {
      fuente = await new Promise((ok, mal) => {
        const img = new Image();
        const url = URL.createObjectURL(file);
        img.onload = () => {
          URL.revokeObjectURL(url);
          ok(img);
        };
        img.onerror = () => {
          URL.revokeObjectURL(url);
          mal(new Error("imagen"));
        };
        img.src = url;
      });
    }

    const ancho = fuente.naturalWidth ?? fuente.width;
    const alto = fuente.naturalHeight ?? fuente.height;
    if (!ancho || !alto) throw new Error("imagen");

    const tope = salida * ZOOM_MAX;
    const razon = tope / Math.min(ancho, alto);
    if (razon >= 1) return fuente;

    try {
      const menor = await createImageBitmap(fuente, {
        resizeWidth: Math.round(ancho * razon),
        resizeHeight: Math.round(alto * razon),
        resizeQuality: "high",
      });
      fuente.close?.();
      return menor;
    } catch (e) {
      // Sin reducción: pesa más al mover, pero se edita igual.
      return fuente;
    }
  };

  function register(Alpine) {
    if (Alpine.__zygmaPhoto) return;
    Alpine.__zygmaPhoto = true;

    Alpine.data("zygmaPhoto", () => {
      // Fuera de lo reactivo a propósito: Alpine envuelve sus datos en un
      // Proxy, y un `ImageBitmap` envuelto ya no es algo que `drawImage`
      // acepte. Tampoco hace falta: nadie pinta nada a partir de ellos.
      let fuente = null;
      let ancho = 0;
      let alto = 0;
      let nombre = "foto";
      // Lo que miden el lienzo y el marco, en píxeles de CSS.
      let anchoL = 0;
      let altoL = 0;
      let marcoX = 0;
      let marcoY = 0;
      // Dónde está el centro de la foto respecto al del marco.
      let x = 0;
      let y = 0;
      const punteros = new Map();
      let cuadro = 0;
      let vigia = null;

      return window.zygmaUpload.con({
        // Lo que mueven los controles, y por eso sí es reactivo.
        zoom: 1,
        giro: 0,
        editando: false,
        // El recorte se está armando: Aplicar no se pulsa dos veces.
        aplicando: false,

        init() {
          this.iniciarCampo();
        },

        /**
         * La foto que enseña la cara. Mientras sube ya es el recorte nuevo:
         * quien acaba de encuadrarlo espera verlo, no la foto de antes.
         */
        get cara() {
          if (this.estado === "subiendo" && this.local) return this.local.url;
          return this.archivo?.url ?? null;
        },

        // ── Abrir ─────────────────────────────────────────────────────────

        async abrir(file) {
          if (!file || this.estado === "subiendo") return;

          try {
            fuente = await preparar(file, this.cfg.salida);
          } catch (e) {
            return this.fallar(this.cfg.textos.ilegible, false);
          }

          ancho = fuente.naturalWidth ?? fuente.width;
          alto = fuente.naturalHeight ?? fuente.height;
          nombre = file.name.replace(/[.][^.]+$/, "") || "foto";
          this.estado = "reposo";
          this.falla = "";
          this.restablecer();

          this.editando = true;
          this.$refs.editor.showModal();
          // El lienzo mide cero hasta que el diálogo se abre.
          this.$nextTick(() => {
            this.medir();
            vigia ??= new ResizeObserver(() => this.editando && this.medir());
            vigia.observe(this.$refs.lienzo);
            this.$refs.lienzo.focus();
          });
        },

        /** Escape, el telón, Cancelar y la equis: la foto del campo no cambia. */
        cerrar() {
          if (this.$refs.editor.open) this.$refs.editor.close();
        },

        // El `close` del diálogo, que llega se cierre como se cierre.
        alCerrar() {
          this.editando = false;
          vigia?.disconnect();
          punteros.clear();
          fuente?.close?.();
          fuente = null;
        },

        // ── Las cuentas ───────────────────────────────────────────────────

        /** Lo que mide la foto ya girada. */
        girada() {
          return this.giro % 180 ? [alto, ancho] : [ancho, alto];
        },

        /** Píxeles de CSS por píxel de la foto. Con zoom 1, la foto cubre el marco justo. */
        escala() {
          const [w, h] = this.girada();
          return Math.max(marcoX / w, marcoY / h) * this.zoom;
        },

        /** El marco nunca enseña un hueco: la foto no se aleja más de lo que sobra. */
        ajustar() {
          const [w, h] = this.girada();
          const escala = this.escala();
          const sobraX = Math.max(0, (w * escala - marcoX) / 2);
          const sobraY = Math.max(0, (h * escala - marcoY) / 2);
          x = acotar(x, -sobraX, sobraX);
          y = acotar(y, -sobraY, sobraY);
        },

        medir() {
          const lienzo = this.$refs.lienzo;
          const nuevo = lienzo.clientWidth;
          if (!nuevo) return;

          // Si el lienzo cambió de tamaño, el encuadre se conserva.
          if (anchoL) {
            x *= nuevo / anchoL;
            y *= nuevo / anchoL;
          }
          const margen = nuevo * MARGEN;
          anchoL = nuevo;
          marcoX = nuevo - 2 * margen;
          marcoY = marcoX / (this.cfg.proporcion || 1);
          altoL = marcoY + 2 * margen;
          // El alto sale del ancho, con el mismo aire arriba que a los lados.
          lienzo.style.height = altoL + "px";

          const densidad = window.devicePixelRatio || 1;
          lienzo.width = Math.round(anchoL * densidad);
          lienzo.height = Math.round(altoL * densidad);
          this.pintar();
        },

        // ── Pintar ────────────────────────────────────────────────────────

        /** Pinta en el siguiente cuadro: un arrastre manda más eventos de los que se ven. */
        repintar() {
          cancelAnimationFrame(cuadro);
          cuadro = requestAnimationFrame(() => this.pintar());
        },

        pintar() {
          if (!fuente || !anchoL) return;

          this.ajustar();
          const lienzo = this.$refs.lienzo;
          const ctx = lienzo.getContext("2d");
          const densidad = lienzo.width / anchoL;
          const cx = anchoL / 2;
          const cy = altoL / 2;

          ctx.setTransform(densidad, 0, 0, densidad, 0, 0);
          ctx.clearRect(0, 0, anchoL, altoL);
          this.dibujar(ctx, cx, cy, 1);

          // El contorno del marco: un círculo, o un rectángulo con las
          // esquinas de la tarjeta (`esquina`, en proporción de su ancho).
          const radio = marcoX * (this.cfg.esquina || 0);
          const contorno = () => {
            if (this.cfg.redonda) {
              ctx.moveTo(cx + marcoX / 2, cy);
              ctx.arc(cx, cy, marcoX / 2, 0, Math.PI * 2);
            } else if (radio && ctx.roundRect) {
              ctx.roundRect(cx - marcoX / 2, cy - marcoY / 2, marcoX, marcoY, radio);
            } else {
              ctx.rect(cx - marcoX / 2, cy - marcoY / 2, marcoX, marcoY);
            }
          };

          // El velo: todo el lienzo menos el marco, con la regla par-impar.
          // Negro en los dos temas: es lo que queda fuera de la foto, no una
          // superficie de la interfaz.
          ctx.beginPath();
          ctx.rect(0, 0, anchoL, altoL);
          contorno();
          ctx.fillStyle = "rgba(0, 0, 0, 0.55)";
          ctx.fill("evenodd");

          ctx.beginPath();
          contorno();
          ctx.lineWidth = 1.5;
          ctx.strokeStyle = "rgba(255, 255, 255, 0.9)";
          ctx.stroke();
        },

        /**
         * La foto en su sitio: la misma cuenta pinta el lienzo y el recorte,
         * así lo que sale es lo que se veía. `k` lleva de píxeles del lienzo
         * a píxeles del destino, y (cx, cy) es el centro del marco en él.
         */
        dibujar(ctx, cx, cy, k) {
          const escala = this.escala() * k;

          ctx.save();
          ctx.translate(cx + x * k, cy + y * k);
          ctx.rotate((this.giro * Math.PI) / 180);
          ctx.scale(escala, escala);
          ctx.imageSmoothingEnabled = true;
          ctx.imageSmoothingQuality = "high";
          ctx.drawImage(fuente, -ancho / 2, -alto / 2);
          ctx.restore();
        },

        // ── Mover y acercar ───────────────────────────────────────────────

        /**
         * Acerca dejando quieto el punto (px, py), medido desde el centro
         * del marco: lo que está bajo el puntero sigue bajo el puntero.
         */
        acercar(zoom, px = 0, py = 0) {
          const antes = this.zoom;
          this.zoom = acotar(zoom, 1, ZOOM_MAX);
          const razon = this.zoom / antes;
          x = px - (px - x) * razon;
          y = py - (py - y) * razon;
          this.repintar();
        },

        agarrar(e) {
          e.currentTarget.setPointerCapture(e.pointerId);
          punteros.set(e.pointerId, { x: e.clientX, y: e.clientY });
        },

        mover(e) {
          const antes = punteros.get(e.pointerId);
          if (!antes) return;

          const ahora = { x: e.clientX, y: e.clientY };

          if (punteros.size === 1) {
            x += ahora.x - antes.x;
            y += ahora.y - antes.y;
          } else if (punteros.size === 2) {
            // Dos dedos: lo que se separan acerca, y su punto medio arrastra.
            const [otro] = [...punteros.entries()].filter(([id]) => id !== e.pointerId).map(([, p]) => p);
            const separa = (p) => Math.hypot(p.x - otro.x, p.y - otro.y);
            const caja = e.currentTarget.getBoundingClientRect();
            const medio = { x: (ahora.x + otro.x) / 2 - caja.left - anchoL / 2, y: (ahora.y + otro.y) / 2 - caja.top - altoL / 2 };

            x += (ahora.x - antes.x) / 2;
            y += (ahora.y - antes.y) / 2;
            if (separa(antes) > 0) this.acercar((this.zoom * separa(ahora)) / separa(antes), medio.x, medio.y);
          }

          punteros.set(e.pointerId, ahora);
          this.repintar();
        },

        soltarPuntero(e) {
          punteros.delete(e.pointerId);
        },

        rueda(e) {
          const caja = e.currentTarget.getBoundingClientRect();
          // Exponencial: cada muesca acerca la misma proporción, cerca o lejos.
          this.acercar(
            this.zoom * Math.exp(-e.deltaY * 0.0015),
            e.clientX - caja.left - anchoL / 2,
            e.clientY - caja.top - altoL / 2,
          );
        },

        // Con el foco en el lienzo: las flechas mueven la foto y más y menos
        // la acercan. Lo que hace el puntero, sin puntero.
        tecla(e) {
          const paso = e.shiftKey ? 2 : 12;
          const flechas = { ArrowLeft: [-paso, 0], ArrowRight: [paso, 0], ArrowUp: [0, -paso], ArrowDown: [0, paso] };

          if (flechas[e.key]) {
            x += flechas[e.key][0];
            y += flechas[e.key][1];
          } else if (e.key === "+" || e.key === "=") {
            this.acercar(this.zoom + 0.25);
          } else if (e.key === "-") {
            this.acercar(this.zoom - 0.25);
          } else {
            return;
          }

          e.preventDefault();
          this.repintar();
        },

        /** Un cuarto de vuelta. El punto que estaba al centro sigue al centro. */
        girar(sentido) {
          this.giro = (this.giro + sentido * 90 + 360) % 360;
          [x, y] = sentido > 0 ? [-y, x] : [y, -x];
          this.repintar();
        },

        restablecer() {
          this.zoom = 1;
          this.giro = 0;
          x = 0;
          y = 0;
          this.repintar();
        },

        // ── Aplicar ───────────────────────────────────────────────────────

        async aplicar() {
          if (!fuente || this.aplicando) return;
          this.aplicando = true;

          // `salida` es el ancho; el alto sale de la proporción del marco.
          const salidaX = this.cfg.salida;
          const salidaY = Math.round((salidaX * marcoY) / marcoX);
          const lienzo = document.createElement("canvas");
          lienzo.width = salidaX;
          lienzo.height = salidaY;
          const ctx = lienzo.getContext("2d");

          // Un JPEG no tiene transparencia: lo que una PNG deja sin pintar
          // saldría negro.
          if (this.cfg.formato === "jpeg") {
            ctx.fillStyle = "#fff";
            ctx.fillRect(0, 0, salidaX, salidaY);
          }

          this.ajustar();
          this.dibujar(ctx, salidaX / 2, salidaY / 2, salidaX / marcoX);

          const tipo = "image/" + this.cfg.formato;
          const blob = await new Promise((ok) => lienzo.toBlob(ok, tipo, this.cfg.calidad));
          this.aplicando = false;
          if (!blob) return this.fallar(this.cfg.textos.ilegible, false);

          // El navegador que no sabe escribir el formato pedido devuelve
          // PNG: la extensión sale de lo que de verdad escribió.
          const extension = blob.type === "image/jpeg" ? "jpg" : blob.type.split("/")[1];
          this.cerrar();
          this.tomar(new File([blob], nombre + "." + extension, { type: blob.type }));
          this.subir();
        },
      });
    });
  }

  if (window.Alpine) register(window.Alpine);
  else document.addEventListener("alpine:init", () => register(window.Alpine));
})();
