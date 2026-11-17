/*
 * El cerebro de <x-zygma-color>: un color en hexadecimal, escrito, tomado del
 * selector del sistema o elegido de unos sugeridos.
 *
 * El selector es el `<input type="color">` del navegador: elegir cualquier
 * color ya lo resuelve el sistema operativo, con su cuentagotas incluido, y
 * un paquete que pinta su propia rueda de color carga con algo que nadie le
 * pidió. Lo que pone este archivo es lo que el nativo no hace: aceptar lo
 * que se escribe a mano y dejarlo siempre en la misma forma.
 */
(function () {
  /** «#ABC», «abc» o «#aabbcc» → «#aabbcc». Lo que no es un color → null. */
  const normalize = (raw) => {
    let hex = String(raw ?? "")
      .trim()
      .replace(/^#/, "")
      .toLowerCase();
    if (/^[0-9a-f]{3}$/.test(hex)) hex = hex.replace(/./g, (c) => c + c);
    return /^[0-9a-f]{6}$/.test(hex) ? `#${hex}` : null;
  };

  function register(Alpine) {
    if (Alpine.__zygmaColor) return;
    Alpine.__zygmaColor = true;

    Alpine.data("zygmaColor", () => ({
      model: null,
      text: "",

      init() {
        this.text = this.model ?? "";
        this.$watch("model", (v) => {
          if (normalize(this.text) !== (v ?? null)) this.text = v ?? "";
        });
      },

      /** El color que se pinta en la muestra: el del dato, nunca a medias. */
      get swatch() {
        return normalize(this.model);
      },

      /** Mientras se escribe, sube en cuanto lo escrito ya es un color. */
      typed() {
        if (this.text.trim() === "") {
          this.model = null;
          return;
        }
        const hex = normalize(this.text);
        if (hex) this.model = hex;
      },

      /**
       * Al salir se queda la forma larga, o vuelve a lo último válido. Y se
       * reemite `blur` en el elemento del enlace, donde Livewire escucha su
       * `wire:model.live.blur`: el del campo no burbujea.
       */
      commit() {
        this.text = this.model ?? "";
        this.$root.dispatchEvent(new Event("blur"));
      },

      pick(hex) {
        this.model = normalize(hex);
        this.text = this.model ?? "";
      },

      isChosen(hex) {
        return normalize(hex) === this.swatch;
      },
    }));
  }

  if (window.Alpine) register(window.Alpine);
  else document.addEventListener("alpine:init", () => register(window.Alpine));
})();
