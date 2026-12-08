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

  // Una tecla a media composición (IME) es del IME: Enter confirma el
  // carácter, Escape lo descarta y las flechas recorren los candidatos.
  const composing = (e) => e?.isComposing || e?.keyCode === 229;

  // Las opciones de `options-from` y las del servidor llegan como las de
  // `options`, sueltas o en grupos: se aplanan aquí como el PHP aplana las del
  // `<script>`. Una suelta conserva el grupo que ya traiga.
  const flatten = (list) =>
    list.flatMap((o) =>
      o.options
        ? o.options.map((child) => ({ ...child, group: o.label }))
        : [{ group: null, ...o }],
    );

  function register(Alpine) {
    if (Alpine.__zygmaCombobox) return;
    Alpine.__zygmaCombobox = true;

    Alpine.data("zygmaCombobox", ({ query = null, options = undefined, searchUsing = null, limit = 100 }) => ({
      model: null,
      text: "",
      typed: false,
      // El cursor lo colocó quien escribe —flechas, Inicio, Fin, un clic—:
      // lo que teclee va donde lo puso, ya no reemplaza lo elegido.
      placed: false,
      // Se movió el resaltado con las flechas: para Tab vale como teclear.
      moved: false,
      open: false,
      active: -1,
      options: [],
      // Lo que enseña la lista. Es un dato y no un getter: el rótulo de cada
      // grupo mira a la opción de antes, y un getter volvía a filtrar en cada
      // acceso —2 000 opciones en grupos tardaban segundos por tecla—.
      visible: [],
      // Las filas que se pintan: lo demás se cuenta debajo (DUI-64).
      limit,

      // Con `searchUsing` las opciones las da el servidor (DUI-64): `results`
      // es la última respuesta y `resultsFor`, lo que se pidió; `picked`
      // recuerda lo elegido de respuestas anteriores, para seguir poniéndole
      // nombre. Solo vale la última respuesta (`turn`).
      results: [],
      resultsFor: null,
      picked: {},
      loading: false,
      turn: 0,
      timer: null,
      pending: null,

      /**
       * El catálogo va en un `<script>` hijo y no en el `x-data`, por lo mismo
       * que en el select (DUI-18): si cambia entre renders, un `x-data` nuevo
       * reiniciaría el componente y el `x-modelable` subiría un null. Lo pinta
       * `ConfigEnScript` (DUI-61); el observador es propio porque un catálogo
       * nuevo no basta con leerlo: rehace la lista y el texto.
       */
      init() {
        // Con `options-from`, las de la fila, una vez: un valor nuevo trae un
        // editor nuevo (DUI-40).
        if (options !== undefined) {
          this.load(flatten(options));
          this.reset();
        } else {
          const source = this.$el.querySelector(
            ":scope > script[data-zygma-cfg]",
          );
          const read = () => {
            this.load(JSON.parse(source.textContent));
            if (this.typed) this.filter();
            else this.reset();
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
          this.filter();
        }
      },

      /**
       * Cada opción se pliega una vez, al llegar, y no en cada tecla: el label
       * y la descripción, que también se busca, como en el autocompletado.
       */
      prepare(list) {
        return list.map((o) => ({
          ...o,
          folded: fold([o.label, o.description].filter(Boolean).join(" ")),
        }));
      },

      load(list) {
        this.options = this.prepare(list);
      },

      /**
       * Con el servidor, lo que trajo ya casa con lo que se pidió: volver a
       * filtrar escondería lo que casó por algo que no se ve, como el código
       * de un banco. Mientras llega la respuesta a lo último tecleado, se afina
       * en el cliente lo que hay, para que Tab no elija de una lista vieja.
       */
      filter() {
        const q = this.typed ? fold(this.text.trim()) : "";
        const pool = searchUsing ? this.results : this.options;
        const fresh = searchUsing && fold((this.resultsFor ?? "").trim()) === q;
        this.visible = q && !fresh ? pool.filter((o) => o.folded.includes(q)) : pool;
      },

      /** La opción de un valor: del catálogo, de lo elegido antes o de la última respuesta. */
      find(value) {
        return (
          this.options.find((o) => same(o.value, value)) ??
          this.picked[String(value)] ??
          this.results.find((o) => same(o.value, value))
        );
      },

      /** El campo vuelve a enseñar lo elegido y la lista deja de filtrar. */
      reset() {
        this.text = this.find(this.model)?.label ?? "";
        this.typed = false;
        this.placed = false;
        this.filter();
      },

      /** La primera que se puede elegir: las `disabled` no se resaltan. */
      first() {
        const n = Math.min(this.visible.length, this.limit);
        for (let i = 0; i < n; i++) if (!this.visible[i].disabled) return i;
        return -1;
      },

      /**
       * Pide al componente de Livewire las opciones que casan con `term`. Una
       * respuesta lenta que llega después de otra más nueva no pisa la lista.
       */
      fetch(term) {
        clearTimeout(this.timer);
        this.timer = null;
        const turn = ++this.turn;
        this.loading = true;
        this.pending = this.$wire
          .$call(searchUsing, term.trim())
          .then((found) => {
            if (turn !== this.turn) return;
            this.results = this.prepare(flatten(Array.isArray(found) ? found : []));
            this.resultsFor = term;
            this.filter();
            if (this.open)
              this.active = this.typed
                ? this.first()
                : this.visible.findIndex((o) => this.isChosen(o.value));
          })
          .finally(() => {
            if (turn === this.turn) this.loading = false;
          });
        return this.pending;
      },

      /** Entre teclas, 250 ms: no se pregunta al servidor por cada letra. */
      schedule() {
        clearTimeout(this.timer);
        this.timer = setTimeout(() => this.fetch(this.text), 250);
      },

      /** Lo que falte por llegar del servidor: la espera, o la respuesta en camino. */
      settle() {
        if (this.timer) return this.fetch(this.text);
        return this.pending ?? Promise.resolve();
      },

      /** «Escribe para buscar»: el servidor no dio nada sin un término. */
      get waiting() {
        return !!searchUsing && !this.loading && !this.typed && !this.results.length;
      },

      /** Las teclas que mueven el cursor: desde ahí, se edita lo que hay. */
      place(event) {
        if (["ArrowLeft", "ArrowRight", "Home", "End"].includes(event.key))
          this.placed = true;
      },

      /** Lo que llegó vacío vuelve vacío: `''` o `null`, como al limpiar el select. */
      empty() {
        return typeof this.model === "string" ? "" : null;
      },

      /** Se tecleó y se borró todo: elegir es dejar la celda sin valor. */
      erased() {
        return this.typed && this.text.trim() === "";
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
        if (this.typed) this.active = this.first();
        else this.highlight();
        if (searchUsing) this.fetch(this.typed ? this.text : "");
      },

      highlight() {
        this.active = this.visible.findIndex((o) => this.isChosen(o.value));
        // Si ya se tecleó o se movió el cursor, la selección llega tarde y se
        // comería lo escrito.
        this.$nextTick(
          () => this.typed || this.placed || this.$refs.campo.select(),
        );
      },

      close() {
        this.open = false;
        this.active = -1;
        this.moved = false;
      },

      /**
       * La primera tecla sobre lo elegido lo reemplaza, como en Excel. No
       * basta con el texto seleccionado al abrir: esa selección llega un
       * tick después, y quien teclea al llegar escribía «BBVAn». Si ya movió
       * el cursor, lo tecleado va donde lo puso: «BBVA», Fin y «x» es «BBVAx».
       */
      input(event) {
        if (!this.typed && !this.placed) {
          // Borrar al llegar borra lo elegido entero, como con la selección puesta.
          if (event?.inputType === "insertText") this.text = event.data;
          else if (event?.inputType?.startsWith("delete")) this.text = "";
        }
        this.typed = true;
        this.filter();
        this.open = true;
        this.active = this.erased() ? -1 : this.first();
        if (searchUsing) this.schedule();
      },

      move(delta, event) {
        if (composing(event)) return;
        event?.preventDefault();
        if (!this.open) return this.openPanel();
        const n = Math.min(this.visible.length, this.limit);
        // Las `disabled` se saltan; si no queda ninguna que elegir, nada.
        let i = this.active;
        for (let k = 0; k < n; k++) {
          i = i < 0 ? (delta > 0 ? 0 : n - 1) : (i + delta + n) % n;
          if (!this.visible[i].disabled) break;
        }
        if (!n || this.visible[i].disabled) return;
        this.moved = true;
        this.active = i;
        this.$nextTick(() =>
          this.$refs.list
            .querySelectorAll('[role="option"]')
            [this.active]?.scrollIntoView({ block: "nearest" }),
        );
      },

      pick(index) {
        const item = this.visible[index];
        if (!item || item.disabled) return;
        if (searchUsing) this.picked[String(item.value)] = item;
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
       * Sin una resaltada no elige nada y lo tecleado se descarta, salvo que
       * se haya borrado todo: eso vacía el campo, que no tiene otra forma de
       * vaciarse. El envío del formulario no se corta: solo se previene al
       * elegir, y vaciar es elegir.
       *
       * Con el servidor, Enter espera la respuesta a lo último tecleado
       * (DUI-64): en captura se teclea «bbv» y Enter de corrido. Sin
       * resultados y con el hueco `empty`, pulsa su primer botón: «crear este
       * banco» se alcanza con el teclado.
       */
      enter(event) {
        event.stopPropagation();
        if (composing(event)) return;
        if (searchUsing && (this.timer || this.loading)) {
          event.preventDefault();
          this.settle().then(() => this.decide(event));
          return;
        }
        this.decide(event);
      },

      decide(event) {
        const accion =
          this.open && this.typed && !this.erased() && !this.visible.length
            ? this.$refs.vacio?.querySelector("button")
            : null;
        if (accion) {
          event.preventDefault();
          accion.click();
          return;
        }
        if (this.open && this.active >= 0) {
          event.preventDefault();
          this.pick(this.active);
        } else if (this.erased()) {
          event.preventDefault();
          this.model = this.empty();
          this.reset();
          this.close();
        } else {
          this.close();
          this.reset();
        }
        const root = this.$root;
        this.$nextTick(() =>
          root.dispatchEvent(
            new CustomEvent("zygma-cell-enter", {
              bubbles: true,
              // Los modificadores, que el `CustomEvent` no lleva: con Ctrl, la
              // celda guarda y pide fila.
              detail: {
                value: this.model,
                ctrlKey: event.ctrlKey,
                metaKey: event.metaKey,
              },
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
        else if (this.erased()) {
          this.model = this.empty();
          this.reset();
        } else this.reset();
        this.close();
      },

      /**
       * Con la lista abierta, Escape la cierra y descarta lo tecleado. Con la
       * lista cerrada no lo corta, para que lo oiga quien lo contiene: la
       * celda deshace, un diálogo se cierra (DUI-33).
       */
      escape(event) {
        if (composing(event)) return event.stopPropagation();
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
