/**
 * El brillo que recorre una marca.
 *
 * La marca está puesta, siempre, en un tono apagado. Lo que se mueve es un
 * brillo que la cruza de lado a lado y la enciende a su paso, y que existe
 * solo dentro de ella: fuera del recorte no se pinta nada, así que el panel
 * que hay detrás se ve tal cual y la pieza no se lee como un bloque aparte.
 *
 * Todo el recorrido sale de la caja de la marca —no del panel—, y por eso la
 * luz nunca se aleja de lo que tiene que enseñar. En los dos extremos el
 * degradado se ha ido entero de esa caja y la marca queda en su tono base, que
 * es el mismo cuadro: el bucle cierra sin costura sin tener que salir de la
 * pantalla.
 *
 * El oro no es un color, es un salto: un cuerpo que carga el contraste y un
 * filo pálido que se lee CONTRA ese cuerpo, no contra el papel. Es la única
 * forma de que haya dorado en tema claro —un dorado plano sobre papel se queda
 * en 1.1:1, invisible—.
 *
 * Con `prefers-reduced-motion` el brillo se detiene en el centro de la marca,
 * que es donde más dice, en vez de desaparecer.
 */
(function () {
    'use strict';

    function iniciar(canvas) {
        if (canvas.dataset.iniciado) return;
        canvas.dataset.iniciado = '1';

        const ctx = canvas.getContext('2d');
        const ciclo = Number(canvas.dataset.ciclo || 8000);
        const escala = Number(canvas.dataset.escala || 0.52);
        const cede = Number(canvas.dataset.cede || 0.42);

        const consulta = window.matchMedia('(prefers-reduced-motion: reduce)');
        let quieto = consulta.matches;
        let animando = false;
        let ancho = 0;
        let alto = 0;
        let inicio = 0;

        // La caja de la marca y el recorrido que sale de ella. Se calculan al
        // medir: dependen del tamaño del panel, no de una constante.
        let formaX = 0;
        let formaY = 0;
        let lado = 0;
        let wr = 0;
        let dy = 0;
        let x0 = 0;
        let x1 = 0;
        let xReposo = 0;

        // Ancho e inclinación del brillo, en proporción al LADO DE LA MARCA y
        // no al del panel: es la marca la que decide cuánto tiene que viajar.
        const ANCHO_BRILLO = 0.30;
        const RAKE_BRILLO = 0.22;

        // Hasta dónde del degradado es tono base. Manda en dos sitios a la vez
        // —los topes del degradado y los extremos del recorrido— y tienen que
        // ser el mismo número: si el recorrido se quedara corto, al reiniciar
        // saltaría un filo de luz, y si se pasara, el brillo se iría más lejos
        // de la marca de lo necesario.
        const BASE_HASTA = 0.30;

        // Cuánto se ve la marca cuando el brillo no está encima. En claro pide
        // más cuerpo: el mismo tono sobre papel rinde menos que sobre negro.
        const BASE_CLARO = 0.62;
        const BASE_OSCURO = 0.34;

        const mascara = new Image();
        let hayMascara = false;

        // Los lienzos auxiliares se crean una vez: uno para la máscara ya
        // colocada y otro donde se compone el brillo antes de recortarlo.
        const capaMascara = document.createElement('canvas');
        const capa = document.createElement('canvas');
        const mctx = capaMascara.getContext('2d');
        const cctx = capa.getContext('2d');

        function estado() {
            canvas.dataset.onda = !hayMascara ? 'sin-forma' : (animando ? 'animando' : 'quieto');
        }

        function medir() {
            const rect = canvas.getBoundingClientRect();
            if (!rect.width || !rect.height) return false;

            const dpr = Math.min(window.devicePixelRatio || 1, 2);
            ancho = rect.width;
            alto = rect.height;
            // Redondeado: el navegador trunca el fraccional y la
            // transformación no, y esa diferencia es medio píxel de borrosidad.
            canvas.width = Math.round(ancho * dpr);
            canvas.height = Math.round(alto * dpr);
            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

            // Los auxiliares van a la misma densidad que el visible. Creados a
            // 1x y dibujados sobre un contexto escalado a 2x, la máscara se
            // rasterizaba a la mitad de resolución y se agrandaba: de ahí que
            // el logotipo se viera pixelado pese a venir de un SVG.
            capaMascara.width = capa.width = Math.round(ancho * dpr);
            capaMascara.height = capa.height = Math.round(alto * dpr);
            mctx.setTransform(dpr, 0, 0, dpr, 0, 0);
            cctx.setTransform(dpr, 0, 0, dpr, 0, 0);

            mctx.clearRect(0, 0, ancho, alto);

            if (!hayMascara) return true;

            // La marca se ancla al borde derecho y no al centro del lienzo:
            // cuando el lienzo sangra hacia un lado para fundirse con lo que
            // tiene al lado, el sangrado crece por ahí y la marca no tiene por
            // qué irse con él. En la mitad alta, siempre: el pie es del texto.
            lado = Math.min(ancho * 0.92, alto * escala);
            formaX = ancho - lado - 26;
            formaY = alto * 0.10;
            mctx.drawImage(mascara, formaX, formaY, lado, lado);

            // El recorrido va de la posición en la que el TRAMO BRILLANTE aún
            // no ha entrado en la caja a aquella en la que ya ha salido. En las
            // dos la marca está entera en su tono base, así que el último
            // cuadro y el primero son el mismo y el bucle no salta.
            //
            // No hace falta que salga el degradado completo: sus topes ya son
            // el tono base, y exigirlo alejaba el brillo un 18% más de lo
            // necesario.
            //
            // Sale de proyectar las cuatro esquinas sobre el eje del degradado,
            // que va inclinado: la esquina que manda no es la misma a la
            // entrada que a la salida.
            wr = lado * ANCHO_BRILLO;
            dy = lado * RAKE_BRILLO;
            const D = 4 * wr * wr + dy * dy;
            x0 = formaX + wr - ((1 - BASE_HASTA) * D) / (2 * wr);
            x1 = formaX + lado + wr + (lado * dy - BASE_HASTA * D) / (2 * wr);

            // Y la pose de reposo pone el CENTRO DE LA MARCA en mitad del
            // brillo. Fijar la fase en 0.5 no es lo mismo: con el degradado
            // inclinado, el centro de la caja cae a media intensidad.
            xReposo = formaX + lado / 2 + wr - (0.5 * D - (lado / 2) * dy) / (2 * wr);

            return true;
        }

        function seguir() {
            if (! quieto && canvas.isConnected) {
                requestAnimationFrame(pintar);
            } else {
                animando = false;
                estado();
            }
        }

        function pintar(ahora) {
            if (!ancho || !alto) {
                animando = false;
                return estado();
            }

            ctx.clearRect(0, 0, ancho, alto);

            if (!hayMascara) return seguir();

            const claro = ! document.documentElement.classList.contains('dark');
            const [borde, medio, nucleo] = claro
                ? [canvas.dataset.bordeClaro, canvas.dataset.reveladoClaro, canvas.dataset.nucleoClaro]
                : [canvas.dataset.borde, canvas.dataset.revelado, canvas.dataset.nucleo];
            const base = claro ? BASE_CLARO : BASE_OSCURO;

            // La fase cuenta desde que arrancó este lienzo, no desde que cargó
            // la página: así la primera impresión es siempre la misma. Y avanza
            // lineal: con la marca puesta todo el rato ya no hay tramo vacío
            // que cruzar deprisa.
            const x = quieto
                ? xReposo
                : x0 + (((ahora - inicio) % ciclo) / ciclo) * (x1 - x0);

            // El degradado arranca y termina en el tono base, y fuera de sus
            // topes canvas extiende ese mismo color: de ahí sale la marca
            // siempre puesta, sin pintar una capa aparte debajo.
            cctx.clearRect(0, 0, ancho, alto);
            const luz = cctx.createLinearGradient(x - wr, formaY, x + wr, formaY + dy);
            luz.addColorStop(0, `rgba(${borde},${base})`);
            luz.addColorStop(BASE_HASTA, `rgba(${borde},${base})`);
            luz.addColorStop(claro ? 0.42 : 0.40, `rgba(${medio},${claro ? 0.96 : 0.94})`);
            luz.addColorStop(0.5, `rgba(${nucleo},1)`);
            luz.addColorStop(claro ? 0.58 : 0.60, `rgba(${medio},${claro ? 0.96 : 0.94})`);
            luz.addColorStop(1 - BASE_HASTA, `rgba(${borde},${base})`);
            luz.addColorStop(1, `rgba(${borde},${base})`);
            cctx.fillStyle = luz;
            cctx.fillRect(0, 0, ancho, alto);

            cctx.globalCompositeOperation = 'destination-in';
            cctx.drawImage(capaMascara, 0, 0, ancho, alto);

            // El pie cede borrando la marca, no pintando papel encima: el panel
            // ya no lleva fondo propio y una banda de papel se vería como un
            // parche sobre lo que haya detrás.
            if (cede > 0) {
                const desde = alto * (1 - cede);
                const pie = cctx.createLinearGradient(0, desde, 0, alto);
                pie.addColorStop(0, 'rgba(0,0,0,0)');
                pie.addColorStop(1, 'rgba(0,0,0,1)');
                cctx.globalCompositeOperation = 'destination-out';
                cctx.fillStyle = pie;
                cctx.fillRect(0, desde, ancho, alto - desde);
            }

            cctx.globalCompositeOperation = 'source-over';
            ctx.drawImage(capa, 0, 0, ancho, alto);

            seguir();
        }

        function arrancar() {
            if (animando || quieto || ! canvas.isConnected) return;
            animando = true;
            inicio = performance.now();
            estado();
            requestAnimationFrame(pintar);
        }

        // Quieto, una pasada; en movimiento, el bucle, que arrancar() no
        // duplica. Pintar a mano un lienzo que se mueve abría otro bucle cada
        // vez: con un resize o un cambio de tema iban sumándose.
        function repintar() {
            if (quieto) pintar(performance.now());
            else arrancar();
        }

        // Igual que en la trama: el bucle arranca con lo que haya, y si la
        // máscara llega después solo cambia lo que se dibuja.
        if (medir()) repintar();

        mascara.onload = function () {
            hayMascara = true;
            medir();
            estado();
            repintar();
        };

        if (canvas.dataset.forma) {
            mascara.src = canvas.dataset.forma;
        } else {
            estado();
        }

        const alCambiar = function (e) {
            quieto = e.matches;
            if (quieto) { repintar(); } else { arrancar(); }
        };

        if (consulta.addEventListener) {
            consulta.addEventListener('change', alCambiar);
        } else if (consulta.addListener) {
            consulta.addListener(alCambiar);
        }

        new MutationObserver(repintar).observe(document.documentElement, {
            attributes: true,
            attributeFilter: ['class'],
        });

        let temporizador;
        window.addEventListener('resize', function () {
            clearTimeout(temporizador);
            temporizador = setTimeout(function () { medir(); repintar(); }, 160);
        });
    }

    function arrancar() {
        document.querySelectorAll('[data-zygma-reveal]').forEach(iniciar);
    }

    document.addEventListener('DOMContentLoaded', arrancar);
    document.addEventListener('livewire:navigated', arrancar);

    if (document.readyState !== 'loading') arrancar();
})();
