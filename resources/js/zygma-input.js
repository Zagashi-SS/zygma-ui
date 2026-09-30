/*
 * El modo dinero de <x-zygma-input>.
 *
 * El campo enseña «1,250.50» y lo que viaja al servidor son 125050: un entero
 * de centavos, que es como se guarda el dinero. Sin esto, cada formulario
 * repite `(int) round((float) $x * 100)` — en la app de origen son 48 sitios— y cada
 * repetición es una ocasión de olvidar el `round` y perder un centavo.
 *
 * NINGUNA conversión pasa por un flotante. `parseFloat('0.29') * 100` da
 * 28.999999999999996, y truncar eso son 28 centavos: uno menos. Le pasa a
 * 18351 de las primeras 200000 cantidades, o sea a una de cada once. Un
 * `Math.round` tapa el síntoma, pero hay que acordarse SIEMPRE. Aquí se parte
 * la cadena por el punto, se rellenan los decimales y se pegan: aritmética de
 * enteros de principio a fin, sin nada que recordar.
 *
 * Va inline en el componente con `@once`, autocontenido: cada aplicación que
 * instale el paquete lo tiene sin tocar su Vite.
 */
(function () {
  /**
   * «1,250.5» → 125050. Devuelve un entero, siempre.
   */
  function aCentavos(texto, decimales = 2) {
    const limpio = String(texto ?? '').replace(/[^0-9.-]/g, '');

    if (limpio === '' || limpio === '-' || limpio === '.') return 0;

    const negativo = limpio.startsWith('-');
    const sinSigno = limpio.replace(/-/g, '');
    // Si alguien teclea dos puntos, manda el primero: el resto son dígitos.
    const corte = sinSigno.indexOf('.');
    const entera = (corte === -1 ? sinSigno : sinSigno.slice(0, corte)) || '0';
    const resto = corte === -1 ? '' : sinSigno.slice(corte + 1).replace(/\./g, '');

    // Rellenar por la derecha y recortar: '5' con dos decimales es 50, no 05.
    const fraccion = (resto + '0'.repeat(decimales)).slice(0, decimales);
    const centavos = Number(entera + fraccion);

    return negativo ? -centavos : centavos;
  }

  /**
   * 125050 → «1,250.50». Sin flotantes tampoco aquí.
   */
  function aTexto(centavos, decimales = 2) {
    const n = Math.trunc(Number(centavos) || 0);
    const negativo = n < 0;
    const digitos = String(Math.abs(n)).padStart(decimales + 1, '0');
    const corte = digitos.length - decimales;
    const entera = digitos.slice(0, corte).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    const fraccion = decimales ? '.' + digitos.slice(corte) : '';

    return (negativo ? '-' : '') + entera + fraccion;
  }

  /** Lo que se deja teclear: dígitos, un punto y un menos al principio. */
  function mientrasEscribe(texto, decimales) {
    const negativo = String(texto).trimStart().startsWith('-');
    let limpio = String(texto).replace(/[^0-9.]/g, '');
    const corte = limpio.indexOf('.');
    let entera = corte === -1 ? limpio : limpio.slice(0, corte);
    let fraccion = corte === -1 ? null : limpio.slice(corte + 1).replace(/\./g, '').slice(0, decimales);

    entera = entera.replace(/\B(?=(\d{3})+(?!\d))/g, ',');

    return (negativo ? '-' : '') + entera + (fraccion === null ? '' : '.' + fraccion);
  }

  /** Cuántos caracteres que cuentan hay antes del cursor, ignorando comas. */
  function significativosAntes(texto, pos) {
    return texto.slice(0, pos).replace(/[^0-9.-]/g, '').length;
  }

  function posicionTras(texto, cuantos) {
    if (cuantos === 0) return 0;

    let vistos = 0;

    for (let i = 0; i < texto.length; i++) {
      if (/[0-9.-]/.test(texto[i])) vistos++;
      if (vistos >= cuantos) return i + 1;
    }

    return texto.length;
  }

  function register(Alpine) {
    if (Alpine.__zygmaMoney) return;
    Alpine.__zygmaMoney = true;

    Alpine.data('zygmaMoney', ({ decimales = 2 } = {}) => ({
      /** Lo que viaja al servidor: un entero de centavos. */
      centavos: 0,
      /** Lo que se ve y se teclea. */
      texto: '',
      escribiendo: false,

      init() {
        this.texto = aTexto(this.centavos, decimales);

        // El servidor también cambia el valor —una sugerencia de pago, un
        // cálculo—. Mientras no se esté tecleando, el campo lo refleja.
        this.$watch('centavos', (v) => {
          if (! this.escribiendo) this.texto = aTexto(v, decimales);
        });
      },

      alEntrar() {
        this.escribiendo = true;
        // Sin separadores y sin ceros de relleno: lo que se edita es el número.
        this.texto = this.centavos === 0 ? '' : aTexto(this.centavos, decimales).replace(/,/g, '');
      },

      alEscribir() {
        const campo = this.$refs.campo;
        const antes = significativosAntes(this.texto, campo.selectionStart);

        this.texto = mientrasEscribe(this.texto, decimales);
        this.centavos = aCentavos(this.texto, decimales);

        // El cursor se cuenta por caracteres que cuentan, no por posición: al
        // meter una coma de millares el texto crece y el cursor se iría al
        // final en mitad de la palabra.
        const destino = posicionTras(this.texto, antes);
        this.$nextTick(() => campo.setSelectionRange(destino, destino));
      },

      alSalir() {
        this.escribiendo = false;
        this.centavos = aCentavos(this.texto, decimales);
        this.texto = aTexto(this.centavos, decimales);
      },
    }));
  }

  // Se exponen para quien tenga que formatear un total con la misma regla, y
  // para poder comprobarlas fuera del navegador.
  window.zygmaMoney = { aCentavos, aTexto };

  // Alpine puede estar ya arrancado (wire:navigate) o arrancar después.
  if (window.Alpine) register(window.Alpine);
  else document.addEventListener('alpine:init', () => register(window.Alpine));
})();
