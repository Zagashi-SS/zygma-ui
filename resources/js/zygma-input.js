/*
 * Los modos de <x-zygma-input> en que lo que viaja no es lo que se ve: dinero,
 * número (<x-zygma-number>) y teléfono (<x-zygma-phone>).
 *
 * El modo dinero:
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

  /**
   * El número de <x-zygma-number>, con la misma regla: la cadena se parte por
   * el punto y no pasa por una multiplicación. «1,250.5» → 1250.5; vacío,
   * null. Con 0 decimales, la parte de después del punto se tira.
   */
  function aNumero(texto, decimales = 0) {
    const limpio = String(texto ?? '').replace(/[^0-9.-]/g, '');

    if (limpio === '' || limpio === '-' || limpio === '.' || limpio === '-.') return null;

    const negativo = limpio.startsWith('-');
    const sinSigno = limpio.replace(/-/g, '');
    const corte = sinSigno.indexOf('.');
    const entera = (corte === -1 ? sinSigno : sinSigno.slice(0, corte)) || '0';
    const fraccion = corte === -1 ? '' : sinSigno.slice(corte + 1).replace(/\./g, '').slice(0, decimales);
    const numero = Number(entera + (fraccion ? '.' + fraccion : ''));

    return negativo ? -numero : numero;
  }

  /** 1250.5 → «1,250.50» con dos decimales; null o vacío, cadena vacía. */
  function formatoNumero(valor, decimales = 0) {
    if (valor === null || valor === undefined || valor === '') return '';

    const n = Number(valor);
    if (! Number.isFinite(n)) return '';

    const [entera, fraccion] = Math.abs(n).toFixed(decimales).split('.');

    return (n < 0 ? '-' : '') + entera.replace(/\B(?=(\d{3})+(?!\d))/g, ',') + (fraccion ? '.' + fraccion : '');
  }

  /** Lo que se deja teclear en un número: sin punto si es entero, sin menos si no admite negativos. */
  function mientrasEscribeNumero(texto, decimales, conSigno) {
    const negativo = conSigno && String(texto).trimStart().startsWith('-');
    const limpio = String(texto).replace(decimales > 0 ? /[^0-9.]/g : /[^0-9]/g, '');
    const corte = limpio.indexOf('.');
    const entera = (corte === -1 ? limpio : limpio.slice(0, corte)).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    const fraccion = corte === -1 ? null : limpio.slice(corte + 1).replace(/\./g, '').slice(0, decimales);

    return (negativo ? '-' : '') + entera + (fraccion === null ? '' : '.' + fraccion);
  }

  /** «(55) 1234» con la máscara «(##) ####-####»: los dígitos en sus huecos, sin separadores de más al final. */
  function enmascarar(digitos, mascara) {
    let salida = '';
    let i = 0;

    for (const c of mascara) {
      if (i >= digitos.length) break;
      salida += c === '#' ? digitos[i++] : c;
    }

    return salida;
  }

  /** Cuántos caracteres que cuentan hay antes del cursor, ignorando comas. */
  function significativosAntes(texto, pos) {
    return texto.slice(0, pos).replace(/[^0-9.-]/g, '').length;
  }

  function posicionTras(texto, cuantos, cuenta = /[0-9.-]/) {
    if (cuantos === 0) return 0;

    let vistos = 0;

    for (let i = 0; i < texto.length; i++) {
      if (cuenta.test(texto[i])) vistos++;
      if (vistos >= cuantos) return i + 1;
    }

    return texto.length;
  }

  function register(Alpine) {
    if (Alpine.__zygmaMoney) return;
    Alpine.__zygmaMoney = true;

    /*
     * El número: entero o con decimales. Lo que viaja es un número o null,
     * nunca la cadena con comas. `min` y `max` recortan al salir, no a media
     * escritura: teclear «1» camino de «15» no puede saltar al mínimo.
     */
    Alpine.data('zygmaNumber', ({ decimales = 0, min = null, max = null } = {}) => ({
      valor: null,
      texto: '',
      escribiendo: false,

      init() {
        this.texto = formatoNumero(this.valor, decimales);
        this.$watch('valor', (v) => {
          if (! this.escribiendo) this.texto = formatoNumero(v, decimales);
        });
      },

      alEntrar() {
        this.escribiendo = true;
        this.texto = formatoNumero(this.valor, decimales).replace(/,/g, '');
      },

      alEscribir() {
        const campo = this.$refs.campo;
        const antes = significativosAntes(this.texto, campo.selectionStart);

        this.texto = mientrasEscribeNumero(this.texto, decimales, min === null || min < 0);
        this.valor = aNumero(this.texto, decimales);

        const destino = posicionTras(this.texto, antes);
        this.$nextTick(() => campo.setSelectionRange(destino, destino));
      },

      alSalir() {
        this.escribiendo = false;
        let v = aNumero(this.texto, decimales);
        if (v !== null && min !== null && v < min) v = min;
        if (v !== null && max !== null && v > max) v = max;
        this.valor = v;
        this.texto = formatoNumero(v, decimales);
      },

      /** Los botones de paso y las flechas: de uno en uno, sin salirse de `min` y `max`. */
      paso(n) {
        let v = (this.valor ?? min ?? 0) + n;
        if (min !== null && v < min) v = min;
        if (max !== null && v > max) v = max;
        this.valor = v;
        this.texto = formatoNumero(v, decimales);
      },

      limiteBajo() {
        return min !== null && this.valor !== null && this.valor <= min;
      },

      limiteAlto() {
        return max !== null && this.valor !== null && this.valor >= max;
      },
    }));

    /*
     * El teléfono: la lada en un `<select>` y el número nacional con la
     * máscara de su país. Lo que viaja es el internacional, «+525512345678»,
     * o '' si no hay número. Pegar uno con «+57…» cambia la lada sola.
     */
    Alpine.data('zygmaPhone', ({ paises, pais }) => ({
      paises,
      pais,
      valor: '',
      texto: '',
      escribiendo: false,

      // El panel de la lada, el mismo que el de x-zygma-select.
      abierto: false,
      activo: 0,
      busqueda: '',

      /** Las ladas que casan con lo buscado, por nombre o por código, sin acentos. */
      get visibles() {
        const plano = (t) => String(t ?? '').normalize('NFD').replace(/\p{M}/gu, '').toLowerCase();
        const q = plano(this.busqueda.trim()).replace(/^\+/, '');
        const todas = Object.keys(this.paises);
        if (! q) return todas;

        return todas.filter((iso) => plano(this.paises[iso].nombre).includes(q) || this.paises[iso].codigo.startsWith(q) || plano(iso) === q);
      },

      abrir() {
        this.busqueda = '';
        this.activo = Math.max(0, this.visibles.indexOf(this.pais));
        this.abierto = true;
        this.$nextTick(() => (this.$refs.buscaLada?.offsetParent ? this.$refs.buscaLada : this.$refs.panelLada.querySelector('[role=option]'))?.focus());
      },

      /** Con `volver`, el foco regresa al botón de la lada: lo pide Escape. */
      cerrar(volver = false) {
        this.abierto = false;
        if (volver) this.$nextTick(() => this.$refs.disparadorLada.focus());
      },

      mover(paso) {
        const total = this.visibles.length;
        if (! total) return;
        this.activo = (this.activo + paso + total) % total;
        this.$refs.panelLada.querySelectorAll('[role=option]')[this.activo]?.scrollIntoView({ block: 'nearest' });
      },

      elegir(i) {
        const iso = this.visibles[i];
        if (! iso) return;
        this.pais = iso;
        this.abierto = false;
        this.alCambiarPais();
      },

      init() {
        this.leer(this.valor);
        this.$watch('valor', (v) => {
          if (! this.escribiendo) this.leer(v);
        });
      },

      /** Los dígitos que caben en una máscara. */
      huecos(mascara) {
        return (mascara.match(/#/g) || []).length;
      },

      /** Lo más que admite el país: su máscara más larga. */
      cupo() {
        return Math.max(...this.paises[this.pais].mascaras.map((m) => this.huecos(m)));
      },

      /**
       * La máscara para tantos dígitos: la primera en la que caben. Un fijo
       * de Brasil tiene 10 y un celular 11, y cada uno se agrupa a su modo.
       */
      mascara(digitos) {
        const mascaras = this.paises[this.pais].mascaras;
        return mascaras.find((m) => this.huecos(m) >= digitos.length) ?? mascaras[mascaras.length - 1];
      },

      /** La lada más larga que casa con los dígitos: «593…» es Ecuador y no otra. */
      paisDe(digitos) {
        return Object.keys(this.paises)
          .filter((iso) => digitos.startsWith(this.paises[iso].codigo))
          .sort((a, b) => this.paises[b].codigo.length - this.paises[a].codigo.length)[0] ?? null;
      },

      leer(v) {
        const digitos = String(v ?? '').replace(/\D/g, '');
        const iso = String(v ?? '').trim().startsWith('+') ? this.paisDe(digitos) : null;
        if (iso) this.pais = iso;
        const nacional = iso ? digitos.slice(this.paises[iso].codigo.length) : digitos;
        const digitosNacionales = nacional.slice(0, this.cupo());
        this.texto = enmascarar(digitosNacionales, this.mascara(digitosNacionales));
      },

      fijar(nacional) {
        const digitos = nacional.slice(0, this.cupo());
        this.texto = enmascarar(digitos, this.mascara(digitos));
        this.valor = digitos ? '+' + this.paises[this.pais].codigo + digitos : '';
      },

      alEscribir() {
        this.escribiendo = true;
        const campo = this.$refs.campo;
        let crudo = this.texto;

        if (crudo.trim().startsWith('+')) {
          const digitos = crudo.replace(/\D/g, '');
          const iso = this.paisDe(digitos);
          if (iso) {
            this.pais = iso;
            crudo = digitos.slice(this.paises[iso].codigo.length);
          }
        }

        const antes = crudo.slice(0, campo.selectionStart).replace(/\D/g, '').length;
        this.fijar(crudo.replace(/\D/g, ''));

        const destino = posicionTras(this.texto, antes, /[0-9]/);
        this.$nextTick(() => campo.setSelectionRange(destino, destino));
      },

      alSalir() {
        this.escribiendo = false;
      },

      alCambiarPais() {
        this.fijar(this.texto.replace(/\D/g, ''));
        this.$nextTick(() => this.$refs.campo.focus());
      },
    }));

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
  window.zygmaMoney = { aCentavos, aTexto, aNumero, formatoNumero, enmascarar };

  // Alpine puede estar ya arrancado (wire:navigate) o arrancar después.
  if (window.Alpine) register(window.Alpine);
  else document.addEventListener('alpine:init', () => register(window.Alpine));
})();
