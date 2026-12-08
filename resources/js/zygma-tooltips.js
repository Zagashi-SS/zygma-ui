/*
 * El tooltip de `data-tooltip` (DUI-85): una sola burbuja para toda la
 * página, la de `<x-zygma-tooltips>`, que es un `popover="manual"` y vive en
 * la capa superior, así que ningún ancestro con `overflow` la recorta.
 *
 * El contrato es el que ya usaba la app de origen: `data-tooltip="…"` en cualquier
 * elemento, y `data-tooltip-position="left"` para ponerla al costado. Lo
 * que suma:
 *
 *   - Se abre también con el foco del teclado, no solo con el puntero.
 *   - Escape la cierra sin mover el puntero ni el foco, y el puntero puede
 *     pasar sobre ella sin que desaparezca (WCAG 1.4.13).
 *   - Con `data-tooltip-toggle` un clic o un toque la deja abierta, que es
 *     como se lee en un celular: es el «?» de `<x-zygma-tooltip>`.
 *   - Antes de cualquier gesto, cada elemento sin nombre toma el texto como
 *     `aria-label`, y uno con nombre distinto, como `aria-description`. Lo
 *     que el autor puso gana. Un lector en modo exploración no espera al
 *     puntero.
 *
 * Livewire puede cambiar el texto o quitarlo sin que el puntero se mueva: la
 * burbuja se actualiza o se cierra, y los atributos del lector también.
 */
