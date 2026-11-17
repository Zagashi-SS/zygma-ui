{{--
    La manija que ensancha o estrecha una columna lateral arrastrando su borde
    interior: la comparten el rail y el inspector, con el lado como parámetro.
    `side` es el borde donde va: `right` en una barra a la izquierda, `left` en
    un panel a la derecha. Arrastrar o pulsar la flecha mueve ese borde.

    El ancho se escribe en `$var` sobre <html>, y la columna lo lee desde su
    `style`. No se escribe en la columna misma: Livewire reescribe sus atributos
    en cada respuesta y un ancho puesto ahí por JS se perdería al primer clic.

    Es una franja propia entre las dos columnas, `| : |`: el filete de la
    columna por fuera, uno suyo por dentro y tres puntos tenues al centro. La
    columna le reserva sus 8px con padding (`lg:pl-2` o `lg:pr-2`), así que el
    contenido nunca queda debajo. Al pasar el cursor, al enfocarla y mientras
    se arrastra, el borde de fuera y los puntos se encienden en primario.

    Pasos de 16px con el teclado y `role="separator"`, como las columnas de
    zygmatables. Sólo desde `lg`: por debajo la barra va arriba a todo lo ancho y
    el panel entra encima.
--}}
@php
    $direccion = $side === 'left' ? -1 : 1;
@endphp

<span
    role="separator"
    aria-orientation="vertical"
    aria-label="{{ $label }}"
    aria-valuemin="{{ $min }}"
    aria-valuemax="{{ $max }}"
    tabindex="0"
    x-data="{
        ancho: null,
        arrastrando: false,
        init() {
            let guardado = 0;
            if (@js($persist)) {
                try { guardado = Number(localStorage.getItem(@js($persist))) } catch (e) {}
            }
            if (guardado) {
                this.poner(guardado);
            } else {
                this.ancho = $el.parentElement.offsetWidth;
            }
        },
        poner(px) {
            this.ancho = Math.round(Math.min({{ $max }}, Math.max({{ $min }}, px)));
            document.documentElement.style.setProperty(@js($var), this.ancho + 'px');
        },
        guardar() {
            if (! @js($persist)) return;
            try { localStorage.setItem(@js($persist), this.ancho) } catch (e) {}
        },
        agarrar(evento) {
            const inicio = evento.clientX;
            const desde = $el.parentElement.offsetWidth;
            const mover = (e) => this.poner(desde + (e.clientX - inicio) * {{ $direccion }});
            const soltar = () => {
                window.removeEventListener('pointermove', mover);
                window.removeEventListener('pointerup', soltar);
                document.body.style.removeProperty('user-select');
                document.body.style.removeProperty('cursor');
                this.arrastrando = false;
                this.guardar();
            };

            this.arrastrando = true;
            document.body.style.userSelect = 'none';
            document.body.style.cursor = 'col-resize';
            window.addEventListener('pointermove', mover);
            window.addEventListener('pointerup', soltar);
        },
        conTeclado(paso) {
            this.poner($el.parentElement.offsetWidth + paso * {{ $direccion }});
            this.guardar();
        },
    }"
    x-bind:aria-valuenow="ancho"
    x-bind:data-dragging="arrastrando"
    x-on:pointerdown.prevent="agarrar($event)"
    x-on:keydown.arrow-left.prevent="conTeclado(-16)"
    x-on:keydown.arrow-right.prevent="conTeclado(16)"
    @class([
        'group absolute inset-y-0 z-10 w-2 cursor-col-resize touch-none border-line bg-panel-alt transition-colors hover:bg-primary-500/8 focus-visible:bg-primary-500/8 focus-visible:outline-none data-dragging:bg-primary-500/8 max-lg:hidden',
        'left-0 border-r' => $side === 'left',
        'right-0 border-l' => $side !== 'left',
    ])
>
    {{-- El borde de fuera encendido: 2px encima del filete de la columna. --}}
    <span @class([
        'pointer-events-none absolute inset-y-0 w-0.5 bg-transparent transition-colors group-hover:bg-primary-500 group-focus-visible:bg-primary-500 group-data-dragging:bg-primary-500',
        'left-0' => $side === 'left',
        'right-0' => $side !== 'left',
    ]) aria-hidden="true"></span>

    <span class="pointer-events-none absolute top-1/2 left-1/2 flex -translate-x-1/2 -translate-y-1/2 flex-col gap-[3px]" aria-hidden="true">
        @for ($i = 0; $i < 3; $i++)
            <span class="size-[3px] rounded-full bg-content-subtle/70 transition-colors group-hover:bg-primary-500 group-focus-visible:bg-primary-500 group-data-dragging:bg-primary-500"></span>
        @endfor
    </span>
</span>
