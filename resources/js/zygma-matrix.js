/**
 * La trama de puntos: una malla que dibuja una silueta y la recorre una onda.
 *
 * Cada punto saca su peso del canal alfa de la silueta, así que lo que importa
 * de la imagen es la forma sólida y no su color. Con el paso por defecto nada
 * por debajo de dos pasos sobrevive: ni contornos, ni interiores, ni líneas
 * finas.
 *
 * Tres cosas que este archivo hace a propósito, porque la versión de la que
 * viene fallaba en las tres:
 *
 *   1. El bucle arranca aunque la silueta no se pueda leer. Antes el arranque
 *      vivía dentro del `onload` y detrás de la lectura del lienzo; si esa
 *      lectura lanzaba —pasa con una imagen de otro origen—, la excepción se
 *      llevaba por delante el `requestAnimationFrame` y la trama se quedaba
 *      quieta para siempre, sin decir nada.
 *   2. La preferencia de movimiento se escucha, no se lee una vez. Quien la
 *      quite ve la animación sin recargar.
 *   3. Quien repinta a mano —el resize, el cambio de tema— pregunta si el
 *      bucle está corriendo, no si la preferencia está puesta. No son lo
 *      mismo, y confundirlas es lo que deja la trama congelada sin que el
 *      repintado manual la despierte.
 *
 * El canvas publica su estado en `data-trama`: `animando`, `quieto` o
 * `sin-silueta`. Sin eso, esto solo se diagnostica a ciegas.
 */