(() => {
    if (window.zygmaTooltips) return;

    const burbuja = () => document.getElementById("zygma-tooltip");
    const abierta = (t) => t.matches(":popover-open");
    const limpio = (s) => (s ?? "").replace(/\s+/g, " ").trim();
    const nombre = (el) => limpio(el.getAttribute("aria-label") ?? el.textContent);

    let ancla = null;
    let fijada = false;

    // ── El lector ─────────────────────────────────────────────────────────
    // Los atributos que pone el script llevan su marca, para cambiarlos o
    // quitarlos con el texto sin tocar los que escribió el autor.
    const cablear = (el) => {
        const texto = limpio(el.getAttribute("data-tooltip"));
        const propio = el.getAttribute("data-tooltip-aria");

        if (propio) {
            el.removeAttribute(propio);
            el.removeAttribute("data-tooltip-aria");
        }
        if (!texto) return;

        if (!nombre(el) && !el.hasAttribute("aria-labelledby")) {
            el.setAttribute("aria-label", texto);
            el.setAttribute("data-tooltip-aria", "aria-label");
        } else if (nombre(el) !== texto && !el.hasAttribute("aria-describedby") && !el.hasAttribute("aria-description")) {
            el.setAttribute("aria-description", texto);
            el.setAttribute("data-tooltip-aria", "aria-description");
        }
    };

    const recorrer = (raiz) => {
        if (raiz.nodeType !== 1) return;
        if (raiz.hasAttribute("data-tooltip")) cablear(raiz);
        raiz.querySelectorAll("[data-tooltip]").forEach(cablear);
    };

    // ── La burbuja ────────────────────────────────────────────────────────
    const colocar = (el) => {
        const t = burbuja();
        const a = el.getBoundingClientRect();
        const s = t.getBoundingClientRect();
        const hueco = 6;
        const izquierda = el.getAttribute("data-tooltip-position") === "left";

        let x = izquierda ? a.left - s.width - hueco : a.left + (a.width - s.width) / 2;
        let y = izquierda ? a.top + (a.height - s.height) / 2 : a.top - s.height - hueco;

        // Si no cabe arriba, va abajo; y nunca se sale de los costados.
        if (!izquierda && y < hueco) y = a.bottom + hueco;
        x = Math.min(Math.max(hueco, x), window.innerWidth - s.width - hueco);

        t.style.left = `${x}px`;
        t.style.top = `${y}px`;
    };

    const vigia = new MutationObserver(() => {
        const texto = limpio(ancla?.getAttribute("data-tooltip"));
        if (!texto) return cerrar();
        burbuja().textContent = texto;
        colocar(ancla);
    });

    const abrir = (el, fijar = false) => {
        const t = burbuja();
        const texto = limpio(el.getAttribute("data-tooltip"));
        if (!t || !texto) return;

        vigia.disconnect();
        ancla = el;
        fijada = fijar;
        t.textContent = texto;
        if (!abierta(t)) t.showPopover();
        colocar(el);
        t.classList.add("is-visible");
        if (el.hasAttribute("data-tooltip-toggle")) el.setAttribute("aria-expanded", "true");
        vigia.observe(el, { attributes: true, attributeFilter: ["data-tooltip"] });
    };

    const cerrar = () => {
        const t = burbuja();
        vigia.disconnect();
        if (ancla?.hasAttribute("data-tooltip-toggle")) ancla.setAttribute("aria-expanded", "false");
        ancla = null;
        fijada = false;
        if (t && abierta(t)) {
            t.classList.remove("is-visible");
            t.hidePopover();
        }
    };

    // ── Los gestos ────────────────────────────────────────────────────────
    document.addEventListener("mouseover", (e) => {
        const el = e.target.closest?.("[data-tooltip]");
        if (el && el !== ancla && !fijada) abrir(el);
    });

    // Se cierra al salir del ancla, salvo hacia la burbuja, y al salir de la
    // burbuja, salvo hacia el ancla. Fijada, solo la cierra un gesto.
    document.addEventListener("mouseout", (e) => {
        if (!ancla || fijada) return;
        const destino = e.relatedTarget;
        if (ancla.contains(destino) || burbuja()?.contains(destino)) return;
        if (ancla.contains(e.target) || burbuja()?.contains(e.target)) cerrar();
    });

    document.addEventListener("focusin", (e) => {
        const el = e.target.closest?.("[data-tooltip]");
        if (el && el.matches(":focus-visible") && el !== ancla) abrir(el);
    });

    document.addEventListener("focusout", (e) => {
        if (ancla && ancla.contains(e.target) && !ancla.contains(e.relatedTarget)) cerrar();
    });

    // El «?» se fija con un clic o un toque, y otro lo suelta. Cualquier otro
    // clic la cierra, como hacía la de la app de origen.
    document.addEventListener("click", (e) => {
        const el = e.target.closest?.("[data-tooltip-toggle]");
        if (el) {
            if (ancla === el && fijada) cerrar();
            else abrir(el, true);
            return;
        }
        if (!burbuja()?.contains(e.target)) cerrar();
    });

    // En captura y cortando el evento: el primer Escape es de la burbuja, y
    // no debe cerrar también el diálogo en el que vive.
    document.addEventListener(
        "keydown",
        (e) => {
            if (e.key !== "Escape" || !ancla) return;
            e.preventDefault();
            e.stopPropagation();
            cerrar();
        },
        true,
    );

    // Al desplazar, sigue a su ancla. Cerrarla aquí se llevaba la que acaba
    // de abrir el foco: con Tab hacia un elemento fuera de la vista, el
    // navegador desplaza la página justo después del `focusin`. Si el puntero
    // se queda fuera del ancla, el `mouseout` la cierra.
    window.addEventListener("scroll", () => ancla && colocar(ancla), true);
    window.addEventListener("resize", () => ancla && colocar(ancla));
    document.addEventListener("livewire:navigate", cerrar);

    // Lo que Livewire pinte después también se cablea.
    new MutationObserver((cambios) => {
        for (const c of cambios) {
            if (c.type === "attributes") cablear(c.target);
            else c.addedNodes.forEach(recorrer);
        }
    }).observe(document.documentElement, { subtree: true, childList: true, attributes: true, attributeFilter: ["data-tooltip"] });

    const arrancar = () => recorrer(document.body);
    if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", arrancar);
    else arrancar();

    window.zygmaTooltips = { abrir, cerrar, recorrer };
})();
