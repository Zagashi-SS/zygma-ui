/*
 * El cerebro de <x-zygma-fold>: elegir de una lista que se despliega DENTRO del
 * padre, con búsqueda y teclado.
 *
 * Es hermano de `zygma-select.js` y no una rama suya: el select vive en un panel
 * flotante, y casi todo lo que lo complica —la posición, el cierre al elegir,
 * los chips de la selección múltiple— sale de ahí. Este no flota, así que no
 * los necesita, y compartir un cerebro con el otro habría hecho que cada
 * arreglo de uno tuviera que pensarse dos veces.
 *
 * Va inline en el componente con `@once`, autocontenido: cada aplicación que
 * instale el paquete lo tiene sin tocar su Vite. Los rótulos llegan por el
 * `x-data` y no por un global: las traducciones viven en PHP, no en el bundle.
 */
(function () {
  // El catálogo llega normalizado a cadenas desde PHP, y el dato no siempre:
  // users y roles siguen en enteros. Se compara como texto para que el 5 de
  // `public ?int $userId` sea la opción «5».
  const mismo = (a, b) => String(a) === String(b);

  function register(Alpine) {
    if (Alpine.__zygmaFold) return;
    Alpine.__zygmaFold = true;

    Alpine.data(
      "zygmaFold",
      ({ options = [], searchable = true, searchUsing = null, placeholder = "", multiple = false, chosenLabel = ":count" }) => ({
        open: false,
        search: "",
        active: 0,
        model: multiple ? [] : null,
        options,
        searchable,
        multiple,

        // Con `searchUsing` las opciones las da el servidor (DUI-6), como en
        // el select: `results` es la última respuesta y `picked` recuerda las
        // que se eligieron de respuestas anteriores, para seguir poniéndoles
        // nombre. El pliegue vive en `wire:ignore`, así que nada de esto lo
        // pisa un render de Livewire.
        results: [],
        picked: {},
        loading: false,
        turn: 0,

        init() {
          if (searchUsing) {
            this.$watch("search", (term) => this.open && this.fetch(term));
          }
        },

        /**
         * Pide al componente de Livewire las opciones que casan con `term`.
         * Solo vale la última respuesta: una lenta que llega después de otra
         * más nueva no pisa la lista.
         */
        async fetch(term) {
          const turn = ++this.turn;
          this.loading = true;

          try {
            const found = await this.$wire.$call(searchUsing, term.trim());
            if (turn !== this.turn) return;
            this.results = Array.isArray(found) ? found : [];
            this.active = 0;
          } finally {
            if (turn === this.turn) this.loading = false;
          }
        },

        /** «Escribe para buscar»: el servidor no da nada sin un término. */
        get waiting() {
          return Boolean(searchUsing) && !this.loading && !this.search.trim() && !this.results.length;
        },

        optionOf(value) {
          if (value === null || value === undefined) return null;
          return this.options.find((o) => mismo(o.value, value)) ?? this.picked[value] ?? null;
        },

        /**
         * Lo elegido, o `null`. Con `multiple`, la lista de lo elegido.
         *
         * La cadena vacía NO es una selección. Un filtro de tabla nace en `''`
         * —es lo que el motor compara para saber si está puesto—, y sin este
         * filtro el campo se creía con una opción elegida.
         */
        get chosen() {
          if (this.multiple) {
            const v = Array.isArray(this.model) ? this.model : [];
            return v.filter((uno) => uno !== "" && uno !== null && uno !== undefined);
          }

          const v = this.model;
          return v === "" || v === null || v === undefined ? null : v;
        },

        /** Cuántas hay puestas: 0 o 1 cuando no es múltiple. */
        get count() {
          return this.multiple ? this.chosen.length : (this.chosen === null ? 0 : 1);
        },

        /**
         * Lo que se lee en el disparador cuando el pliegue está cerrado.
         *
         * Con varias no se enumeran: en una columna de 216px, «Bosch, Cloralex,
         * Fabuloso» se corta en la segunda y deja de decir cuántas hay. El
         * número sí cabe, y lo elegido se lee abriendo — o en las chapas de
         * quien lo coloque, que es donde se quita de una en una.
         */
        get summary() {
          if (! this.multiple) {
            const option = this.optionOf(this.chosen);
            return option ? option.label : placeholder;
          }

          if (this.count === 0) return placeholder;
          if (this.count === 1) {
            const option = this.optionOf(this.chosen[0]);
            return option ? option.label : this.chosen[0];
          }

          return chosenLabel.replace(":count", this.count);
        },

        get visible() {
          // El servidor ya filtró: volver a filtrar aquí escondería lo que
          // casó por algo que no se ve.
          if (searchUsing) return this.results;

          const q = this.search.trim().toLowerCase();
          if (!q) return this.options;
          return this.options.filter((o) => o.label.toLowerCase().includes(q));
        },

        isChosen(value) {
          return this.multiple
            ? this.chosen.some((uno) => mismo(uno, value))
            : this.chosen !== null && mismo(this.chosen, value);
        },

        toggle() {
          this.open ? this.close() : this.openPanel();
        },

        openPanel() {
          this.open = true;
          if (searchUsing) this.fetch(this.search);

          // Arranca en la fila elegida y no en la primera: con la lista
          // recortada a cinco de trescientas, empezar arriba obliga a bajar
          // hasta donde ya estabas.
          const donde = this.visible.findIndex((o) => this.isChosen(o.value));
          this.active = donde === -1 ? 0 : donde;

          this.$nextTick(() => {
            if (this.searchable) this.$refs.search?.focus();
            this.scrollToActive();
          });
        },

        /**
         * `devolverFoco` sólo cuando el gesto vino del teclado: al plegar con
         * Escape el foco tiene que volver al disparador, pero robárselo a quien
         * pulsó fuera lo saca del sitio al que iba.
         */
        close(devolverFoco = false) {
          this.open = false;
          this.search = "";
          if (devolverFoco) this.$refs.trigger?.focus();
        },

        // Solo con la lista abierta se queda con Escape. Cerrada lo deja
        // pasar, como el select: lo oye el diálogo, el slide o el inspector
        // que contiene el pliegue, que se cierran con Escape desde `window`.
        escape(event) {
          if (!this.open) return;
          event.stopPropagation();
          this.close(true);
        },

        move(delta) {
          if (!this.visible.length) return;
          this.active =
            (this.active + delta + this.visible.length) % this.visible.length;
          this.scrollToActive();
        },

        /**
         * Sin esto, el teclado saca la fila activa del recorte y sigue a ciegas.
         *
         * Se buscan las filas por su papel y no por `children[i]`: el
         * `<template>` del `x-for` también es hijo del `<ul>`, y con él delante
         * el índice va corrido en uno — medido, la séptima flecha dejaba el
         * scroll en 0 con la fila activa fuera de vista.
         */
        scrollToActive() {
          this.$nextTick(() =>
            this.$refs.list
              ?.querySelectorAll('[role="option"]')
              [this.active]?.scrollIntoView({ block: "nearest" }),
          );
        },

        choose(index) {
          const item = this.visible[index];
          if (!item) return;

          this.active = index;
          if (searchUsing) this.picked[item.value] = item;

          if (! this.multiple) {
            this.model = item.value;

            // Y NO se pliega. En un panel que flota, cerrar al elegir devuelve
            // la pantalla; en uno embebido sólo esconde la lista justo cuando
            // se está comparando una opción con la siguiente.
            return;
          }

          // Una copia nueva y no un push: Livewire no ve la mutación de un
          // array en sitio, y el filtro se quedaría sin enterarse.
          this.model = this.isChosen(item.value)
            ? this.chosen.filter((uno) => !mismo(uno, item.value))
            : [...this.chosen, item.value];
        },

        /**
         * Limpiar devuelve el MISMO vacío con el que llegó el valor.
         *
         * Un filtro de tabla suele ser `public string $filterBrand = ''`, y a
         * una propiedad tipada así Livewire no le puede asignar `null`: la
         * petición muere con «Property [$filterBrand] not found», que no dice
         * nada del tipo y manda a buscar una propiedad que sí existe.
         *
         * De ahí que el vacío se saque del valor actual y no sea una constante:
         * cadena para lo que es cadena, `null` para lo demás. Es lo mismo que
         * ya asume `chosen`, donde `''` tampoco cuenta como selección.
         */
        clear() {
          this.model = this.multiple
            ? []
            : typeof this.model === "string" ? "" : null;
          this.active = 0;
        },
      }),
    );
  }

  // Alpine puede estar ya arrancado (wire:navigate) o arrancar después.
  if (window.Alpine) register(window.Alpine);
  else document.addEventListener("alpine:init", () => register(window.Alpine));
})();