(function () {
    'use strict';

    const CRESTA = 110;   // grosor del anillo de la onda
    const CICLO = 7000;   // duración de una pasada completa
    const CLIC = 1400;    // duración de la onda que nace de un toque

    function iniciar(canvas) {
        // Con `wire:navigate` el documento no se recarga: si el canvas ya se
        // inicializó, volver a hacerlo dejaría dos bucles pintando.
        if (canvas.dataset.iniciado) return;
        canvas.dataset.iniciado = '1';

        const ctx = canvas.getContext('2d');
        const paso = Number(canvas.dataset.paso || 13);
        const escala = Number(canvas.dataset.escala || 1);
        const cede = Number(canvas.dataset.cede || 0);
        // `anillo` se expande desde un punto; `barrido` cruza el lienzo de lado
        // a lado. Cuál va mejor lo decide la silueta: una forma compacta se
        // enciende entera con el anillo, y una hecha de trozos separados
        // —barras, dígitos— se lee mucho mejor si se encienden en orden.
        const modo = canvas.dataset.modo === 'barrido' ? 'barrido' : 'anillo';

        // `#fff` se expande a `#ffffff`: sin eso el azul salía NaN y el
        // punto, negro.
        const aRgb = (hex) => {
            let h = String(hex || '').replace('#', '');
            if (h.length === 3) h = h.replace(/./g, '$&$&');
            return [0, 2, 4].map((i) => parseInt(h.substr(i, 2), 16) || 0);
        };
        const tonos = { oscuro: aRgb(canvas.dataset.color), claro: aRgb(canvas.dataset.colorClaro) };
        // El tono de la cresta. Sobre papel claro el naranja a poca opacidad se
        // lava contra el fondo y la silueta se pierde, así que los puntos van
        // en el neutro oscuro y el acento vuelve cuando la luz los cruza: se
        // lee el dibujo y el color sigue diciendo de quién es.
        const brillo = aRgb(canvas.dataset.colorCresta || canvas.dataset.color);

        // El tema decide tono e intensidad: sobre blanco el naranja vivo se
        // lava, y un punto claro sobre fondo claro necesita más alfa Y más
        // cuerpo, porque a igual opacidad el ojo lee la mitad de contraste.
        const AJUSTES = {
            oscuro: { rgb: tonos.oscuro, brillo: tonos.oscuro, base: 0.14, silueta: 0.82, cresta: 0.85, radio: 1.6 },
            // Medido sobre la captura: con base 0.16 el punto de fondo quedaba
            // en 1.28:1 contra el papel —invisible— mientras la silueta se iba
            // a 11.3:1. Eso no es una trama con un dibujo dentro: es una
            // mancha flotando sin malla alrededor. Repartido, el fondo sube a
            // ~2:1 y la silueta baja a ~5.5:1, que es donde las dos cosas se
            // ven y ninguna grita.
            claro: { rgb: tonos.claro, brillo, base: 0.33, silueta: 0.36, cresta: 0.62, radio: 1.85 },
        };

        const consulta = window.matchMedia('(prefers-reduced-motion: reduce)');
        let quieto = consulta.matches;
        let animando = false;
        let ancho = 0;
        let alto = 0;
        let puntos = [];
        let inicio = performance.now();
        let toque = null;
        let tema = document.documentElement.classList.contains('dark') ? 'oscuro' : 'claro';

        const silueta = new Image();
        let siluetaLegible = false;

        function estado() {
            canvas.dataset.trama = !siluetaLegible ? 'sin-silueta' : (animando ? 'animando' : 'quieto');
        }

        function construir() {
            const rect = canvas.getBoundingClientRect();
            if (!rect.width || !rect.height) return;

            const dpr = Math.min(window.devicePixelRatio || 1, 2);
            ancho = rect.width;
            alto = rect.height;
            canvas.width = ancho * dpr;
            canvas.height = alto * dpr;
            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

            let datos = null;

            // La lectura del lienzo va aislada: si la silueta viene de otro
            // origen, `getImageData` lanza y lo único que debe perderse es la
            // silueta, no la trama entera ni el bucle.
            try {
                const lado = Math.min(ancho, alto) * escala;
                const off = document.createElement('canvas');
                off.width = Math.ceil(ancho);
                off.height = Math.ceil(alto);
                const octx = off.getContext('2d', { willReadFrequently: true });

                if (silueta.complete && silueta.naturalWidth) {
                    // Se centra en el alto que le queda: el entero, o lo que
                    // sobra por encima del pie cuando este cede. Si la silueta
                    // llegara abajo competiría con lo que haya que leer ahí.
                    const util = cede > 0 ? alto * (1 - cede) : alto;
                    octx.drawImage(silueta, (ancho - lado) / 2, (util - lado) / 2, lado, lado);
                    datos = octx.getImageData(0, 0, off.width, off.height).data;
                    siluetaLegible = true;
                }
            } catch (e) {
                // Sin silueta la trama sigue: una malla lisa, que es mejor que
                // un panel vacío.
                datos = null;
                siluetaLegible = false;
            }

            puntos = [];

            for (let y = paso / 2; y < alto; y += paso) {
                for (let x = paso / 2; x < ancho; x += paso) {
                    const i = ((y | 0) * Math.ceil(ancho) + (x | 0)) * 4 + 3;
                    const dentro = datos ? datos[i] / 255 : 0;

                    // Los bordes se apagan para que la trama no choque contra
                    // el marco.
                    const bordeX = Math.min(x, ancho - x) / (ancho * 0.5);
                    const bordeY = Math.min(y, alto - y) / (alto * 0.5);
                    let desvanecido = Math.min(1, bordeX * 2.2) * Math.min(1, bordeY * 2.2);

                    // Y el pie cede si se le pidió: ahí abajo suele ir texto.
                    if (cede > 0) {
                        const pie = alto * (1 - cede);
                        if (y > pie) {
                            desvanecido *= Math.max(0, 1 - ((y - pie) / (alto - pie)) * 1.6);
                        }
                    }

                    puntos.push({ x, y, dentro, desvanecido });
                }
            }

            estado();
        }

        function pintar(ahora) {
            ctx.clearRect(0, 0, ancho, alto);

            const diagonal = Math.hypot(ancho, alto);
            const avance = quieto ? -1 : (((ahora - inicio) % CICLO) / CICLO) * diagonal;
            const cx = ancho * 0.5;
            const cy = alto * 0.5;
            const cfg = AJUSTES[tema];

            // La onda de un toque nace donde se pulsó, y su alcance se mide
            // hasta la esquina más lejana del propio lienzo: el toque puede
            // nacer fuera —en la columna de al lado—, y medirlo con la
            // diagonal del panel deja la onda corta o la hace no llegar.
            let clic = null;

            if (toque && !quieto) {
                const t = (ahora - toque.desde) / CLIC;

                if (t >= 1) {
                    toque = null;
                } else {
                    // El barrido cruza a lo ancho y en el sentido en que
                    // llegó la acción: si el toque entró por la izquierda, la
                    // luz recorre la silueta de izquierda a derecha.
                    const sentido = modo === 'barrido' ? (toque.x <= ancho / 2 ? 1 : -1) : 1;
                    const esquinas = [[0, 0], [ancho, 0], [0, alto], [ancho, alto]];
                    const alcance = modo === 'barrido'
                        ? ancho + CRESTA
                        : Math.max(...esquinas.map(([ex, ey]) => Math.hypot(ex - toque.x, ey - toque.y)));

                    clic = { x: toque.x, y: toque.y, radio: t * alcance, fuerza: 1 - t * 0.7, sentido };
                }
            }

            for (const p of puntos) {
                let alpha = (cfg.base + p.dentro * cfg.silueta) * p.desvanecido;
                let luz = 0;

                if (avance >= 0) {
                    const d = modo === 'barrido'
                        ? Math.abs(p.x - avance)
                        : Math.abs(Math.hypot(p.x - cx, p.y - cy) - avance);

                    if (d < CRESTA) {
                        const toca = 1 - d / CRESTA;

                        alpha += toca * cfg.cresta * p.desvanecido;
                        luz = Math.max(luz, toca);
                    }
                }

                if (clic) {
                    const d = modo === 'barrido'
                        ? Math.abs(p.x - clic.x - clic.radio * clic.sentido)
                        : Math.abs(Math.hypot(p.x - clic.x, p.y - clic.y) - clic.radio);

                    if (d < CRESTA) {
                        // Lo que ya es silueta se enciende más que el fondo: el
                        // frente no pasa por encima de todo por igual, revela lo
                        // que hay debajo.
                        const realce = 1 + p.dentro * 0.9;
                        const toca = 1 - d / CRESTA;

                        alpha += toca * cfg.cresta * clic.fuerza * p.desvanecido * realce;
                        luz = Math.max(luz, toca * clic.fuerza);
                    }
                }

                if (alpha <= 0.012) continue;

                // El color viaja del tono del punto al de la cresta conforme
                // la luz lo alcanza. Con los dos iguales —el caso oscuro— no
                // cambia nada.
                const c = luz > 0
                    ? cfg.rgb.map((v, i) => Math.round(v + (cfg.brillo[i] - v) * luz))
                    : cfg.rgb;

                ctx.fillStyle = `rgba(${c[0]},${c[1]},${c[2]},${Math.min(alpha, 0.95)})`;
                ctx.beginPath();
                ctx.arc(p.x, p.y, cfg.radio, 0, Math.PI * 2);
                ctx.fill();
            }

            // El nodo muere en cada navegación de Livewire; sin esto el bucle
            // seguiría vivo pintando sobre un canvas huérfano.
            if ((!quieto || toque) && canvas.isConnected) {
                requestAnimationFrame(pintar);
            } else {
                animando = false;
                estado();
            }
        }

        function arrancarBucle() {
            if (animando || quieto || !canvas.isConnected) return;
            animando = true;
            inicio = performance.now();
            estado();
            requestAnimationFrame(pintar);
        }

        function repintar() {
            if (!animando) pintar(performance.now());
        }

        // El bucle arranca con lo que haya: si la silueta llega después, la
        // trama ya se está moviendo y solo cambia lo que dibuja.
        construir();
        arrancarBucle();
        repintar();

        silueta.onload = function () {
            construir();
            repintar();
        };

        // Sin `crossOrigin`: la silueta se sirve desde la misma aplicación, y
        // pedirlo con CORS a un servidor que no lo contesta es justo lo que
        // contamina el lienzo y deja la silueta ilegible.
        if (canvas.dataset.silueta) {
            silueta.src = canvas.dataset.silueta;
        } else {
            siluetaLegible = false;
            estado();
        }

        // La preferencia se escucha: quien la quite ve la animación sin
        // recargar, y quien la ponga la detiene en el acto.
        const alCambiar = function (e) {
            quieto = e.matches;
            if (quieto) { repintar(); } else { arrancarBucle(); }
        };

        if (consulta.addEventListener) {
            consulta.addEventListener('change', alCambiar);
        } else if (consulta.addListener) {
            consulta.addListener(alCambiar);
        }

        // El interruptor de tema cambia la clase del <html>: la trama se entera
        // y se repinta, sin recargar.
        new MutationObserver(function () {
            const nuevo = document.documentElement.classList.contains('dark') ? 'oscuro' : 'claro';
            if (nuevo !== tema) { tema = nuevo; repintar(); }
        }).observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });

        let temporizador;
        window.addEventListener('resize', function () {
            clearTimeout(temporizador);
            temporizador = setTimeout(function () { construir(); repintar(); }, 160);
        });

        // Una onda a petición. El evento lleva las coordenadas de página, así
        // que quien la dispara no necesita saber dónde está el lienzo.
        window.addEventListener('zygma-matrix-wave', function (e) {
            if (quieto || !canvas.isConnected) return;

            const rect = canvas.getBoundingClientRect();
            const d = e.detail || {};
            const x = (d.x ?? rect.left + rect.width / 2) - rect.left;
            const y = (d.y ?? rect.top + rect.height / 2) - rect.top;

            // Un toque que nace fuera entra por el borde más cercano. Medir
            // desde donde se pulsó de verdad parece lo correcto y no lo es:
            // con el formulario en dos tercios y la trama en uno, el clic cae
            // a seiscientos píxeles del lienzo, así que la cresta tarda casi
            // un segundo en asomar y para entonces su fuerza —que decae con el
            // tiempo— ya no se ve. Proyectado al borde, la onda entra en el
            // acto y por el lado por el que llegó la acción.
            toque = {
                x: Math.min(Math.max(x, 0), rect.width),
                y: Math.min(Math.max(y, 0), rect.height),
                desde: performance.now(),
            };

            arrancarBucle();
        });
    }

    function arrancar() {
        document.querySelectorAll('[data-zygma-matrix]').forEach(iniciar);
    }

    document.addEventListener('DOMContentLoaded', arrancar);
    // Livewire reemplaza el <body> al navegar: el canvas nuevo llega sin
    // inicializar y la trama desaparecía.
    document.addEventListener('livewire:navigated', arrancar);

    if (document.readyState !== 'loading') arrancar();
})();
