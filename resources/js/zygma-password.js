/*
 * La contraseña de <x-zygma-input type="password"> cuando lleva `generate` o
 * `copy`: escribir una al azar y copiar lo escrito.
 *
 * Sin esos dos props el campo no carga este archivo: ver lo escrito y el
 * aviso de Bloq Mayús caben en dos booleanos y viven en la vista.
 *
 * El valor es del control, no de aquí: el `wire:model` o el `x-model` van en
 * el `<input>`, así que generar escribe en él y avisa con los eventos que
 * esos enlaces escuchan. Guardar una copia aquí serían dos verdades.
 */
(function () {
  // Sin los que se confunden al dictarlos o al copiarlos a mano: ni 0 ni O,
  // ni 1 ni l ni I. Una clase por renglón, porque una contraseña generada
  // lleva al menos uno de cada una y así pasa las reglas de siempre
  // (mayúsculas, minúsculas, números y símbolos).
  const CLASES = [
    "abcdefghijkmnopqrstuvwxyz",
    "ABCDEFGHJKLMNPQRSTUVWXYZ",
    "23456789",
    "!@#%&*?+-=",
  ];

  /**
   * Un entero al azar en [0, n). Con `crypto` y sin sesgo: `x % n` a secas
   * favorece a los primeros cuando n no divide a 2^32, así que lo que cae en
   * el sobrante se vuelve a tirar.
   */
  const azar = (n) => {
    const tope = Math.floor(0x100000000 / n) * n;
    const dado = new Uint32Array(1);
    do crypto.getRandomValues(dado);
    while (dado[0] >= tope);
    return dado[0] % n;
  };

  const una = (letras) => letras[azar(letras.length)];

  /** Una contraseña de `largo` caracteres, con uno de cada clase al menos. */
  const crear = (largo) => {
    const todas = CLASES.join("");
    const letras = CLASES.map(una);
    while (letras.length < largo) letras.push(una(todas));

    // Barajada (Fisher-Yates): sin esto las cuatro primeras dirían siempre
    // minúscula, mayúscula, número y símbolo, en ese orden.
    for (let i = letras.length - 1; i > 0; i--) {
      const j = azar(i + 1);
      [letras[i], letras[j]] = [letras[j], letras[i]];
    }
    return letras.join("");
  };

  /**
   * `navigator.clipboard` solo existe en un contexto seguro: en un http que
   * no sea localhost —un entorno de desarrollo con su dominio— no está. Ahí
   * se copia a la antigua, desde un área de texto que no se ve. Del propio
   * campo no se puede: el navegador no copia de un `type="password"`.
   */
  const copiar = async (texto) => {
    if (navigator.clipboard && window.isSecureContext) {
      await navigator.clipboard.writeText(texto);
      return;
    }
    const area = document.createElement("textarea");
    area.value = texto;
    area.setAttribute("readonly", "");
    area.style.cssText = "position:fixed;top:0;left:0;opacity:0";
    // Dentro de un `<dialog>` modal lo de fuera está inerte y no se puede
    // seleccionar: el área va junto a lo que tiene el foco.
    (document.activeElement?.closest("dialog") ?? document.body).append(area);
    area.select();
    const hecho = document.execCommand("copy");
    area.remove();
    if (!hecho) throw new Error("copy");
  };

  function register(Alpine) {
    if (Alpine.__zygmaClave) return;
    Alpine.__zygmaClave = true;

    Alpine.data("zygmaClave", (cfg) => ({
      ver: false,
      mayus: false,
      // Lo que dice la burbuja: «Copiado», «Contraseña generada». Vacío no
      // se pinta.
      aviso: "",
      copiado: false,
      reloj: null,

      generar() {
        const campo = this.$refs.clave;
        campo.value = crear(Math.min(Math.max(cfg.largo, 8), 64));

        // `input` es el del enlace de siempre; `change` y `blur`, los de
        // `wire:model.change` y `.blur`, que no oyen el primero.
        campo.dispatchEvent(new Event("input", { bubbles: true }));
        campo.dispatchEvent(new Event("change", { bubbles: true }));
        campo.dispatchEvent(new Event("blur"));

        // A la vista: una contraseña que nadie escribió hay que poder leerla.
        this.ver = true;
        this.copiado = false;
        this.avisar(cfg.generada);
      },

      async copiar() {
        const texto = this.$refs.clave.value;
        if (texto === "") return;

        try {
          await copiar(texto);
          this.copiado = true;
          this.avisar(cfg.copiado);
        } catch (e) {
          this.avisar(cfg.fallo);
        }
      },

      avisar(texto) {
        this.aviso = texto;
        clearTimeout(this.reloj);
        this.reloj = setTimeout(() => {
          this.aviso = "";
          this.copiado = false;
        }, 1600);
      },
    }));
  }

  if (window.Alpine) register(window.Alpine);
  else document.addEventListener("alpine:init", () => register(window.Alpine));
})();
