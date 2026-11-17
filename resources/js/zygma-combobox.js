/*
 * El cerebro de <x-zygma-combobox>: un desplegable cuyo campo es el buscador.
 *
 * Como el select, guarda el `value` de una opción y enseña su `label`; como
 * el autocompletado, se escribe en el campo mismo. Nació para la celda de
 * captura: Tab llega, la lista sale, se teclea y Enter elige.
 *
 * Lo tecleado y lo elegido van por separado: `text` es lo que enseña el
 * campo y `model` el dato. Mientras no se escribe, el campo enseña el label
 * de lo elegido y la lista sale entera; solo lo tecleado filtra.
 *
 * Va inline en el componente con `@once`, autocontenido, como el del select.
 */
(function () {
  // «Mexico» encuentra «México», como en el autocompletado.
  const fold = (s) =>
    String(s ?? "")
      .normalize("NFD")
      .replace(/[̀-ͯ]/g, "")
      .toLowerCase();

  // El `x-model` de una celda suele traer texto y la opción un número: 3 y
  // "3" son la misma.
  const same = (a, b) => a != null && b != null && String(a) === String(b);

  // Las opciones de `options-from` llegan como las de `options`, sueltas o
  // en grupos: se aplanan aquí como el PHP aplana las del `<script>`.
  const flatten = (list) =>
    list.flatMap((o) =>
      o.options
        ? o.options.map((child) => ({ ...child, group: o.label }))
        : [{ ...o, group: null }],
    );

  function register(Alpine) {
    if (Alpine.__zygmaCombobox) return;
    Alpine.__zygmaCombobox = true;

    Alpine.data("zygmaCombobox", ({ query = null, options = undefined }) => ({
      model: null,
      text: "",
      typed: false,
      // Se movió el resaltado con las flechas: para Tab vale como teclear.
      moved: false,
      open: false,
      active: -1,
      options: [],

      /**
       * El catálogo va en un `<script>` hijo y no en el `x-data`, por lo mismo
       * que en el select (DUI-18): si cambia entre renders, un `x-data` nuevo
       * reiniciaría el componente y el `x-modelable` subiría un null.
       */
      init() {
        // Con `options-from`, las de la fila, una vez: un valor nuevo trae un
        // editor nuevo (DUI-40).
        if (options !== undefined) {
          this.options = flatten(options);
          this.reset();
        } else {
          const source = this.$el.querySelector(
            ":scope > script[data-zygma-combobox-options]",
          );
          const read = () => {
            this.options = JSON.parse(source.textContent);
            if (!this.typed) this.reset();
          };
          read();
          new MutationObserver(read).observe(source, {
            childList: true,
            characterData: true,
            subtree: true,
          });
        }

        // Lo que pone el de fuera —el valor de la celda, un `reset()` del
        // servidor— se ve en el campo, salvo que se esté escribiendo. El
        // `x-modelable` lo entrega en un microtask, después de que la celda
        // abrió la lista: el resaltado se rehace aquí.
        this.$watch("model", () => {
          if (this.typed) return;
          this.reset();
          if (this.open) this.highlight();
        });

        // La tecla que abrió la celda: entra como lo primero tecleado.
        if (query != null && query !== "") {
          this.text = String(query);
          this.typed = true;
        }
      },

      /** El campo vuelve a enseñar lo elegido y la lista deja de filtrar. */
      reset() {
        this.text =
          this.options.find((o) => same(o.value, this.model))?.label ?? "";
        this.typed = false;
      },

      get visible() {
        const q = this.typed ? fold(this.text.trim()) : "";
        if (!q) return this.options;
        return this.options.filter((o) => fold(o.label).includes(q));
      },

      isChosen(value) {
        return same(value, this.model);
      },

      /**
       * Lo tecleado resalta la primera que casa, para que Enter la elija. Sin
       * teclear, resalta la elegida —Enter la deja como está— y selecciona su
       * texto, para que lo que se teclee lo reemplace.
       */
      openPanel() {
        if (this.open) return;
        this.open = true;
        if (this.typed) this.active = this.visible.length ? 0 : -1;
        else this.highlight();
      },

      highlight() {
        this.active = this.visible.findIndex((o) => this.isChosen(o.value));
        this.$nextTick(() => this.$refs.campo.select());
      },

      close() {
        this.open = false;
        this.active = -1;
        this.moved = false;
      },

      /**
       * La primera tecla sobre lo elegido lo reemplaza, como en Excel. No
       * basta con el texto seleccionado al abrir: esa selección llega un
       * tick después, y quien teclea al llegar escribía «BBVAn».
       */
      input(event) {
        if (!this.typed && event?.inputType === "insertText")
          this.text = event.data;
        this.typed = true;
        this.open = true;
        this.active = this.visible.length ? 0 : -1;
      },

      move(delta) {
        if (!this.open) return this.openPanel();
        const n = this.visible.length;
        if (!n) return;
        this.moved = true;
        this.active =
          this.active < 0
            ? delta > 0
              ? 0
              : n - 1
            : (this.active + delta + n) % n;
        this.$nextTick(() =>
          this.$refs.list
            .querySelectorAll('[role="option"]')
            [this.active]?.scrollIntoView({ block: "nearest" }),
        );
      },

      pick(index) {
        const item = this.visible[index];
        if (!item) return;
        this.model = item.value;
        this.reset();
        this.close();
      },

      /**
       * Enter elige la resaltada y avisa con `zygma-cell-enter`, que
       * burbujea: la celda lo oye para guardar y bajar. El aviso sale en el
       * siguiente tick, cuando el valor ya llegó al `x-model` de fuera; el
       * Enter nativo no sigue, para que nadie guarde el valor de antes. Es el
       * mismo aviso que el de la fecha de celda (DUI-38).
       *
       * Sin una resaltada no elige nada y lo tecleado se descarta. El envío
       * del formulario no se corta: solo se previene al elegir.
       */
      enter(event) {
        event.stopPropagation();
        if (this.open && this.active >= 0) {
          event.preventDefault();
          this.pick(this.active);
        } else {
          this.close();
          this.reset();
        }
        const root = this.$root;
        this.$nextTick(() =>
          root.dispatchEvent(
            new CustomEvent("zygma-cell-enter", {
              bubbles: true,
              detail: { value: this.model },
            }),
          ),
        );
      },

      /**
       * Tab elige la resaltada solo si se tecleó o se movió con las flechas:
       * llegar y salir no cambia el valor, y el ratón que descansa sobre la
       * lista tampoco. No se previene: el foco sigue su camino y la celda
       * guarda al oírlo.
       */
      tab() {
        if (this.open && (this.typed || this.moved) && this.active >= 0)
          this.pick(this.active);
        else this.reset();
        this.close();
      },

      /**
       * Con la lista abierta, Escape la cierra y descarta lo tecleado. Con la
       * lista cerrada no lo corta, para que lo oiga quien lo contiene: la
       * celda deshace, un diálogo se cierra (DUI-33).
       */
      escape(event) {
        if (!this.open) return;
        event.stopPropagation();
        this.close();
        this.reset();
      },

      left() {
        this.close();
        if (this.typed) this.reset();
      },
    }));
  }

  if (window.Alpine) register(window.Alpine);
  else document.addEventListener("alpine:init", () => register(window.Alpine));
})();
