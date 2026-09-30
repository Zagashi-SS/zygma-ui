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
        options = [],
        chosenLabel = ":count",
      }) => ({
        open: false,
        search: "",
        active: 0,
        model: multiple ? [] : null,
        multiple,
        searchable,
        options,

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
          const option = this.options.find((o) => o.value === value);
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
            ? this.options.find((o) => o.value === this.chosen[0]) ?? null
            : null;
        },

        /** Lo que se lee en el campo cerrado: fuera del panel, el grupo hace falta. */
        get summary() {
          const labels = this.chosen
            .map((v) => this.options.find((o) => o.value === v))
            .filter(Boolean)
            .map((o) => (o.group ? `${o.group} › ${o.label}` : o.label));

          if (!labels.length) return "";
          return labels.length === 1 ? labels[0] : labels.join(", ");
        },

        get visible() {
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
          this.$nextTick(() => this.searchable && this.$refs.search?.focus());
        },

        close() {
          this.open = false;
          this.search = "";
        },

        move(delta) {
          if (!this.visible.length) return;
          this.active =
            (this.active + delta + this.visible.length) % this.visible.length;
        },

        choose(index) {
          const item = this.visible[index];
          if (!item) return;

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
