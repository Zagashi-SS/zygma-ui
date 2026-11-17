/*
 * El cerebro de <x-zygma-autocomplete>: un campo de texto que sugiere mientras
 * se escribe.
 *
 * La diferencia con <x-zygma-select> es qué se guarda. El desplegable guarda
 * el `value` de una opción y enseña su `label`; aquí lo que se guarda ES el
 * texto, y la lista solo ayuda a escribirlo. Por eso el dato es una cadena y
 * por eso, sin `strict`, cualquier texto vale.
 *
 * Va inline en el componente con `@once`, autocontenido, como el del select.
 */
(function () {
  // «Mexico» encuentra «México»: en español, quien teclea rápido no pone
  // acentos, y una sugerencia que exige el acento no sugiere nada.
  const fold = (s) =>
    String(s ?? "")
      .normalize("NFD")
      .replace(/[̀-ͯ]/g, "")
      .toLowerCase();

  // Una sugerencia puede llegar como cadena suelta o con su descripción.
  const normalize = (list) =>
    (Array.isArray(list) ? list : []).map((o) =>
      typeof o === "object" && o !== null
        ? { value: String(o.value), description: o.description ?? null }
        : { value: String(o), description: null },
    );

  function register(Alpine) {
    if (Alpine.__zygmaAutocomplete) return;
    Alpine.__zygmaAutocomplete = true;

    Alpine.data(
      "zygmaAutocomplete",
      ({ strict = false, searchUsing = null }) => ({
        model: null,
        text: "",
        open: false,
        active: -1,
        options: [],
        results: [],
        loading: false,
        turn: 0,
        timer: null,

        /**
         * El catálogo va en un `<script>` hijo y no en el `x-data`, por lo mismo
         * que en el select (DUI-18): si cambia entre renders, un `x-data` nuevo
         * reiniciaría el componente y el `x-modelable` subiría un null.
         */
        init() {
          const source = this.$el.querySelector(
            ":scope > script[data-zygma-autocomplete-options]",
          );
          const read = () =>
            (this.options = normalize(JSON.parse(source.textContent)));
          read();
          new MutationObserver(read).observe(source, {
            childList: true,
            characterData: true,
            subtree: true,
          });

          // Lo que pone el servidor —un valor de la carga, un `reset()` después
          // de guardar— se ve en el campo.
          this.text = this.model ?? "";
          this.$watch("model", (v) => {
            if ((v ?? "") !== this.text) this.text = v ?? "";
          });
        },

        get visible() {
          // El servidor ya filtró: volver a filtrar escondería lo que casó por
          // algo que no se ve.
          if (searchUsing) return this.results;

          const q = fold(this.text.trim());
          if (!q) return this.options;

          return this.options.filter(
            (o) => fold(o.value).includes(q) || fold(o.description).includes(q),
          );
        },

        /**
         * Sin coincidencias, el panel libre no se abre: el texto nuevo es
         * válido y un «sin resultados» lo haría parecer un error. El estricto sí
         * avisa, porque ese texto no se va a quedar.
         */
        get showPanel() {
          return (
            this.open &&
            (this.visible.length > 0 ||
              this.loading ||
              (strict && this.text.trim() !== ""))
          );
        },

        isChosen(value) {
          return this.model === value;
        },

        typed() {
          this.open = true;
          this.active = strict ? 0 : -1;
          if (!strict) this.model = this.text === "" ? null : this.text;
          if (searchUsing) this.schedule();
        },

        openPanel() {
          if (this.open) return;
          this.open = true;
          this.active = -1;
          if (searchUsing) this.fetch(this.text);
        },

        close() {
          this.open = false;
          this.active = -1;
        },

        schedule() {
          clearTimeout(this.timer);
          this.timer = setTimeout(() => this.fetch(this.text), 250);
        },

        /** Solo vale la última respuesta: una lenta no pisa a una más nueva. */
        async fetch(term) {
          const turn = ++this.turn;
          this.loading = true;

          try {
            const found = await this.$wire.$call(searchUsing, term.trim());
            if (turn !== this.turn) return;
            this.results = normalize(found);
            if (strict) this.active = this.results.length ? 0 : -1;
          } finally {
            if (turn === this.turn) this.loading = false;
          }
        },

        move(delta) {
          if (!this.open) return this.openPanel();
          const n = this.visible.length;
          if (!n) return;
          this.active =
            this.active < 0
              ? delta > 0
                ? 0
                : n - 1
              : (this.active + delta + n) % n;
        },

        pick(index) {
          const item = this.visible[index];
          if (!item) return;
          this.text = item.value;
          this.model = item.value;
          this.close();
        },

        /**
         * Enter elige la fila resaltada. Sin una resaltada no hace nada aquí, y
         * en un campo libre el formulario se envía como en cualquier campo.
         */
        enter(event) {
          if (this.showPanel && this.active >= 0) {
            event.preventDefault();
            this.pick(this.active);
            return;
          }
          if (strict) this.commit();
        },

        escape(event) {
          if (!this.open) return;
          event.stopPropagation();
          this.close();
          if (strict) this.text = this.model ?? "";
        },

        /**
         * Al salir del campo. El estricto solo acepta lo que está en la lista:
         * si lo escrito coincide con una sugerencia, se queda con su forma
         * escrita en la lista; si no, vuelve a lo último aceptado. Vaciarlo sí
         * vale: obligar a dejar un valor es cosa del validador.
         */
        /**
         * Al salir del campo. Además de aceptar o devolver lo escrito,
         * reemite `blur` en el elemento del enlace: Livewire escucha ahí su
         * `wire:model.live.blur`, y el `blur` del campo no burbujea.
         */
        left() {
          this.commit();
          this.$root.dispatchEvent(new Event("blur"));
        },

        commit() {
          this.close();
          if (!strict) return;

          const typed = fold(this.text.trim());
          if (!typed) {
            this.model = null;
            return;
          }

          const match = [...this.options, ...this.results].find(
            (o) => fold(o.value) === typed,
          );

          if (match) {
            this.text = match.value;
            this.model = match.value;
          } else {
            this.text = this.model ?? "";
          }
        },
      }),
    );
  }

  if (window.Alpine) register(window.Alpine);
  else document.addEventListener("alpine:init", () => register(window.Alpine));
})();
