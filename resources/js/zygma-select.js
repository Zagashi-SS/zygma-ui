/*
 * El cerebro de <x-zygma-select>: elegir uno o varios de un catálogo, con
 * búsqueda, agrupación y teclado.
 *
 * Existe porque el select de TallStackUI pinta su interior con colores
 * escritos en la plantilla del paquete —`dark:bg-dark-700` para los chips,
 * `text-gray-400` para el marcador— que ninguna de sus vías de personalización
 * alcanza. Se agotaron las tres antes de llegar aquí: el componente tal cual,
 * `TallStackUi::customize()` por bloques, y sobrescribir sus clases por CSS.
 * La última funcionaba a medias y se rompía con cada actualización del paquete.
 *
 * Va inline en el componente con `@once`, autocontenido: cada aplicación que
 * instale el paquete lo tiene sin tocar su Vite. Los rótulos llegan por el
 * `x-data` y no por un global: las traducciones viven en PHP, no en el bundle.
 */
(function () {
  function register(Alpine) {
    if (Alpine.__zygmaSelect) return;
    Alpine.__zygmaSelect = true;

    Alpine.data(
      "zygmaSelect",
      ({
        multiple = false,
        searchable = false,
        searchUsing = null,
        chosenLabel = ":count",
      }) => ({
        open: false,
        search: "",
        active: 0,
        model: multiple ? [] : null,
        multiple,
        searchable,
        options: [],

        // Con `searchUsing` las opciones las da el servidor: `results` es la
        // última respuesta y `picked` recuerda las que se eligieron de
        // respuestas anteriores, para seguir poniéndoles nombre.
        results: [],
        picked: {},
        loading: false,
        turn: 0,

        /**
         * El catálogo no va en el `x-data` sino en un `<script>` hijo (DUI-18).
         * Livewire vuelve a pintar el componente en cada petición, y si el
         * catálogo cambiaba —un conteo, el orden, la foto—, cambiaba también
         * el `x-data`: Alpine reiniciaba el componente con `model: null` y el
         * `x-modelable` subía ese null, vaciando la propiedad de Livewire sin
         * que nadie la tocara. El `<script>` lo actualiza Livewire como
         * cualquier otro hijo, y aquí solo se vuelve a leer.
         */
        init() {
          const source = this.$el.querySelector(
            ":scope > script[data-zygma-select-options]",
          );
          const read = () => (this.options = JSON.parse(source.textContent));
          read();
          // Fuera del estado: Alpine envolvería el observador en un proxy, y
          // sus métodos nativos no aceptan un proxy como `this`. No hace falta
          // desconectarlo: observa un hijo, y se va con él.
          const observer = new MutationObserver(read);
          observer.observe(source, {
            childList: true,
            characterData: true,
            subtree: true,
          });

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
          return (
            searchUsing &&
            !this.loading &&
            !this.search.trim() &&
            !this.results.length
          );
        },

        optionOf(value) {
          return (
            this.options.find((o) => o.value === value) ??
            this.picked[value] ??
            null
          );
        },

        get chosen() {
          if (this.model === null || this.model === undefined) return [];

          // La cadena vacía NO es una selección. Un filtro de tabla nace en
          // `''` —es lo que el motor compara para saber si está puesto—, y
          // sin este filtro el campo se creía con una opción elegida:
          // escondía su marcador de posición y pintaba el contador «1».
          return (Array.isArray(this.model) ? this.model : [this.model]).filter(
            (v) => v !== "" && v !== null && v !== undefined,
          );
        },

        get count() {
          return this.chosen.length;
        },

        /** El nombre de una opción, con su grupo si lo tiene. */
        labelOf(value) {
          const option = this.optionOf(value);
          if (!option) return value;
          return option.group ? `${option.group} › ${option.label}` : option.label;
        },

        /** «3 elegidos» — con chips debajo, el campo no repite la lista. */
        get chosenNoun() {
          return this.count === 1
            ? this.labelOf(this.chosen[0])
            : chosenLabel.replace(":count", this.count);
        },

        remove(value) {
          this.model = this.chosen.filter((v) => v !== value);
        },

        /**
         * La opción elegida, cuando es una sola. La necesita el campo cerrado
         * para pintar su retrato: el nombre del banco se lee, pero su cuadrado
         * de color se reconoce sin leer.
         */
        get chosenOption() {
          return this.chosen.length === 1
            ? this.optionOf(this.chosen[0])
            : null;
        },

        /** Lo que se lee en el campo cerrado: fuera del panel, el grupo hace falta. */
        get summary() {
          const labels = this.chosen
            .map((v) => this.optionOf(v))
            .filter(Boolean)
            .map((o) => (o.group ? `${o.group} › ${o.label}` : o.label));

          if (!labels.length) return "";
          return labels.length === 1 ? labels[0] : labels.join(", ");
        },

        get visible() {
          // El servidor ya filtró: volver a filtrar aquí escondería lo que
          // casó por algo que no se ve, como el correo de una persona.
          if (searchUsing) return this.results;

          const q = this.search.trim().toLowerCase();
          if (!q) return this.options;

          // Un grupo que casa trae a sus hijos: quien escribe «personal»
          // quiere el dominio entero, no las filas que repiten la palabra.
          return this.options.filter(
            (o) =>
              o.label.toLowerCase().includes(q) ||
              (o.group ?? "").toLowerCase().includes(q),
          );
        },

        isChosen(value) {
          return this.chosen.includes(value);
        },

        toggle() {
          this.open ? this.close() : this.openPanel();
        },

        openPanel() {
          this.open = true;
          this.active = 0;
          if (searchUsing) this.fetch(this.search);
          // Un fotograma después del tick: en el primero el panel puede seguir
          // oculto —dentro de la celda de una tabla, a veces lo está— y un
          // elemento oculto no recibe el foco.
          this.$nextTick(() =>
            requestAnimationFrame(
              () => this.open && this.searchable && this.$refs.search?.focus(),
            ),
          );
        },

        // Con el foco en el buscador, que se oculta al cerrar, caería al
        // `body` y las teclas dejarían de llegar al campo: vuelve al disparador.
        close() {
          const dentro = this.$refs.panel?.contains(document.activeElement);
          this.open = false;
          this.search = "";
          if (dentro) this.$refs.disparador.focus();
        },

        // Sólo con la lista abierta se queda con Escape. Cerrada lo deja
        // pasar, para que lo oiga quien la contiene: la celda de una tabla
        // deshace con él.
        escape(event) {
          if (!this.open) return;
          event.stopPropagation();
          this.close();
        },

        move(delta) {
          if (!this.visible.length) return;
          this.active =
            (this.active + delta + this.visible.length) % this.visible.length;
        },

        choose(index) {
          const item = this.visible[index];
          if (!item) return;
          if (searchUsing) this.picked[item.value] = item;

          if (!this.multiple) {
            this.model = item.value;
            this.close();
            return;
          }

          // Una copia nueva, no un push: Livewire no ve la mutación de un
          // array en sitio y el filtro se quedaría sin enterarse.
          this.model = this.isChosen(item.value)
            ? this.chosen.filter((v) => v !== item.value)
            : [...this.chosen, item.value];
        },

        clear() {
          this.model = this.multiple ? [] : null;
          this.close();
        },
      }),
    );
  }

  // Alpine puede estar ya arrancado (wire:navigate) o arrancar después.
  if (window.Alpine) register(window.Alpine);
  else document.addEventListener("alpine:init", () => register(window.Alpine));
})();
