/*
 * Las claves de México en <x-zygma-input mx="curp|rfc|nss">, que piden
 * x-zygma-curp, x-zygma-rfc y x-zygma-nss.
 *
 * Sin el prop el campo no carga este archivo.
 *
 * El valor es del control, como en la contraseña: el `wire:model` va en el
 * `<input>`. Aquí se normaliza lo que se teclea o se pega —mayúsculas, sin
 * espacios ni guiones— y se da el veredicto: el mismo que `Support\Mx` y las
 * reglas del servidor, para que el campo no apruebe lo que luego se rechaza.
 * Si se toca una regla de allá, se toca esta.
 *
 * El veredicto llega al completar la clave o al salir del campo, nunca a
 * media escritura. Mientras se escribe la CURP, la pista va descifrando la
 * fecha, el sexo y el estado.
 */
(function () {
  const CURP_DIC = "0123456789ABCDEFGHIJKLMNÑOPQRSTUVWXYZ";
  const RFC_DIC = "0123456789ABCDEFGHIJKLMN&OPQRSTUVWXYZ Ñ";
  const GENERICOS = ["XAXX010101000", "XEXX010101000"];

  const normalizar = (clave, v) =>
    clave === "nss" ? v.replace(/\D/g, "") : v.toUpperCase().replace(/[^A-Z0-9Ñ&]/g, "");

  const fechaValida = (a, m, d) => {
    const f = new Date(Date.UTC(a, m - 1, d));
    return f.getUTCFullYear() === a && f.getUTCMonth() === m - 1 && f.getUTCDate() === d;
  };

  const curp = (v, entidades, inconvenientes) => {
    const r = { motivo: null, digito: false, aviso: null, nacimiento: null, sexo: null, entidad: null };
    if (v.length !== 18) return { ...r, motivo: "longitud" };
    // [0-9] y no \\d: Livewire mete los `@assets` en la página con un
    // reemplazo de expresión regular, que convierte una doble barra en una.
    const forma = new RegExp(`^[A-Z][AEIOUX][A-Z]{2}[0-9]{6}[HMX](${entidades.join("|")})[B-DF-HJ-NP-TV-Z]{3}[A-Z0-9][0-9]$`);
    if (!forma.test(v)) return { ...r, motivo: "formato" };
    // El siglo sale de la posición 17: dígito = 19xx, letra = 20xx.
    const anio = (/\d/.test(v[16]) ? 1900 : 2000) + +v.slice(4, 6);
    if (!fechaValida(anio, +v.slice(6, 8), +v.slice(8, 10))) return { ...r, motivo: "fecha" };
    let suma = 0;
    for (let i = 0; i < 17; i++) suma += CURP_DIC.indexOf(v[i]) * (18 - i);
    return {
      ...r,
      digito: String((10 - (suma % 10)) % 10) === v[17],
      aviso: inconvenientes.includes(v.slice(0, 4)) ? "inconveniente" : null,
      nacimiento: `${anio}-${v.slice(6, 8)}-${v.slice(8, 10)}`,
      sexo: v[10],
      entidad: v.slice(11, 13),
    };
  };

  const rfc = (v, inconvenientes) => {
    const r = { motivo: null, digito: false, aviso: null, tipo: null, fecha: null };
    if (GENERICOS.includes(v)) return { ...r, digito: true, tipo: "generico" };
    const p = /^([A-ZÑ&]{3,4})(\d{2})(\d{2})(\d{2})[A-Z\d]{2}[A\d]$/.exec(v);
    if (!p) return { ...r, motivo: "formato" };
    if (!fechaValida(2000 + +p[2], +p[3], +p[4])) return { ...r, motivo: "fecha" };
    // La moral tiene 11 caracteres antes del dígito: lleva un espacio delante.
    const base = v.slice(0, -1).padStart(12, " ");
    let suma = 0;
    for (let i = 0; i < 12; i++) suma += RFC_DIC.indexOf(base[i]) * (13 - i);
    const fisica = p[1].length === 4;
    return {
      ...r,
      digito: RFC_DIC[(11 - (suma % 11)) % 11] === v.at(-1),
      aviso: fisica && inconvenientes.includes(p[1]) ? "inconveniente" : null,
      tipo: fisica ? "fisica" : "moral",
      fecha: p[2] + p[3] + p[4],
    };
  };

  const nss = (v) => {
    if (v.length !== 11) return { motivo: "longitud", digito: false, nacimiento: null };
    let suma = 0;
    [...v].reverse().forEach((n, i) => {
      const doble = +n * ((i % 2) + 1);
      suma += doble > 9 ? doble - 9 : doble;
    });
    return { motivo: null, digito: suma % 10 === 0, nacimiento: v.slice(4, 6) };
  };

  /** Una fecha de nacimiento como la tenga la aplicación, en AAAA-MM-DD, o null. */
  const iso = (fecha) => {
    const texto = typeof fecha === "string" ? fecha.trim().slice(0, 10) : "";
    return /^\d{4}-\d{2}-\d{2}$/.test(texto) ? texto : null;
  };

  function register(Alpine) {
    if (Alpine.__zygmaMx) return;
    Alpine.__zygmaMx = true;

    Alpine.data("zygmaMx", (cfg, cruces = {}) => ({
      valor: "",
      // '' | 'pista' (descifrando) | 'ok' | 'aviso' | 'error'
      estado: "",
      texto: "",
      tocado: false,
      servidor: false,

      // El `wire:model` pone el valor después de este `init`: se lee al siguiente tick.
      init() {
        // Livewire cambia el atributo al repintar con o sin error: uno nuevo
        // vuelve a mandar sobre la pista hasta que se teclee otra vez.
        const leer = () => {
          this.servidor = this.$root.dataset.servidor === "1";
          this.tocado = false;
        };
        leer();
        new MutationObserver(leer).observe(this.$root, { attributes: true, attributeFilter: ["data-servidor"] });
        this.$nextTick(() => {
          this.valor = normalizar(cfg.clave, this.$refs.campo.value);
          if (this.valor !== "") this.revisar(true, false);
        });
      },

      /**
       * Lo que mide la clave completa. En el RFC lo dice su forma: con un dígito
       * en la cuarta posición es de persona moral (12), aunque el campo pida una
       * física; así el veredicto dice «es de persona moral» y no «falta uno».
       */
      get largo() {
        if (cfg.clave === "curp") return 18;
        if (cfg.clave === "nss") return 11;
        if (/^[A-ZÑ&]{3}[0-9]/.test(this.valor)) return 12;
        if (/^[A-ZÑ&]{4}/.test(this.valor)) return 13;
        return cfg.tipo === "moral" ? 12 : 13;
      },

      /** Lo más que admite: sin `maxlength`, que cortaría un pegado con espacios antes de limpiarlo. */
      get tope() {
        return cfg.clave === "curp" ? 18 : cfg.clave === "nss" ? 11 : 13;
      },

      // El error del servidor manda sobre la pista mientras no se teclee.
      get mostrar() {
        return !this.servidor || this.tocado;
      },

      alEscribir() {
        const campo = this.$refs.campo;
        const antes = campo.value;
        const limpio = normalizar(cfg.clave, antes).slice(0, this.tope);
        if (limpio !== antes) {
          // El cursor se queda donde iba: cuenta lo que sobrevive antes de él.
          const pos = Math.min(normalizar(cfg.clave, antes.slice(0, campo.selectionStart ?? antes.length)).length, limpio.length);
          campo.value = limpio;
          campo.setSelectionRange?.(pos, pos);
          // Otra vez `input`, ya limpio: es el que oye el `wire:model`.
          campo.dispatchEvent(new Event("input", { bubbles: true }));
          return;
        }
        this.valor = limpio;
        this.tocado = true;
        this.revisar(limpio.length >= this.largo);
      },

      alSalir() {
        if (this.valor !== "") this.revisar(true);
      },

      revisar(final, avisar = true) {
        const v = this.valor;
        if (v === "") {
          this.poner("", "");
          return;
        }

        if (v.length < this.largo) {
          const faltan = this.largo - v.length;
          if (final) {
            const clave = cfg.clave === "nss" ? "faltan_digitos" : "faltan";
            this.poner("error", (faltan === 1 ? cfg.textos[clave + "_uno"] : cfg.textos[clave]).replace(":n", faltan));
          } else {
            this.poner(cfg.clave === "curp" ? "pista" : "", cfg.clave === "curp" ? this.descifrar(v) : "");
          }
          return;
        }

        const [estado, motivo, texto, datos] = this[cfg.clave](v);
        this.poner(estado, texto);
        if (avisar) {
          this.$root.dispatchEvent(
            new CustomEvent("zygma-mx-check", {
              bubbles: true,
              detail: { kind: cfg.clave, value: v, state: estado, reason: motivo, data: datos },
            }),
          );
        }
      },

      poner(estado, texto) {
        this.estado = estado;
        this.texto = texto;
      },

      /** La CURP a medias: con 10 caracteres la fecha, con 11 el sexo y con 13 el estado. */
      descifrar(v) {
        const partes = [];
        if (v.length >= 10 && /^\d{6}$/.test(v.slice(4, 10))) {
          // El siglo no se sabe hasta la posición 17: mientras, el más probable.
          const yy = +v.slice(4, 6);
          const anio = v.length >= 17 && !/\d/.test(v[16]) ? 2000 + yy : yy <= new Date().getFullYear() % 100 ? 2000 + yy : 1900 + yy;
          if (fechaValida(anio, +v.slice(6, 8), +v.slice(8, 10))) partes.push(this.fecha(`${anio}-${v.slice(6, 8)}-${v.slice(8, 10)}`));
        }
        if (v.length >= 11 && cfg.textos.sexo[v[10]]) partes.push(cfg.textos.sexo[v[10]]);
        if (v.length >= 13 && cfg.entidades[v.slice(11, 13)]) partes.push(cfg.entidades[v.slice(11, 13)]);
        return partes.join(" · ");
      },

      fecha(aaaammdd) {
        const [a, m, d] = aaaammdd.split("-").map(Number);
        return new Intl.DateTimeFormat(document.documentElement.lang || "es-MX", {
          day: "numeric",
          month: "short",
          year: "numeric",
          timeZone: "UTC",
        }).format(new Date(Date.UTC(a, m - 1, d)));
      },

      curp(v) {
        const r = curp(v, Object.keys(cfg.entidades), cfg.inconvenientes);
        if (r.motivo) return ["error", r.motivo, cfg.textos[r.motivo === "fecha" ? "fecha" : "curp_formato"], null];
        if (!r.digito) return ["error", "digito", cfg.textos.curp_digito, null];
        const datos = { nacimiento: r.nacimiento, sexo: r.sexo, entidad: r.entidad };
        const nacimiento = iso(cruces.nacimiento?.());
        if (nacimiento && nacimiento !== r.nacimiento) return ["aviso", "nacimiento", cfg.textos.nacimiento, datos];
        if (r.aviso) return ["aviso", r.aviso, cfg.textos.inconveniente, datos];
        return ["ok", null, this.descifrar(v), datos];
      },

      rfc(v) {
        const r = rfc(v, cfg.inconvenientes);
        if (r.motivo) return ["error", r.motivo, cfg.textos[r.motivo === "fecha" ? "fecha" : "rfc_formato"], null];
        if (r.tipo === "generico") return ["ok", null, cfg.textos.rfc_generico, { tipo: r.tipo }];
        if (cfg.tipo && r.tipo !== cfg.tipo) return ["error", "tipo", cfg.textos["rfc_" + cfg.tipo], { tipo: r.tipo }];
        const datos = { tipo: r.tipo, fecha: r.fecha };
        const c = typeof cruces.curp?.() === "string" ? normalizar("curp", cruces.curp()) : "";
        if (r.tipo === "fisica" && c.length === 18 && c.slice(4, 10) !== r.fecha) return ["aviso", "curp", cfg.textos.rfc_curp, datos];
        const nacimiento = iso(cruces.nacimiento?.());
        if (r.tipo === "fisica" && nacimiento && nacimiento.slice(2).replaceAll("-", "") !== r.fecha) return ["aviso", "nacimiento", cfg.textos.nacimiento, datos];
        if (!r.digito) return ["aviso", "digito", cfg.textos.rfc_digito, datos];
        if (r.aviso) return ["aviso", r.aviso, cfg.textos.inconveniente, datos];
        return ["ok", null, cfg.textos["rfc_ok_" + r.tipo], datos];
      },

      nss(v) {
        const r = nss(v);
        if (!r.digito) return ["error", "digito", cfg.textos.nss_digito, null];
        const datos = { nacimiento: r.nacimiento };
        const nacimiento = iso(cruces.nacimiento?.());
        if (nacimiento && nacimiento.slice(2, 4) !== r.nacimiento) return ["aviso", "nacimiento", cfg.textos.nss_nacimiento, datos];
        return ["ok", null, cfg.textos.nss_ok, datos];
      },
    }));
  }

  if (window.Alpine) register(window.Alpine);
  else document.addEventListener("alpine:init", () => register(window.Alpine));
})();
