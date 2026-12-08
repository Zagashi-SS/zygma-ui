/*
 * Materiales de <x-zygma-pass> que el CSS no sabe hacer: metal cepillado y
 * cromo líquido. Un fragment shader sobre un quad, sin three.js: para pintar
 * un rectángulo con un material no hace falta una escena.
 *
 * Se registra como directiva de Alpine, `x-zygma-material`, y lee del propio
 * elemento `data-material` y `data-color`. Pinta en el `<canvas wire:ignore>`
 * que el servidor deja dentro: si lo creara aquí, el morph de Livewire lo
 * quitaría en cada render. Si el navegador no da WebGL, o pierde el
 * contexto, queda a la vista el fallback en CSS que el pase ya lleva.
 *
 * Va inline en el componente con `@once`, autocontenido: cada aplicación que
 * instale el paquete lo tiene sin tocar su Vite.
 */
(() => {
  if (window.__zygmaCardMaterial) return;
  window.__zygmaCardMaterial = true;

  const VERT = `#version 300 es
in vec2 p; out vec2 v;
void main(){ v = p * 0.5 + 0.5; gl_Position = vec4(p, 0.0, 1.0); }`;

  const COMMON = `#version 300 es
precision highp float;
in vec2 v; out vec4 o;
uniform vec3 uColor; uniform vec2 uRes; uniform float uSeed;
float hash(vec2 p){ p = fract(p * vec2(123.34, 456.21)); p += dot(p, p + 45.32); return fract(p.x * p.y); }
float noise(vec2 p){
    vec2 i = floor(p), f = fract(p); f = f * f * (3.0 - 2.0 * f);
    return mix(mix(hash(i), hash(i + vec2(1, 0)), f.x), mix(hash(i + vec2(0, 1)), hash(i + vec2(1, 1)), f.x), f.y);
}
float fbm(vec2 p){ float a = 0.5, s = 0.0; for (int k = 0; k < 5; k++) { s += a * noise(p); p = p * 2.03 + 17.1; a *= 0.5; } return s; }
`;

  // Metal cepillado: vetas coherentes en x y de alta frecuencia en y, un
  // brillo anisotrópico diagonal ancho y un grano fino.
  const METAL =
    COMMON +
    `
void main(){
    float ar = uRes.x / uRes.y;
    vec2 uv = v;
    float streak = 0.0, f = 1.0;
    for (int k = 0; k < 4; k++) { streak += (noise(vec2(uv.x * ar * 6.0 * f, uv.y * 700.0 * f + uSeed)) - 0.5) / f; f *= 2.0; }
    streak *= 0.32;
    float d = uv.x * ar * 0.85 + uv.y * 0.55;
    float hi = exp(-pow((d - 0.62) * 2.4, 2.0)) * 0.50 + exp(-pow((d - 1.30) * 3.0, 2.0)) * 0.22;
    float grain = (hash(uv * uRes) - 0.5) * 0.05;
    vec3 base = uColor * 0.82;
    vec3 col = base * (0.62 + 0.45 * streak + 0.9 * hi) + hi * 0.28 + streak * 0.30 + grain;
    o = vec4(clamp(col, 0.0, 1.0), 1.0);
}`;

  // Cromo líquido: fbm con deformación de dominio como altura, normal por
  // gradiente, y un entorno sintético reflejado —suelo oscuro, banda de
  // cielo clara— teñido por el color de marca.
  const CHROME =
    COMMON +
    `
void main(){
    float ar = uRes.x / uRes.y;
    vec2 p = vec2(v.x * ar, v.y) * 2.1 + uSeed;
    vec2 q = vec2(fbm(p), fbm(p + vec2(5.2, 1.3)));
    vec2 r = vec2(fbm(p + 4.0 * q + vec2(1.7, 9.2)), fbm(p + 4.0 * q + vec2(8.3, 2.8)));
    vec2 w = p + 3.0 * r;
    float h = fbm(w), e = 0.006;
    float hx = fbm(w + vec2(e, 0.0)) - h, hy = fbm(w + vec2(0.0, e)) - h;
    vec3 n = normalize(vec3(-hx * 48.0, -hy * 48.0, 1.0));
    vec3 view = vec3(0.0, 0.0, 1.0);
    vec3 refl = reflect(-view, n);
    float sky = smoothstep(-0.15, 0.55, refl.y);
    float band = exp(-pow((refl.y - 0.30) * 5.0, 2.0)) + exp(-pow((refl.x - 0.35) * 6.0, 2.0)) * 0.5;
    vec3 dark = uColor * 0.18;
    vec3 env = mix(dark, vec3(0.94), sky * 0.85) + band * 0.55;
    float fres = pow(1.0 - max(dot(n, view), 0.0), 2.5);
    vec3 col = mix(dark, env, 0.8) + fres * 0.30;
    o = vec4(clamp(col, 0.0, 1.0), 1.0);
}`;

  const SOURCES = { metal: METAL, chrome: CHROME };

  function hexToRgb(hex) {
    let h = String(hex || "#1e293b").replace("#", "");
    // Con una función y no con "$1$1": Livewire pone este JS en la cabecera
    // con un preg_replace, y ahí `$1` es una referencia.
    if (h.length === 3) h = h.replace(/./g, (c) => c + c);
    const n = parseInt(h.padEnd(6, "0"), 16);
    return [((n >> 16) & 255) / 255, ((n >> 8) & 255) / 255, (n & 255) / 255];
  }

  function compile(gl, type, src) {
    const s = gl.createShader(type);
    gl.shaderSource(s, src);
    gl.compileShader(s);
    if (!gl.getShaderParameter(s, gl.COMPILE_STATUS)) {
      console.warn("[zygma-card] shader:", gl.getShaderInfoLog(s));
      return null;
    }
    return s;
  }

  // ponytail: un contexto WebGL por tarjeta. Chrome corta en ~16 contextos
  // vivos; si una página muestra más de una docena de tarjetas metálicas,
  // pasar a un solo contexto fuera de pantalla que copie a canvas 2D.
  function mount(el) {
    const canvas = el.querySelector(":scope > canvas");
    if (!canvas) return null;
    canvas.style.cssText =
      "position:absolute;inset:0;width:100%;height:100%;display:block;pointer-events:none;";
    const gl = canvas.getContext("webgl2", {
      antialias: false,
      alpha: false,
      premultipliedAlpha: false,
    });
    if (!gl) return null;

    const programs = {};
    function program(material) {
      if (programs[material]) return programs[material];
      const vs = compile(gl, gl.VERTEX_SHADER, VERT),
        fs = compile(gl, gl.FRAGMENT_SHADER, SOURCES[material]);
      if (!vs || !fs) return null;
      const pr = gl.createProgram();
      gl.attachShader(pr, vs);
      gl.attachShader(pr, fs);
      gl.linkProgram(pr);
      if (!gl.getProgramParameter(pr, gl.LINK_STATUS)) {
        console.warn("[zygma-card] link:", gl.getProgramInfoLog(pr));
        return null;
      }
      return (programs[material] = pr);
    }

    const buf = gl.createBuffer();
    gl.bindBuffer(gl.ARRAY_BUFFER, buf);
    gl.bufferData(
      gl.ARRAY_BUFFER,
      new Float32Array([-1, -1, 3, -1, -1, 3]),
      gl.STATIC_DRAW,
    );

    // La semilla sale del elemento y no del reloj, para que la misma
    // tarjeta pinte siempre el mismo metal.
    const seed = (el.dataset.seed ? parseFloat(el.dataset.seed) : 0) || 0;
    let perdido = false;
    function draw() {
      if (perdido) return;
      const material = el.dataset.material;
      const pr = SOURCES[material] ? program(material) : null;
      if (!pr) {
        canvas.style.display = "none";
        return;
      }
      canvas.style.display = "block";
      const dpr = Math.min(window.devicePixelRatio || 1, 2);
      const w = Math.max(1, Math.round(el.clientWidth * dpr)),
        h = Math.max(1, Math.round(el.clientHeight * dpr));
      if (canvas.width !== w || canvas.height !== h) {
        canvas.width = w;
        canvas.height = h;
      }
      gl.viewport(0, 0, w, h);
      gl.useProgram(pr);
      const loc = gl.getAttribLocation(pr, "p");
      gl.enableVertexAttribArray(loc);
      gl.vertexAttribPointer(loc, 2, gl.FLOAT, false, 0, 0);
      gl.uniform3fv(
        gl.getUniformLocation(pr, "uColor"),
        hexToRgb(el.dataset.color),
      );
      gl.uniform2f(gl.getUniformLocation(pr, "uRes"), w, h);
      gl.uniform1f(gl.getUniformLocation(pr, "uSeed"), seed);
      gl.drawArrays(gl.TRIANGLES, 0, 3);
    }

    const ro = new ResizeObserver(draw);
    ro.observe(el);
    // Con demasiados contextos vivos el navegador suelta el más viejo: el
    // lienzo se retira y deja ver el fallback.
    canvas.addEventListener("webglcontextlost", () => {
      perdido = true;
      ro.disconnect();
      canvas.style.display = "none";
    });
    draw();

    return {
      draw,
      destroy() {
        ro.disconnect();
        gl.getExtension("WEBGL_lose_context")?.loseContext();
      },
    };
  }

  function register(Alpine) {
    // En cada render, Livewire inicializa el HTML entrante en modo clon antes
    // del morph: sin skipDuringClone, cada cara montaría un contexto que nadie
    // suelta.
    Alpine.directive("zygma-material", Alpine.skipDuringClone((el, _, { cleanup }) => {
      const ctx = mount(el);
      if (!ctx) return;
      // Livewire re-renderiza y cambia los data-*: se repinta sin remontar.
      const mo = new MutationObserver(ctx.draw);
      mo.observe(el, {
        attributes: true,
        attributeFilter: ["data-material", "data-color"],
      });
      cleanup(() => {
        mo.disconnect();
        ctx.destroy();
      });
    }));
  }

  // Alpine puede estar ya arrancado (wire:navigate) o arrancar después.
  if (window.Alpine) register(window.Alpine);
  else document.addEventListener("alpine:init", () => register(window.Alpine));
})();
