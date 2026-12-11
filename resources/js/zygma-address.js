/*
 * El motor de <x-zygma-address>: el código postal que llena el bloque, la
 * lista de colonias y la búsqueda de dirección.
 *
 * Los datos no viven aquí: cada campo tiene su `wire:model` a una clave del
 * arreglo, y el motor lee y escribe con `$wire.$get` y `$wire.$set` sin
 * pedir nada al servidor. Lo que sí es suyo es lo que no se guarda: las
 * colonias del CP, si se encontró y las sugerencias.
 *
 * Una respuesta que llega tarde —un CP que ya cambió, una búsqueda que ya se
 * reescribió— se descarta por turno.
 *
 * Con `map-key`, un mapa de Google con un pin que va en los dos sentidos: el
 * domicilio que cambia mueve el pin (`geocode-using`) y el pin que se arrastra
 * llena el domicilio (`reverse-using`). El mapa y el pin viven fuera del estado
 * de Alpine: su proxy rompe los objetos de Google.
 *
 * Sin doble barra invertida en las cadenas: Livewire mete este archivo en la
 * página con un reemplazo de expresión regular que la convierte en una.
 */
(function () {
  // «roma norte» casa con «Roma Norte» y «doctores» con «Doctóres».
  const plegar = (s) =>
    String(s ?? "")
      .normalize("NFD")
      .replace(/[̀-ͯ]/g, "")
      .toLowerCase()
      .trim();

  // «Anahuac 1ra Sección» casa con «Anáhuac 1a Secc»: sin puntuación, los
  // ordinales en número y las abreviaturas de Correos. Sin `$` ni barras:
  // Livewire mete este archivo con un reemplazo de expresión regular.
  const ABREVIATURAS = { seccion: "secc", sec: "secc", fraccionamiento: "fracc", frac: "fracc", colonia: "", col: "", nte: "norte", pte: "poniente", ote: "oriente", sta: "santa", sto: "santo", ampl: "ampliacion", prol: "prolongacion" };
  const clave = (s) =>
    plegar(s)
      .split(/[^a-z0-9]+/)
      .map((p) => {
        const ordinal = p.match(/^([0-9]+)(ra|da|ta|er|era|a|o|do|ro|to|vo|mo|no)$/);
        return ordinal ? ordinal[1] : (ABREVIATURAS[p] ?? p);
      })
      .filter(Boolean)
      .join(" ");

  const CLAVES = ["codigo_postal", "estado", "municipio", "ciudad", "colonia", "calle", "numero_exterior", "numero_interior", "lat", "lng"];
  const MEXICO = { lat: 23.6345, lng: -102.5528 };
  const lleno = (v) => v !== undefined && v !== null && v !== "";

  // Google Maps se carga una vez por página; si la aplicación ya lo trajo, se usa ese.
  const cargarMapas = (llave) =>
    (window.__zygmaMapas ??= new Promise((resolve, reject) => {
      if (window.google?.maps?.importLibrary) return resolve();
      window.__zygmaMapasListo = resolve;
      const script = document.createElement("script");
      script.src = `https://maps.googleapis.com/maps/api/js?key=${encodeURIComponent(llave)}&loading=async&callback=__zygmaMapasListo&language=es&region=MX`;
      script.async = true;
      script.onerror = () => {
        window.__zygmaMapas = null;
        reject(new Error("Google Maps no cargó"));
      };
      document.head.append(script);
    }));

  function register(Alpine) {
    if (Alpine.__zygmaAddress) return;
    Alpine.__zygmaAddress = true;

    Alpine.data("zygmaAddress", (cfg) => {
      let mapa = null;
      let pin = null;

      return {
      // El código postal: si se encontró, el último que se buscó y sus colonias.
      buscando: false,
      encontrado: false,
      falla: "", // '' | 'no_encontrado' | 'fallo'
      cpBuscado: null,
      colonias: [],
      turno: 0,
      aviso: "",

      // La lista abierta y su fila activa. Una sola para los dos campos.
      lista: "", // '' | 'buscar' | 'colonia'
      activo: -1,

      // La colonia: lo tecleado, si se enseñan todas y la última aceptada.
      textoColonia: "",
      todas: true,
      aceptada: "",
      libre: false,

      // La búsqueda de dirección.
      busqueda: "",
      sugerencias: [],
      cargando: false,
      turnoBusqueda: 0,
      espera: null,

      // La ubicación: la última firma ubicada y si el bloque se está llenando
      // desde un lugar o desde el pin (mientras, no se geocodifica).
      firma: "",
      esperaUbicar: null,
      ocupado: false,
      turnoPin: 0,
      avisoMapa: cfg.textos.mapa_ayuda,

      init() {
        this.cpBuscado = this.get("codigo_postal") || null;
        this.aceptada = this.get("colonia");
        this.$watch("firmaCompleta", (firma) => {
          if (firma) this.avisar("zygma-address-complete", { value: this.valor });
        });
        // Se ubica una vez por firma, cuando deja de cambiar; sin `geocode-using` no se pide nada.
        this.$watch("firmaUbicable", () => {
          if (!cfg.geocodeUsing) return;
          clearTimeout(this.esperaUbicar);
          this.esperaUbicar = setTimeout(() => {
            const firma = this.firmaUbicable;
            if (firma && firma !== this.firma && !this.ocupado) this.geocodificar(firma);
          }, 800);
        });
        if (cfg.mapa) this.iniciarMapa();
      },

      get(clave) {
        return this.$wire.$get(`${cfg.base}.${clave}`) ?? "";
      },

      set(clave, valor) {
        this.$wire.$set(`${cfg.base}.${clave}`, valor, false);
      },

      /** Lo que lleva el bloque, para el slot del mapa y los eventos. */
      get valor() {
        return Object.fromEntries(CLAVES.map((c) => [c, this.get(c)]));
      },

      get firmaCompleta() {
        const partes = ["codigo_postal", "colonia", "calle", "numero_exterior"].map((c) => String(this.get(c)).trim());
        return partes.every(Boolean) ? partes.join("|") : "";
      },

      /** Lo que se geocodifica: el domicilio completo; con mapa, desde el CP, para centrarlo. */
      get firmaUbicable() {
        if (!cfg.mapa) return this.firmaCompleta;
        if (!/^[0-9]{5}$/.test(String(this.get("codigo_postal")).trim())) return "";
        return ["codigo_postal", "colonia", "calle", "numero_exterior"].map((c) => String(this.get(c)).trim()).join("|");
      },

      avisar(nombre, detail) {
        this.$root.dispatchEvent(new CustomEvent(nombre, { bubbles: true, detail }));
      },

      // ── El código postal ──

      cpEscrito() {
        const campo = this.$refs.cp;
        const limpio = campo.value.replace(/[^0-9]/g, "").slice(0, 5);
        if (limpio !== campo.value) {
          campo.value = limpio;
          campo.dispatchEvent(new Event("input", { bubbles: true }));
          return;
        }
        if (limpio.length === 5 && limpio !== this.cpBuscado) this.buscar(limpio, true);
        if (limpio.length < 5) {
          this.encontrado = false;
          this.falla = "";
          this.aviso = "";
        }
      },

      cpSalir() {
        const cp = this.$refs.cp.value;
        if (cp.length === 5 && (cp !== this.cpBuscado || (!this.encontrado && !this.falla && !this.buscando))) this.buscar(cp, cp !== this.cpBuscado);
      },

      /**
       * Pregunta por el CP. Con `limpiar` (el CP cambió) vacía lo que depende
       * de él y conserva calle y números. Devuelve la colonia oficial que quedó
       * elegida, si alguna.
       */
      async buscar(cp, limpiar = false) {
        if (!cfg.lookupUsing || !/^[0-9]{5}$/.test(cp ?? "")) return null;
        const turno = ++this.turno;
        if (limpiar) {
          ["estado", "municipio", "ciudad", "colonia"].forEach((c) => this.set(c, ""));
          this.aceptada = "";
          this.libre = false;
        }
        this.cpBuscado = cp;
        this.buscando = true;
        this.encontrado = false;
        this.falla = "";
        this.colonias = [];
        this.aviso = cfg.textos.buscando;

        let r;
        try {
          r = await this.$wire.$call(cfg.lookupUsing, cp);
        } catch (e) {
          r = { error: true };
        }
        if (turno !== this.turno) return null;
        this.buscando = false;

        if (!r || r.error) {
          this.falla = r?.error ? "fallo" : "no_encontrado";
          this.aviso = cfg.textos[this.falla];
          this.libre = true;
          this.avisar("zygma-address-lookup", { cp, found: false, colonias: [] });
          return null;
        }

        this.encontrado = true;
        this.libre = false;
        this.set("estado", r.estado);
        this.set("municipio", r.municipio);
        this.set("ciudad", r.ciudad);
        // Las destacadas arriba; las demás en el orden de la fuente.
        this.colonias = [...r.colonias.filter((c) => c.destacada), ...r.colonias.filter((c) => !c.destacada)];
        const n = this.colonias.length;
        this.aviso = n === 1 ? cfg.textos.una_colonia : cfg.textos.colonias.replace(":n", n);
        this.avisar("zygma-address-lookup", { cp, found: true, colonias: this.colonias });

        // La colonia que ya estaba —guardada o de una sugerencia— se queda si
        // es de la lista, con su nombre oficial. Con una sola, esa.
        const oficial = this.oficial(this.get("colonia")) ?? (n === 1 ? this.colonias[0] : null);
        if (oficial) {
          this.set("colonia", oficial.nombre);
          this.aceptada = oficial.nombre;
          this.libre = false;
        } else if (this.get("colonia") && cfg.strict) {
          // Sin `strict` el nombre se queda escrito, pero la lista se abre
          // igual al enfocar: la oficial manda, y dejar el otro es decisión
          // de quien captura.
          this.set("colonia", "");
          this.aceptada = "";
        }
        return oficial;
      },

      /** La colonia de la lista que corresponde a un nombre: la idéntica o la única que lo contiene. */
      oficial(nombre) {
        const q = clave(nombre);
        if (!q) return null;
        const igual = this.colonias.find((c) => clave(c.nombre) === q);
        if (igual) return igual;
        const parecidas = this.colonias.filter((c) => clave(c.nombre).includes(q) || q.includes(clave(c.nombre)));
        return parecidas.length === 1 ? parecidas[0] : null;
      },

      // ── La lista ──

      get panelAbierto() {
        return this.lista !== "" && (this.opciones.length > 0 || this.vacio !== "");
      },

      ancla() {
        return this.$refs[this.lista] ?? this.$refs.colonia;
      },

      get opciones() {
        if (this.lista === "buscar") {
          return this.sugerencias.map((s) => ({ titulo: s.principal, detalle: s.secundario ?? "", elegida: false }));
        }
        if (this.lista !== "colonia") return [];
        const q = plegar(this.textoColonia);
        const visibles = this.todas || !q ? this.colonias : this.colonias.filter((c) => plegar(c.nombre).includes(q));
        return visibles.map((c) => ({ titulo: c.nombre, detalle: c.tipo ?? "", elegida: c.nombre === this.aceptada }));
      },

      /** Lo que dice la lista cuando no tiene filas; vacío, no se abre. */
      get vacio() {
        if (this.lista === "buscar") {
          if (this.cargando) return cfg.textos.cargando;
          return this.busqueda.trim().length >= 3 ? cfg.textos.sin_sugerencias : "";
        }
        if (this.buscando) return cfg.textos.buscando;
        if (!this.encontrado) return this.falla ? "" : cfg.textos.elige_cp;
        return cfg.textos.sin_colonias;
      },

      mover(delta) {
        const n = this.opciones.length;
        if (!n) return;
        this.activo = this.activo < 0 ? (delta > 0 ? 0 : n - 1) : (this.activo + delta + n) % n;
      },

      enter(event) {
        if (this.panelAbierto && this.activo >= 0) {
          event.preventDefault();
          this.elegir(this.activo);
        }
      },

      escape(event) {
        if (!this.lista) return;
        event.stopPropagation();
        this.cerrar();
      },

      cerrar() {
        this.lista = "";
        this.activo = -1;
      },

      elegir(i) {
        if (this.lista === "buscar") return this.elegirLugar(this.sugerencias[i]);
        const opcion = this.opciones[i];
        if (!opcion) return;
        this.set("colonia", opcion.titulo);
        this.aceptada = opcion.titulo;
        this.cerrar();
      },

      // ── La colonia ──

      abrirColonias() {
        if (this.lista === "colonia" || this.libre) return;
        this.textoColonia = this.$refs.colonia.value;
        this.todas = true;
        this.lista = "colonia";
        this.activo = this.colonias.findIndex((c) => c.nombre === this.aceptada);
        // Un registro guardado no pregunta nada al abrir: las colonias se piden aquí.
        const cp = this.get("codigo_postal");
        if (!this.colonias.length && !this.buscando && /^[0-9]{5}$/.test(cp)) this.buscar(cp);
      },

      escribirColonia() {
        this.textoColonia = this.$refs.colonia.value;
        this.todas = false;
        if (this.libre) return;
        this.lista = "colonia";
        this.activo = cfg.strict && this.opciones.length ? 0 : -1;
      },

      /**
       * Al salir, con la lista del CP a la vista: lo escrito que casa con una
       * colonia toma su nombre oficial. En `strict`, lo que no casa vuelve a
       * la última aceptada.
       */
      salirColonia() {
        this.cerrar();
        if (this.libre || !this.encontrado) return;
        const oficial = this.oficial(this.$refs.colonia.value);
        if (oficial) {
          this.set("colonia", oficial.nombre);
          this.aceptada = oficial.nombre;
        } else if (cfg.strict) {
          this.set("colonia", this.aceptada);
        }
      },

      /** «Mi colonia no aparece»: la colonia pasa a texto libre. */
      coloniaLibre() {
        this.libre = true;
        this.cerrar();
        this.$nextTick(() => this.$refs.colonia.select());
      },

      // ── La búsqueda de dirección ──

      escribirBusqueda() {
        this.lista = "buscar";
        this.activo = -1;
        clearTimeout(this.espera);
        this.espera = setTimeout(() => this.sugerir(), 250);
      },

      async sugerir() {
        const texto = this.busqueda.trim();
        if (texto.length < 3) {
          this.sugerencias = [];
          return;
        }
        const turno = ++this.turnoBusqueda;
        this.cargando = true;
        try {
          const r = await this.$wire.$call(cfg.suggestUsing, texto);
          if (turno === this.turnoBusqueda) this.sugerencias = Array.isArray(r) ? r.slice(0, 5) : [];
        } catch (e) {
          if (turno === this.turnoBusqueda) this.sugerencias = [];
        } finally {
          if (turno === this.turnoBusqueda) this.cargando = false;
        }
      },

      async elegirLugar(sugerencia) {
        if (!sugerencia) return;
        this.busqueda = [sugerencia.principal, sugerencia.secundario].filter(Boolean).join(", ");
        this.cerrar();
        let lugar = null;
        try {
          lugar = await this.$wire.$call(cfg.placeUsing, sugerencia.id);
        } catch (e) {
          return;
        }
        if (!lugar) return;
        await this.sinUbicar(() => this.aplicarLugar(lugar));
        if (lleno(lugar.lat) && lleno(lugar.lng)) this.ubicar(lugar.lat, lugar.lng, "place");
      },

      /**
       * Llena el bloque con un lugar —una sugerencia o lo que hay bajo el pin—
       * y cruza su colonia con la lista oficial del CP. Si no está, se abre la
       * lista para elegirla. El número interior no se pisa: Google no lo sabe.
       */
      async aplicarLugar(lugar) {
        const cp = String(lugar.codigo_postal ?? "");
        const valido = /^[0-9]{5}$/.test(cp);
        // Con el CP ya encontrado, su estado y su municipio mandan sobre los de Google.
        const mismoCp = valido && cp === this.cpBuscado && this.encontrado;
        const otraCalle = lleno(lugar.calle) && plegar(lugar.calle) !== plegar(this.get("calle"));
        ["calle", ...(mismoCp ? [] : ["estado", "municipio", "ciudad"])].filter((c) => lleno(lugar[c])).forEach((c) => this.set(c, lugar[c]));
        // En otra calle, el número que había ya no es de ahí.
        if (lleno(lugar.numero_exterior) || otraCalle) this.set("numero_exterior", lugar.numero_exterior ?? "");

        if (!valido) {
          if (lleno(lugar.colonia)) this.set("colonia", lugar.colonia);
          return;
        }
        let oficial = null;
        if (mismoCp) {
          // El mismo CP: la colonia del lugar solo entra si es de la lista.
          oficial = this.oficial(lugar.colonia);
          if (oficial) {
            this.set("colonia", oficial.nombre);
            this.aceptada = oficial.nombre;
          } else if (!this.get("colonia") && lleno(lugar.colonia)) {
            this.set("colonia", lugar.colonia);
          }
        } else {
          this.set("codigo_postal", cp);
          this.set("colonia", lugar.colonia ?? "");
          oficial = await this.buscar(cp);
        }
        if (!oficial && this.encontrado && !this.oficial(this.get("colonia"))) {
          this.$nextTick(() => {
            this.$refs.colonia.focus();
            this.abrirColonias();
          });
        }
      },

      /** Llena el bloque sin que el cambio vuelva a geocodificar y mueva el pin. */
      async sinUbicar(llenar) {
        this.ocupado = true;
        try {
          await llenar();
        } finally {
          this.firma = this.firmaUbicable;
          this.ocupado = false;
        }
      },

      // ── La ubicación ──

      async geocodificar(firma) {
        this.firma = firma;
        try {
          const r = await this.$wire.$call(cfg.geocodeUsing, this.valor);
          if (r && r.lat != null && r.lng != null && firma === this.firmaUbicable) this.ubicar(r.lat, r.lng, "geocoder");
        } catch (e) {
          // Sin ubicación: el domicilio sigue valiendo.
        }
      },

      /** Lo llaman el pin del mapa y el mapa del slot. */
      ubicar(lat, lng, source = "pin") {
        this.set("lat", lat);
        this.set("lng", lng);
        this.avisar("zygma-address-located", { lat, lng, source });
        this.pintarPin(Number(lat), Number(lng), source);
      },

      // ── El mapa ──

      async iniciarMapa() {
        try {
          await cargarMapas(cfg.mapa.key);
          const [{ Map }, { AdvancedMarkerElement }] = await Promise.all([google.maps.importLibrary("maps"), google.maps.importLibrary("marker")]);
          const lat = Number(this.get("lat"));
          const lng = Number(this.get("lng"));
          const punto = lat && lng ? { lat, lng } : null;
          mapa = new Map(this.$refs.mapa, {
            center: punto ?? MEXICO,
            zoom: punto ? 17 : 5,
            mapId: cfg.mapa.id,
            colorScheme: document.documentElement.classList.contains("dark") ? "DARK" : "LIGHT",
            disableDefaultUI: true,
            zoomControl: true,
            clickableIcons: false,
            gestureHandling: "cooperative",
          });
          // Sin punto todavía, el pin aparece al ubicar el domicilio o al tocar el mapa.
          pin = new AdvancedMarkerElement({ map: punto ? mapa : null, position: punto ?? MEXICO, gmpDraggable: true, title: cfg.textos.mapa_pin });
          pin.addEventListener("gmp-dragend", () => this.moverPin(pin.position));
          mapa.addListener("click", (e) => this.moverPin(e.latLng));
          if (!punto && this.firmaUbicable && cfg.geocodeUsing) this.geocodificar(this.firmaUbicable);
        } catch (e) {
          this.avisoMapa = cfg.textos.mapa_error;
        }
      },

      /** El pin se mueve solo; lo demás también centra el mapa, más cerca con calle y número. */
      pintarPin(lat, lng, source) {
        if (!mapa || !lat || !lng) return;
        pin.position = { lat, lng };
        pin.map = mapa;
        if (source === "pin") return;
        mapa.panTo({ lat, lng });
        mapa.setZoom(this.get("calle") && this.get("numero_exterior") ? 17 : 15);
      },

      /** El pin que se suelta, o el punto que se toca: la ubicación y, con `reverse-using`, el domicilio. */
      async moverPin(posicion) {
        const valor = (v) => Number((typeof v === "function" ? v.call(posicion) : v).toFixed(7));
        const lat = valor(posicion.lat);
        const lng = valor(posicion.lng);
        this.ubicar(lat, lng, "pin");
        if (!cfg.reverseUsing) return;

        const turno = ++this.turnoPin;
        this.avisoMapa = cfg.textos.mapa_ubicando;
        let lugar = null;
        try {
          lugar = await this.$wire.$call(cfg.reverseUsing, lat, lng);
        } catch (e) {
          lugar = null;
        }
        if (turno !== this.turnoPin) return;
        this.avisoMapa = lugar ? cfg.textos.mapa_ayuda : cfg.textos.mapa_sin_direccion;
        if (lugar) await this.sinUbicar(() => this.aplicarLugar(lugar));
      },
    };
    });
  }

  if (window.Alpine) register(window.Alpine);
  else document.addEventListener("alpine:init", () => register(window.Alpine));
})();
