/*
 * El cerebro de <x-zygma-palette>: la paleta de búsqueda que abre Ctrl K.
 *
 * Viene de la documentación de la app de origen (DUI-72), donde ya se escribió sin
 * importar nada de la aplicación. Recorre en el navegador un índice que
 * descarga una vez; si la aplicación le da `text`, pregunta además al
 * servidor por lo escrito dentro de los documentos; y si le da `ask`, manda
 * la pregunta a la IA de la aplicación y pinta su respuesta con las fuentes.
 *
 * El índice no vive dentro de Alpine a propósito: son cientos de entradas que
 * nunca cambian, y volverlas reactivas solo las haría lentas de recorrer.
 * Vive en `state`, fuera del componente, y así sobrevive a un cambio de
 * página con `wire:navigate`.
 *
 * Va inline con `@once`: la paleta vive en el layout, fuera de Livewire. Los
 * rótulos llegan en el JSON de la vista, porque las traducciones viven en PHP.
 */
(function () {
  // Sin mayúsculas ni acentos. No cambia el largo de un texto compuesto, así
  // que una posición en el resultado vale para el original.
  const norm = (s) =>
    String(s ?? "")
      .normalize("NFD")
      .replace(/\p{Mn}/gu, "")
      .toLowerCase();

  const ENTITIES = {
    "&": "&amp;",
    "<": "&lt;",
    ">": "&gt;",
    '"': "&quot;",
    "'": "&#39;",
  };
  const esc = (s) => String(s ?? "").replace(/[&<>"']/g, (c) => ENTITIES[c]);
  const fill = (text, data = {}) =>
    String(text ?? "").replace(/:([a-z]+)/g, (m, k) =>
      k in data ? data[k] : m,
    );

  // Cada lectura y escritura va protegida: un navegador sin almacenamiento
  // pierde la memoria de la paleta, no la paleta.
  const read = (key, fallback) => {
    try {
      const value = JSON.parse(localStorage.getItem(key));
      return value === null || value === undefined ? fallback : value;
    } catch (e) {
      return fallback;
    }
  };
  const write = (key, value) => {
    try {
      localStorage.setItem(key, JSON.stringify(value));
    } catch (e) {
      // Sin almacenamiento la sesión sigue.
    }
  };
  const ids = (value) =>
    Array.isArray(value) ? value.filter((id) => typeof id === "string") : [];

  // Parecido entre dos palabras por los pares de letras que comparten, de 0 a
  // 1. Es lo que propone «¿Quisiste decir…?» cuando nada casa.
  const bigrams = (s) => {
    const pairs = new Set();
    for (let i = 0; i < s.length - 1; i++) pairs.add(s.slice(i, i + 2));
    return pairs;
  };
  const similarity = (a, b) => {
    const [x, y] = [bigrams(a), bigrams(b)];
    if (!x.size || !y.size) return 0;
    let shared = 0;
    x.forEach((pair) => y.has(pair) && shared++);
    return (2 * shared) / (x.size + y.size);
  };

  // El título con lo tecleado dentro de <mark>. Primero se escapa cada trozo
  // y después se añade la marca, nunca al revés.
  const highlight = (e, terms) => {
    if (!terms.length || e.n.length !== e.title.length) return esc(e.title);
    const spans = [];
    terms.forEach((t) => {
      let i = e.n.indexOf(t);
      while (i !== -1) {
        spans.push([i, i + t.length]);
        i = e.n.indexOf(t, i + t.length);
      }
    });
    if (!spans.length) return esc(e.title);
    spans.sort((a, b) => a[0] - b[0]);
    let [html, from] = ["", 0];
    spans.forEach(([a, b]) => {
      if (a < from) return;
      html +=
        esc(e.title.slice(from, a)) +
        "<mark>" +
        esc(e.title.slice(a, b)) +
        "</mark>";
      from = b;
    });
    return html + esc(e.title.slice(from));
  };

  // Cuánto vale casar por el título. El peso de cada entrada lo pone la
  // aplicación en `weight`; uno que solo casa por su contexto vale CONTEXT, y
  // uno del texto, BODY. El código exacto gana a todo.
  const WEIGHT = 600;
  const CONTEXT = 200;
  const BODY = 100;
  const EXACT = 1000;
  const PER_GROUP = 5;
  const RECENT = 8;
  // Lo que se espera tras la última tecla antes de preguntar por el texto.
  const WAIT = 180;

  const state = {
    C: {
      index: "",
      text: "",
      ask: "",
      min: 2,
      storage: "palette",
      icons: {},
      t: {},
    },
    url: null,
    loading: null,
    entries: [],
    byId: {},
    groups: {},
    order: [],
    scopes: {},
    suggestions: [],
    icons: {},
    badges: {},
  };

  // Lee lo que la vista dejó para la paleta. Se repite en cada página porque
  // la URL del índice lleva la huella del contenido y puede cambiar.
  function configure() {
    const node = document.querySelector("script[data-zygma-palette]");
    if (!node) return state.C;
    try {
      state.C = Object.assign({}, state.C, JSON.parse(node.textContent));
    } catch (e) {
      return state.C;
    }
    // Las insignias las pinta el componente del paquete. Las filas nacen en
    // el navegador, así que las toman de una plantilla por clave.
    state.badges = {};
    document
      .querySelectorAll("template[data-zygma-palette-badge]")
      .forEach((template) => {
        state.badges[template.dataset.zygmaPaletteBadge] = template.innerHTML;
      });
    return state.C;
  }

  // El índice ya en el formato del paquete: grupos, entradas, alcances,
  // sugerencias e iconos. Aquí solo se normaliza para buscar.
  function expand(data) {
    const entries = Array.isArray(data.entries) ? data.entries : [];
    const byId = {};
    entries.forEach((e) => {
      e.title = String(e.title ?? "");
      e.subtitle = String(e.subtitle ?? "");
      e.code = String(e.code ?? "");
      e.n = norm(e.title);
      e.nsub = norm(e.subtitle);
      e.ncode = norm(e.code);
      byId[e.id] = e;
    });

    const groups = {};
    const list = Array.isArray(data.groups) ? data.groups : [];
    list.forEach((g) => (groups[g.key] = g));

    // Un alcance es una parte del índice dentro de la que se puede buscar,
    // por ejemplo un módulo. Una entrada que está en él trae a sus hijas.
    const scopes = {};
    Object.entries(data.scopes || {}).forEach(([key, scope]) => {
      const inside = new Set(ids(scope.ids));
      entries.forEach((e) => {
        if (e.parent && inside.has(e.parent)) inside.add(e.id);
      });
      scopes[key] = { label: String(scope.label ?? key), ids: inside };
    });

    Object.assign(state, {
      entries,
      byId,
      groups,
      order: list.map((g) => g.key),
      scopes,
      suggestions: ids(data.suggestions),
      icons: Object.assign({}, state.C.icons, data.icons || {}),
    });
  }

  // Descarga el índice una vez por URL. Si falla, la siguiente apertura lo
  // vuelve a intentar.
  function load() {
    const url = state.C.index;
    if (state.loading && state.url === url) return state.loading;
    if (!url) return Promise.reject(new Error("The palette has no index."));

    state.url = url;
    state.loading = fetch(url, {
      headers: { Accept: "application/json" },
      credentials: "same-origin",
    })
      .then((response) => {
        if (!response.ok) throw new Error(String(response.status));
        return response.json();
      })
      .then(expand)
      .catch((error) => {
        state.loading = null;
        throw error;
      });

    return state.loading;
  }

  // La pregunta a la IA es un POST de la página: lleva su token CSRF, el de
  // la etiqueta meta o, sin ella, el de la cookie.
  function headers() {
    const h = {
      "Content-Type": "application/json",
      Accept: "text/event-stream, application/json",
      "X-Requested-With": "XMLHttpRequest",
    };
    const meta = document.querySelector('meta[name="csrf-token"]');
    if (meta) h["X-CSRF-TOKEN"] = meta.content;
    else {
      const cookie = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/);
      if (cookie) h["X-XSRF-TOKEN"] = decodeURIComponent(cookie[1]);
    }
    return h;
  }

  /*
   * La memoria: lo abierto hace poco y lo fijado. Es un store y no estado del
   * diálogo porque el diálogo se vuelve a crear en cada cambio de página, y
   * porque un enlace de la página puede querer apuntar una visita sin abrir
   * la paleta: `$store.zygmaPalette.visit(id)`.
   *
   * Solo se guardan ids. Lo que se pinta sale del índice, así que algo que ya
   * no existe deja de aparecer sin que nadie lo limpie.
   */
  const memory = () => ({
    recent: [],
    pinned: [],
    // El índice ya se descargó. Vive aquí para que lo vean todas las piezas.
    ready: false,

    init() {
      this.reload();
    },
    // Se relee al abrir la paleta: otra pestaña pudo fijar o quitar algo.
    reload() {
      const C = configure();
      this.recent = ids(read(C.storage + ":recent", []));
      this.pinned = ids(read(C.storage + ":pinned", []));
    },
    entries(list, max) {
      if (!this.ready) return [];
      return list
        .map((id) => state.byId[id])
        .filter(Boolean)
        .slice(0, max);
    },
    isPinned(id) {
      return this.pinned.includes(id);
    },
    pin(id) {
      const was = this.pinned.includes(id);
      this.pinned = was
        ? this.pinned.filter((x) => x !== id)
        : [id, ...this.pinned];
      write(state.C.storage + ":pinned", this.pinned);
      return !was;
    },
    forget(id) {
      this.recent = this.recent.filter((x) => x !== id);
      write(state.C.storage + ":recent", this.recent);
    },
    // Lo que lleva `remember: false`, como una acción, no es un sitio al que
    // volver. Antes de que llegue el índice se guarda sin comprobar, y si el
    // id no existe nunca se pinta.
    visit(id) {
      const e = state.byId[id];
      if (e ? e.remember === false : this.ready) return;
      this.recent = [id, ...this.recent.filter((x) => x !== id)].slice(
        0,
        RECENT,
      );
      write(state.C.storage + ":recent", this.recent);
    },
  });

  const palette = () => {
    // Fuera del componente: Alpine envuelve su estado en un Proxy, y un
    // AbortController envuelto no se deja abortar.
    let memo = { key: null, groups: [] };
    let textAbort = null;
    let textTimer = null;
    let askAbort = null;
    let askTurn = 0;
    let announceTimer = null;

    return {
      opened: false,
      q: "",
      // La clave del alcance dentro del que se busca, o nada.
      scope: null,
      active: null,
      expanded: {},
      error: false,
      // Lo último que contestó el servidor por el texto, para qué consulta y
      // dentro de qué alcance.
      body: { q: "", scope: null, rows: [] },
      searching: false,
      // La respuesta de la IA: { q, status, text, sources, error }. Con ella
      // la paleta enseña la respuesta en vez de la lista.
      answer: null,
      announcement: "",

      init() {
        // Una página puede traer otra huella que la anterior.
        this.store.reload();
      },

      get store() {
        return this.$store.zygmaPalette;
      },
      get terms() {
        return norm(this.q).split(/\s+/).filter(Boolean);
      },
      get groups() {
        const key = JSON.stringify([
          this.q,
          this.scope,
          this.store.ready,
          this.searching,
          this.body.q,
          this.body.scope,
          this.body.rows.length,
          this.expanded,
          this.store.recent,
          this.store.pinned,
        ]);
        if (memo.key !== key) memo = { key, groups: this.compute() };
        return memo.groups;
      },
      get rows() {
        return this.groups.flatMap((g) => g.rows);
      },
      get activeRow() {
        return this.rows.find((r) => r.key === this.active) || null;
      },
      get scopeLabel() {
        return this.scope && this.store.ready
          ? state.scopes[this.scope]?.label || ""
          : "";
      },
      // Los grupos de resultados, sin lo reciente ni la fila de la IA.
      get found() {
        return this.groups.filter((g) => state.order.includes(g.key));
      },
      // Nada casa: ni en el índice ni, ya contestado, en el texto.
      get empty() {
        return (
          this.store.ready &&
          this.terms.length > 0 &&
          !this.searching &&
          !this.found.length
        );
      },
      get canAsk() {
        return (
          Boolean(state.C.ask) && norm(this.q.trim()).length >= state.C.min
        );
      },
      // La respuesta en trozos: texto y citas. Una cita `[n]` es un enlace
      // solo si `n` está entre las fuentes; si no, queda como texto. Nada de
      // lo que escribe el modelo se pinta como HTML.
      get segments() {
        if (!this.answer) return [];
        const text = this.answer.text;
        const out = [];
        const pattern = /\[(\d+)\]/g;
        let last = 0;
        let match;
        while ((match = pattern.exec(text))) {
          if (match.index > last)
            out.push({ k: out.length, text: text.slice(last, match.index) });
          const source = this.source(Number(match[1]));
          out.push(
            source
              ? {
                  k: out.length,
                  n: Number(match[1]),
                  url: source.url,
                  title: source.title,
                  id: source.id,
                }
              : { k: out.length, text: match[0] },
          );
          last = pattern.lastIndex;
        }
        if (last < text.length)
          out.push({ k: out.length, text: text.slice(last) });
        return out;
      },

      optionId(key) {
        return "zygma-palette-op-" + String(key).replace(/[^a-zA-Z0-9]+/g, "-");
      },
      labelId(key) {
        return "zygma-palette-g-" + String(key).replace(/[^a-zA-Z0-9]+/g, "-");
      },
      icon(name) {
        return state.icons[name] || "";
      },
      badge(name) {
        return state.badges[name] || "";
      },
      say(key, data = {}) {
        return fill(state.C.t[key], data);
      },
      count(n) {
        return this.say(n === 1 ? "count_one" : "count_many", { n });
      },
      source(n) {
        return this.answer?.sources.find((s) => Number(s.n) === n) || null;
      },
      // Sin alcance entra todo. Con él, solo lo que ese alcance cubre.
      inScope(id) {
        return !this.scope || Boolean(state.scopes[this.scope]?.ids.has(id));
      },

      /*
       * Qué casa, cuánto y en qué grupo. Primero el código exacto. Después el
       * título, según case entero, por su principio, por el principio de sus
       * palabras o por dentro. Después lo que solo casa por su contexto, y al
       * final lo que casa en el texto, que llega del servidor. Desempatan lo
       * fijado y lo visto hace poco. Todas las palabras tienen que casar, sin
       * mirar acentos ni mayúsculas.
       */
      compute() {
        if (!this.store.ready) return [];
        if (!this.terms.length) return this.idleGroups();

        const hits = this.hits();
        const body = this.bodyHits(hits);
        let groups = [];
        if (hits.length || body.length) groups = this.resultGroups(hits, body);
        // Mientras el servidor no conteste no se dice que no hay nada.
        else if (!this.searching) groups = this.similarGroups();

        return this.canAsk ? groups.concat(this.askGroup()) : groups;
      },
      score(e, terms) {
        const all = e.n + " " + e.nsub + " " + e.ncode;
        if (!terms.every((t) => all.includes(t))) return 0;
        const q = terms.join(" ");
        if (e.ncode && e.ncode === q) return EXACT;

        let quality = 0;
        if (e.n === q) quality = 90;
        else if (e.n.startsWith(q)) quality = 70;
        else if (terms.every((t) => (" " + e.n).includes(" " + t)))
          quality = 50;
        else if (terms.every((t) => e.n.includes(t))) quality = 30;

        let points = (quality ? (e.weight ?? WEIGHT) : CONTEXT) + quality;
        if (this.store.pinned.includes(e.id)) points += 9;
        if (this.store.recent.includes(e.id)) points += 6;
        return points;
      },
      hits() {
        const terms = this.terms;
        const hits = [];
        state.entries.forEach((e) => {
          if (!this.inScope(e.id)) return;
          const p = this.score(e, terms);
          if (p > 0) hits.push({ e, p });
        });
        return hits.sort((a, b) => b.p - a.p);
      },
      // Lo que devolvió el servidor para lo tecleado ahora y con el alcance
      // de ahora, sin lo que el índice ya encontró por su título.
      bodyHits(hits) {
        if (this.body.q !== this.q.trim() || this.body.scope !== this.scope)
          return [];
        const seen = new Set(hits.map((h) => h.e.id));
        return this.body.rows.filter((r) => !seen.has(r.id));
      },

      row(e, group, extra = {}) {
        return Object.assign(
          {
            key: group + "|" + e.id,
            group,
            kind: "entry",
            id: e.id,
            e,
            html: highlight(e, this.terms),
            whole: !this.terms.length,
            sub: e.subtitle,
            subHtml: "",
            nested: false,
            pinnable: e.remember !== false,
          },
          extra,
        );
      },
      // Un acierto del texto. El fragmento ya viene escapado y marcado por el
      // servidor; el título y el documento se escapan aquí.
      bodyRow(r) {
        const e = {
          id: r.id,
          group: r.group,
          title: String(r.title ?? ""),
          subtitle: String(r.document ?? ""),
          code: "",
          icon: "zygma:text",
          url: r.url,
        };
        const crumb =
          e.title === e.subtitle
            ? esc(e.subtitle)
            : esc(e.subtitle) +
              ' <span aria-hidden="true">›</span> ' +
              esc(e.title);
        return {
          key: r.group + "|body|" + r.id,
          group: r.group,
          kind: "body",
          id: r.id,
          e,
          html: crumb,
          whole: true,
          sub: "",
          subHtml: String(r.snippet ?? ""),
          nested: false,
          // Se puede fijar si el índice tiene una entrada que abra lo mismo.
          pinnable: Boolean(state.byId[r.id]),
        };
      },
      // La cuenta solo se enseña en un grupo de resultados: en lo reciente o
      // en las sugerencias no dice nada que no se vea.
      group(key, rows, total) {
        const known = state.groups[key];
        return {
          key,
          label: known?.label || state.C.t["group_" + key] || key,
          icon: known?.icon || "",
          total: total ?? rows.length,
          counted: state.order.includes(key),
          rows,
        };
      },
      // Cómo se nombra una fila en voz alta: con su código, si lo tiene.
      name(row) {
        return row.e.code ? row.e.code + " " + row.e.title : row.e.title;
      },

      // Sin nada tecleado: lo reciente, lo fijado y unas sugerencias. La
      // primera vez, solo las sugerencias. Dentro de un alcance todo se acota
      // a él, y las sugerencias son sus entradas de primer nivel.
      idleGroups() {
        const groups = [];
        const add = (key, list, max) => {
          const rows = this.store
            .entries(
              list.filter((id) => this.inScope(id)),
              max,
            )
            .map((e) => this.row(e, key));
          if (rows.length) groups.push(this.group(key, rows));
        };
        add("recent", this.store.recent, 5);
        add("pinned", this.store.pinned, 5);
        add(
          "suggestions",
          this.scope ? this.scopeIds() : state.suggestions,
          this.scope ? 6 : 4,
        );
        return groups;
      },
      scopeIds() {
        const inside = state.entries.filter((e) => this.inScope(e.id));
        const top = inside.filter((e) => !e.parent);
        return (top.length ? top : inside).map((e) => e.id);
      },

      // Cada entrada da ella y sus dos mejores hijas, anidadas. Detrás van
      // los aciertos del texto. El grupo con el mejor acierto va primero, y a
      // igualdad manda el orden de los grupos del índice.
      resultGroups(hits, body) {
        const groups = [];
        state.order.forEach((key) => {
          const own = hits.filter((h) => h.e.group === key);
          const texts = body.filter((r) => r.group === key);
          if (!own.length && !texts.length) return;

          const rows = [];
          const children = {};
          own
            .filter((h) => h.e.parent)
            .forEach((h) => {
              (children[h.e.parent] ||= []).length < 2 &&
                children[h.e.parent].push(h.e);
            });
          const placed = new Set();
          own.forEach((h) => {
            if (h.e.parent) {
              if (placed.has(h.e.id) || !children[h.e.parent].includes(h.e))
                return;
              // Una hija cuya madre también casó va debajo de ella.
              if (own.some((o) => o.e.id === h.e.parent)) return;
              placed.add(h.e.id);
              rows.push(this.row(h.e, key));
              return;
            }
            rows.push(this.row(h.e, key));
            (children[h.e.id] || []).forEach((child) => {
              placed.add(child.id);
              rows.push(this.row(child, key, { nested: true, sub: "" }));
            });
          });
          texts.forEach((r) => rows.push(this.bodyRow(r)));

          const visible = this.expanded[key] ? rows : rows.slice(0, PER_GROUP);
          if (visible.length < rows.length) {
            visible.push({
              key: key + "|more",
              group: key,
              kind: "more",
              id: "more",
              e: { icon: "zygma:chevron", title: "", code: "" },
              html: esc(this.say("show_all", { n: rows.length })),
              whole: true,
              sub: "",
              subHtml: "",
              nested: false,
              pinnable: false,
            });
          }
          groups.push(
            Object.assign(this.group(key, visible, rows.length), {
              best: own.length ? own[0].p : BODY,
            }),
          );
        });
        return groups.sort((a, b) => b.best - a.best);
      },

      // Nada casa: los tres títulos que más se parecen a lo tecleado. Lo que
      // lleva `fuzzy: false`, como un código, no se propone.
      similarGroups() {
        const q = norm(this.q).trim();
        const seen = new Set();
        const close = state.entries
          .filter(
            (e) =>
              e.fuzzy !== false && e.remember !== false && this.inScope(e.id),
          )
          .map((e) => ({
            e,
            s: Math.max(
              similarity(q, e.n),
              ...e.n.split(/\s+/).map((word) => similarity(q, word)),
            ),
          }))
          .filter((x) => x.s >= 0.5)
          .sort(
            (a, b) =>
              b.s - a.s || (b.e.weight ?? WEIGHT) - (a.e.weight ?? WEIGHT),
          )
          .filter((x) => !seen.has(x.e.n) && seen.add(x.e.n))
          .slice(0, 3);
        if (!close.length) return [];
        return [
          this.group(
            "similar",
            close.map((x) =>
              this.row(x.e, "similar", { html: esc(x.e.title), whole: true }),
            ),
          ),
        ];
      },

      // La fila que pregunta a la IA. Va siempre al final: Enter abre el
      // primer resultado, y solo cuando nada casa la pregunta es lo primero.
      askGroup() {
        const q = this.q.trim();
        return [
          this.group("ask", [
            {
              key: "ask",
              group: "ask",
              kind: "ask",
              id: "ask",
              e: { icon: "zygma:sparkles", title: q, code: "" },
              html: esc(this.say("ask_row", { q })),
              whole: true,
              sub: this.say("ask_sub"),
              subHtml: "",
              nested: false,
              pinnable: false,
            },
          ]),
        ];
      },

      /*
       * El teclado. El foco real no sale del campo: la fila activa viaja en
       * `aria-activedescendant`, y lo que cambia se anuncia en la región
       * `status`.
       */
      loadIndex() {
        this.error = false;
        load()
          .then(() => {
            this.store.ready = true;
            if (!this.activeRow) this.first();
          })
          .catch(() => {
            this.error = true;
          });
      },
      first() {
        const rows = this.rows;
        this.active = rows.length ? rows[0].key : null;
      },
      // Las flechas dan la vuelta: de la última fila se pasa a la primera.
      move(step) {
        const rows = this.rows;
        if (!rows.length) return;
        const i = rows.findIndex((r) => r.key === this.active);
        this.active = rows[(i + step + rows.length) % rows.length].key;
        this.$nextTick(() =>
          document
            .getElementById(this.optionId(this.active))
            ?.scrollIntoView({ block: "nearest" }),
        );
      },
      onInput() {
        this.dropAnswer();
        this.expanded = {};
        this.first();
        this.searchText();
        this.announceResults();
      },
      announce(text) {
        clearTimeout(announceTimer);
        this.announcement = "";
        announceTimer = setTimeout(() => (this.announcement = text), 60);
      },
      announceResults() {
        clearTimeout(announceTimer);
        announceTimer = setTimeout(() => {
          if (!this.terms.length || this.searching) {
            this.announcement = "";
            return;
          }
          const groups = this.found;
          const n = groups.reduce((sum, g) => sum + g.total, 0);
          const key =
            n === 0
              ? "announce_none"
              : n === 1
                ? "announce_one"
                : groups.length === 1
                  ? "announce_one_group"
                  : "announce_results";
          this.announcement = this.say(key, {
            n,
            g: groups.length,
            q: this.q.trim(),
          });
        }, 400);
      },
      // Ctrl K o Cmd K desde cualquier sitio, y la barra fuera de un campo.
      shortcut(event) {
        const cmd = event.ctrlKey || event.metaKey;
        if (
          cmd &&
          !event.shiftKey &&
          !event.altKey &&
          String(event.key).toLowerCase() === "k"
        ) {
          event.preventDefault();
          this.$root.open ? this.close() : this.open();
        } else if (
          event.key === "/" &&
          !cmd &&
          !event.altKey &&
          !event.target.closest?.("input, textarea, select, [contenteditable]")
        ) {
          event.preventDefault();
          this.open();
        }
      },
      onKey(event) {
        if (event.isComposing) return;
        if (event.key === "ArrowDown" || event.key === "ArrowUp") {
          event.preventDefault();
          this.move(event.key === "ArrowDown" ? 1 : -1);
        } else if (event.key === "Enter") {
          event.preventDefault();
          const row = this.activeRow;
          if (!row || this.answer) return;
          event.shiftKey ? this.togglePin(row) : this.choose(row);
        } else if (event.key === "Backspace" && this.q === "" && this.scope) {
          event.preventDefault();
          this.clearScope();
        } else if (event.key === "Delete" && this.q === "") {
          const row = this.activeRow;
          if (row && row.group === "recent") {
            event.preventDefault();
            this.forget(row);
          }
        }
      },
      // Con `scope` en el detalle abre buscando solo dentro de él, y lo
      // tecleado antes se borra: era de otra búsqueda. Sin él, la paleta
      // vuelve como se dejó, con el alcance que tuviera.
      open(detail = {}) {
        if ("scope" in detail) {
          this.scope = detail.scope || null;
          this.q = "";
          this.dropAnswer();
          this.searchText();
        }
        this.store.reload();
        this.loadIndex();
        if (!this.$root.open) this.$root.showModal();
        this.opened = true;
        this.first();
        this.$nextTick(() => {
          this.$refs.field.focus();
          this.$refs.field.select();
        });
      },
      close() {
        if (this.$root.open) this.$root.close();
        this.onClose();
      },
      // Al cerrar, una respuesta a medias se cancela: nadie la está leyendo.
      onClose() {
        this.opened = false;
        if (this.answer && this.answer.status !== "done") this.dropAnswer();
      },
      clearScope() {
        this.scope = null;
        this.first();
        this.searchText();
        this.announceResults();
      },
      // Un clic con Ctrl, Cmd o Mayús es del navegador: abre el enlace en otra
      // pestaña o ventana, y la paleta se queda donde estaba.
      onClick(event, row) {
        if (row.e.url && (event.ctrlKey || event.metaKey || event.shiftKey)) {
          this.store.visit(row.id);
          return;
        }
        event.preventDefault();
        this.choose(row);
      },
      choose(row) {
        if (row.kind === "ask") {
          this.ask();
          return;
        }
        if (row.kind === "more") {
          const before =
            this.groups.find((g) => g.key === row.group).rows.length - 1;
          this.expanded = Object.assign({}, this.expanded, {
            [row.group]: true,
          });
          const rows = this.groups.find((g) => g.key === row.group).rows;
          this.active = (rows[before] || rows[rows.length - 1]).key;
          return;
        }
        this.store.visit(row.id);
        this.close();
        this.q = "";
        // Sin nada tecleado ya no hay pregunta al servidor que esperar.
        this.searchText();
        this.first();
        // Una entrada sin URL avisa a la página, que es quien sabe hacerla.
        if (row.e.event) window.dispatchEvent(new CustomEvent(row.e.event));
        if (row.e.url) window.location.assign(row.e.url);
      },
      togglePin(row) {
        if (!row.pinnable) return;
        const pinned = this.store.pin(row.id);
        this.announce(
          this.say(pinned ? "announce_pinned" : "announce_unpinned", {
            title: this.name(row),
          }),
        );
        if (!this.activeRow) this.first();
      },
      forget(row) {
        const i = this.rows.findIndex((r) => r.key === row.key);
        this.store.forget(row.id);
        this.announce(
          this.say("announce_forgotten", { title: this.name(row) }),
        );
        const left = this.rows;
        this.active = left.length
          ? left[Math.min(i, left.length - 1)].key
          : null;
      },

      /*
       * El texto completo, que busca el servidor. El índice contesta al
       * instante; lo escrito dentro de los documentos no viaja al navegador y
       * se pregunta cuando la persona deja de teclear un momento.
       */
      searchText() {
        clearTimeout(textTimer);
        if (textAbort) textAbort.abort();
        const q = this.q.trim();
        if (!state.C.text || norm(q).length < state.C.min) {
          this.searching = false;
          return;
        }
        this.searching = true;
        const scope = this.scope;
        textTimer = setTimeout(() => this.fetchText(q, scope), WAIT);
      },
      async fetchText(q, scope) {
        textAbort = new AbortController();
        let rows = [];
        try {
          const query = new URLSearchParams({ q });
          if (scope) query.set("scope", scope);
          const response = await fetch(state.C.text + "?" + query.toString(), {
            headers: { Accept: "application/json" },
            credentials: "same-origin",
            signal: textAbort.signal,
          });
          if (response.ok) rows = (await response.json()).results || [];
        } catch (error) {
          // Una pregunta abortada ya tiene sucesora, que es la que cuenta.
          if (error.name === "AbortError") return;
        }
        // La persona siguió tecleando, o cambió de alcance, mientras el
        // servidor contestaba.
        if (this.q.trim() !== q || this.scope !== scope) return;
        this.body = { q, scope, rows: Array.isArray(rows) ? rows : [] };
        this.searching = false;
        if (!this.activeRow) this.first();
        this.announceResults();
      },

      /*
       * La pregunta a la IA. El contrato es del paquete y no de un SDK:
       * `POST {ask}` con `{q, scope}`, y la respuesta es un `text/event-stream`
       * con los eventos `sources`, `delta`, `done` y `error`, o un JSON
       * `{text, sources}`. Las fuentes llegan primero y salen de la búsqueda
       * de la aplicación, no del modelo.
       */
      ask() {
        const q = this.q.trim();
        if (!q || !state.C.ask) return;
        if (askAbort) askAbort.abort();
        askAbort = new AbortController();
        const turn = ++askTurn;
        this.answer = {
          q,
          status: "loading",
          text: "",
          sources: [],
          error: "",
        };
        this.announce(this.say("announce_asking"));
        this.request(q, this.scope, turn, askAbort.signal);
      },
      async request(q, scope, turn, signal) {
        try {
          const response = await fetch(state.C.ask, {
            method: "POST",
            credentials: "same-origin",
            headers: headers(),
            body: JSON.stringify({ q, scope }),
            signal,
          });
          if (turn !== askTurn) return;
          if (!response.ok) {
            this.fail(turn, response.status === 429 ? "limit" : "unavailable");
            return;
          }
          const type = response.headers.get("Content-Type") || "";
          if (type.includes("text/event-stream") && response.body) {
            await this.stream(response.body, turn);
            return;
          }
          const data = await response.json();
          if (turn !== askTurn) return;
          if (data.error) {
            this.fail(turn, data.error.code || data.error);
            return;
          }
          this.answer.sources = Array.isArray(data.sources) ? data.sources : [];
          this.answer.text = String(data.text ?? "");
          this.finish(turn);
        } catch (error) {
          if (error.name !== "AbortError") this.fail(turn, "unavailable");
        }
      },
      async stream(body, turn) {
        const reader = body.getReader();
        const decoder = new TextDecoder();
        let buffer = "";
        for (;;) {
          const { value, done } = await reader.read();
          if (done) break;
          buffer += decoder
            .decode(value, { stream: true })
            .replace(/\r\n?/g, "\n");
          let cut;
          while ((cut = buffer.indexOf("\n\n")) !== -1) {
            const chunk = buffer.slice(0, cut);
            buffer = buffer.slice(cut + 2);
            if (turn !== askTurn) return;
            this.onEvent(chunk, turn);
          }
        }
        // Un flujo que se corta sin `done` cuenta como terminado.
        if (
          turn === askTurn &&
          this.answer &&
          ["loading", "streaming"].includes(this.answer.status)
        ) {
          this.finish(turn);
        }
      },
      onEvent(chunk, turn) {
        let name = "message";
        let data = "";
        chunk.split("\n").forEach((line) => {
          if (line.startsWith("event:")) name = line.slice(6).trim();
          else if (line.startsWith("data:"))
            data += (data ? "\n" : "") + line.slice(5).replace(/^ /, "");
        });
        let payload = null;
        try {
          payload = data ? JSON.parse(data) : null;
        } catch (e) {
          return;
        }
        if (name === "sources")
          this.answer.sources = Array.isArray(payload) ? payload : [];
        else if (name === "delta") {
          this.answer.status = "streaming";
          this.answer.text += String(payload?.text ?? "");
        } else if (name === "done") this.finish(turn);
        else if (name === "error") this.fail(turn, payload?.code);
      },
      // Se anuncia al terminar, no con cada trozo: un lector de pantalla que
      // repite la respuesta palabra por palabra no deja oír nada.
      finish(turn) {
        // Un `done` detrás de un `error` no lo tapa.
        if (turn !== askTurn || !this.answer || this.answer.status === "error") return;
        this.answer.status = "done";
        this.announce(
          this.say("announce_answer", { n: this.answer.sources.length }),
        );
      },
      fail(turn, code) {
        if (turn !== askTurn || !this.answer) return;
        const known = ["no_sources", "limit", "unavailable"].includes(code)
          ? code
          : "unavailable";
        this.answer.status = "error";
        this.answer.error = this.say("ask_" + known);
        this.announce(this.answer.error);
      },
      // Teclear, volver o cerrar con una respuesta a medias la cancela.
      dropAnswer() {
        askTurn++;
        if (askAbort) askAbort.abort();
        askAbort = null;
        this.answer = null;
      },
      backToList() {
        this.dropAnswer();
        this.first();
        this.$nextTick(() => this.$refs.field.focus());
      },
    };
  };

  function register(Alpine) {
    if (Alpine.__zygmaPalette) return;
    Alpine.__zygmaPalette = true;
    Alpine.store("zygmaPalette", memory());
    Alpine.data("zygmaPalette", palette);
  }

  // Alpine puede estar ya arrancado (wire:navigate) o arrancar después.
  if (window.Alpine) register(window.Alpine);
  else document.addEventListener("alpine:init", () => register(window.Alpine));
})();
