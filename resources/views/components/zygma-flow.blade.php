{{--
    Un visor de flujos: el grafo se escribe en PHP y el dibujo sale colocado.

    El reparto es el punto: dagre decide en qué capa va cada nodo, en qué orden
    dentro de la capa y por dónde pasa cada arista, y devuelve coordenadas y
    puntos de quiebre. Aquí sólo se traducen a CSS y a un `<path>`.

    Los nodos se pintan ANTES de colocarlos, invisibles y en el origen: su
    tamaño lo decide el texto, y dagre necesita el tamaño para decidir dónde
    van. Medir antes de pintar es el mismo patrón que la caja del menú.

    Es el único componente del paquete que inyecta una librería de terceros:
    dagre son 17 KB comprimidos que van dentro del bundle, inyectados una
    sola vez por página aunque haya diez flujos. Se pagan en las páginas que
    pintan un flujo y en ninguna más, y a cambio no hay nada que instalar.
--}}
@props([
    'nodos' => [],
    'aristas' => [],
    'direccion' => 'TB',
    'vista' => 'tarjeta',
    'ramas' => [],
])

@assets
<style>{!! app('zygma-ui.flow-styles') !!}</style>
@endassets
@assets
<script>{!! app('zygma-ui.dagre') !!}</script>
<script>{!! app('zygma-ui.flow') !!}</script>
@endassets

@php
    $compacta = $vista === 'compacta';

    // Los identificadores viajan como cadena para que casen con los `data-nodo`.
    $datos = [
        'nodos' => array_map(fn ($n) => ['id' => (string) $n['id']], $nodos),
        'aristas' => array_map(fn ($a) => [
            'desde' => (string) $a['desde'],
            'hasta' => (string) $a['hasta'],
            'etiqueta' => $a['etiqueta'] ?? null,
        ], $aristas),
        'direccion' => $direccion,
        // En la vista compacta dagre mide el cuadrado y no el rótulo —eso es
        // lo que hace que las líneas toquen la caja— así que el hueco del
        // rótulo hay que reservarlo aquí: desborda unos 28 px por lado y unos
        // 40 por debajo, y ese es el aire que piden estas dos cifras.
        'separacion' => $compacta ? ['nodos' => 72, 'capas' => 112] : ['nodos' => 28, 'capas' => 72],
        // Sólo el tono: el color lo resuelve el CSS desde `--ui-{tono}`, que
        // sí existe en tiempo de ejecución. Los `--color-*` de `@theme inline`
        // los sustituye el compilador y en el navegador no queda ninguno.
        'ramas' => array_map(fn (array $r): string => $r['tono'], $ramas),
        // Los nodos con botón. La señal de una aprobación no atraviesa otra
        // compuerta cerrada.
        'compuertas' => array_values(array_map(
            fn (array $n): string => (string) $n['id'],
            array_filter($nodos, fn (array $n): bool => isset($n['accion'])),
        )),
    ];

    // Un id por lienzo: cinco `<svg>` en la misma página con el mismo id de
    // marcador dejan al navegador resolviendo `url(#…)` contra el primero que
    // encuentre, y el color de la punta deja de seguir a su línea. Sale del
    // grafo y no del reloj, para que cada render dé el mismo HTML.
    // ponytail: dos flujos idénticos comparten id, y solo estorba si el
    // primero está oculto; si pasa, sumar al hash el `id` de la raíz.
    $punta = 'zygma-punta-'.hash('crc32b', json_encode($datos));

    // Todo lo que entra en una expresión de Alpine pasa por aquí: escapado
    // para JavaScript, y no para HTML, que es lo que hace `{{ }}`.
    $js = fn (mixed $valor): \Illuminate\Support\Js => \Illuminate\Support\Js::from((string) $valor);

    // El dibujo va oculto al lector; esto es lo que dice, en una lista.
    $tituloDe = array_column(array_map(fn (array $n): array => [(string) $n['id'], $n['titulo'] ?? (string) $n['id']], $nodos), 1, 0);
    $conexiones = array_map(fn (array $a): string => __('zygma-ui::flow.conexion', [
        'desde' => $tituloDe[(string) $a['desde']] ?? (string) $a['desde'],
        'hasta' => $tituloDe[(string) $a['hasta']] ?? (string) $a['hasta'],
    ]).(isset($a['etiqueta']) ? " ({$a['etiqueta']})" : ''), $aristas);

    // Qué estado pinta cada nodo cuando la señal le llega: el que tiene el
    // botón pasa a `ok`; los que esperaban aguas abajo, a `corriendo`. Se
    // calcula aquí y se renderizan los dos estados; Alpine enseña uno.
    $salidasDe = [];
    foreach ($aristas as $a) {
        $salidasDe[(string) $a['desde']][] = (string) $a['hasta'];
    }
    $estadoDe = array_column(array_map(fn (array $n): array => [(string) $n['id'], $n['estado'] ?? null], $nodos), 1, 0);
    $alternativa = [];
    foreach ($datos['compuertas'] as $compuerta) {
        $alternativa[$compuerta] = 'ok';
        $cola = [$compuerta];
        while ($cola) {
            foreach ($salidasDe[array_shift($cola)] ?? [] as $siguiente) {
                if (isset($alternativa[$siguiente]) || in_array($siguiente, $datos['compuertas'], true)) {
                    continue;
                }
                $cola[] = $siguiente;
                if (in_array($estadoDe[$siguiente] ?? null, ['inactivo', 'espera'], true)) {
                    $alternativa[$siguiente] = 'corriendo';
                }
            }
        }
    }

    // Los botones van en el nodo que bifurca, y ese nodo no hay que
    // declararlo: es de donde salen las aristas con rama. Un control que
    // decide el camino, puesto en el punto donde el camino se decide.
    $decide = collect($aristas)->firstWhere(fn (array $a): bool => isset($a['rama']))['desde'] ?? null;

    // Las clases del botón activo, escritas enteras por lo de siempre.
    $botonRama = fn (string $tono): string => match ($tono) {
        'success' => 'bg-success/15 text-success',
        'danger' => 'bg-danger/15 text-danger',
        'info' => 'bg-info/15 text-info',
        default => 'bg-warning/15 text-warning',
    };

    // Dos ejes distintos, y un nodo puede llevar los dos: el TIPO dice qué es
    // el paso —un evento, una decisión, un final— y el ESTADO dice en qué
    // punto está su ejecución. Un flujo que sólo documenta usa el primero.
    $tono = fn (?string $tipo): ?string => match ($tipo) {
        'evento' => 'info',
        'decision' => 'warning',
        'fin' => 'success',
        'error' => 'danger',
        default => null,
    };

    // El cuadrado de la vista compacta se tiñe por su cuenta: es el propio
    // nodo y no lleva azulejo dentro.
    $texto = fn (?string $tono): string => match ($tono) {
        'info' => 'text-info',
        'warning' => 'text-warning',
        'success' => 'text-success',
        'danger' => 'text-danger',
        default => 'text-content-muted',
    };

    // Las clases se escriben enteras y no se componen: Tailwind genera a
    // partir del código fuente, así que `bg-{$color}/10` no existiría.
    $chip = fn (?string $e): string => match ($e) {
        'ok' => 'bg-success/10 text-success ring-success/25',
        'error' => 'bg-danger/10 text-danger ring-danger/25',
        'espera' => 'bg-warning/10 text-warning ring-warning/25',
        'corriendo' => 'bg-info/10 text-info ring-info/25',
        default => 'bg-panel-alt text-content-muted ring-line',
    };

    // El borde teñido es sólo de la vista compacta: en la tarjeta ya lo dice
    // el chip del pie, y dos señales del mismo dato compiten.
    $marco = fn (?string $e): string => match ($e) {
        'ok' => 'border-success/40',
        'error' => 'border-danger/50',
        'espera' => 'border-warning/55',
        'corriendo' => 'border-info/50',
        default => 'border-line',
    };

    // Los cuatro trazos que puede llevar una arista, y lo que dice cada uno.
    // La leyenda de la página lee esta misma lista, así que no hay forma de
    // añadir un trazo y olvidarse de explicarlo.
    $trazo = fn (?string $t): string => match ($t) {
        'punteado' => 'zygma-arista zygma-arista--punteado',
        'debil' => 'zygma-arista zygma-arista--debil',
        'vivo' => 'zygma-arista zygma-arista--vivo',
        default => 'zygma-arista',
    };

    $iconoEstado = fn (?string $e): string => match ($e) {
        'ok' => 'check',
        'error' => 'x',
        'espera' => 'clock',
        'corriendo' => 'loader-circle',
        'omitido' => 'minus',
        default => 'circle-dashed',
    };

    // ── Iconos ───────────────────────────────────────────────────────────
    // Van incrustados y no importados, que es la regla del paquete: el icono
    // que se deduce de los props lo pone el componente. Estos se deducen —los
    // seis del estado de un nodo y los tres de la barra—, así que no hay nada
    // que preguntarle a quien escribe el flujo. Son de Lucide (ISC).
    $lucide = [
        'check' => '<path d="M20 6 9 17l-5-5"/>',
        'x' => '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
        'clock' => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
        'loader-circle' => '<path d="M21 12a9 9 0 1 1-6.219-8.56"/>',
        'minus' => '<path d="M5 12h14"/>',
        'circle-dashed' => '<path d="M10.1 2.182a10 10 0 0 1 3.8 0"/><path d="M13.9 21.818a10 10 0 0 1-3.8 0"/><path d="M17.609 3.721a10 10 0 0 1 2.69 2.7"/><path d="M2.182 13.9a10 10 0 0 1 0-3.8"/><path d="M20.279 17.609a10 10 0 0 1-2.7 2.69"/><path d="M21.818 10.1a10 10 0 0 1 0 3.8"/><path d="M3.721 6.391a10 10 0 0 1 2.7-2.69"/><path d="M6.391 20.279a10 10 0 0 1-2.69-2.7"/>',
        'plus' => '<path d="M5 12h14"/><path d="M12 5v14"/>',
        'maximize' => '<path d="M8 3H5a2 2 0 0 0-2 2v3"/><path d="M21 8V5a2 2 0 0 0-2-2h-3"/><path d="M3 16v3a2 2 0 0 0 2 2h3"/><path d="M16 21h3a2 2 0 0 0 2-2v-3"/>',
        'circle' => '<circle cx="12" cy="12" r="10"/>',
    ];

    $pinta = fn (string $nombre, string $clases): string => '<svg class="'.e($clases).'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$lucide[$nombre].'</svg>';

    // El del nodo es el otro caso: lo elige quien escribe el flujo, así que
    // llega como SVG ya pintado —`svg('lucide-user-plus')`, o lo que sea que
    // dibuje uno— y aquí sólo se le da tamaño, que es lo que el consumidor no
    // puede saber porque cambia con la vista. Sin icono, el disco.
    $svgNodo = function (array $nodo): string {
        $icono = $nodo['icono'] ?? null;

        // Un `Htmlable` —es lo que devuelve `svg()`— pasa tal cual, con el
        // mismo contrato que un slot. Un texto se escapa, como `{{ }}`: si no,
        // un texto del usuario usado como icono era un XSS (DUI-2). Para
        // marcado en texto, `new HtmlString(...)`.
        return $icono instanceof \Illuminate\Contracts\Support\Htmlable
            ? $icono->toHtml()
            : e((string) $icono);
    };

    // Sólo para el cuadrado de la vista compacta, que es el nodo entero y no
    // lleva azulejo: en las otras dos vistas el icono va en un <x-zygma-tile>.
    $iconoNodo = fn (array $nodo, string $clases): string => '<span class="zygma-flow-icono '.e($clases).'">'.($svgNodo($nodo) ?: $pinta('circle', '')).'</span>';
@endphp

<div
    x-data="zygmaFlow(@js($datos))"
    :style="estiloRama"
    {{ $attributes->merge(['role' => 'group', 'aria-label' => __('zygma-ui::flow.label')])->class(['zygma-lienzo relative overflow-clip rounded-2xl border border-line']) }}
>
    <ul class="sr-only">
        @foreach ($conexiones as $conexion)
            <li>{{ $conexion }}</li>
        @endforeach
    </ul>

    <div
        x-ref="marco"
        {{-- `touch-pan-y`: un dedo en vertical desplaza la página, y el
             diagrama se mueve en horizontal o con la barra (DUI-74). Con
             `touch-none`, un dedo encima dejaba la página quieta. --}}
        class="h-full w-full touch-pan-y"
        :class="arrastrando ? 'cursor-grabbing' : 'cursor-grab'"
        @pointerdown="empezar($event)"
        @pointermove="mover($event)"
        @pointerup="soltar($event)"
        @pointercancel="soltar($event)"
        @wheel="rueda($event)"
    >
        <div
            class="absolute left-0 top-0 origin-top-left"
            :style="`transform: translate(${vista.x}px, ${vista.y}px) scale(${vista.k})`"
        >
            {{-- Las aristas van debajo: una línea que cruza por encima de una
                 caja se lee como un tachón. --}}
            <svg
                class="pointer-events-none absolute left-0 top-0 overflow-visible"
                :width="lienzo.ancho" :height="lienzo.alto"
                aria-hidden="true"
            >
                <defs>
                    {{-- Un punto y no una flecha. La dirección ya la dicen el
                         reparto en capas y el guion del trazo vivo, así que la
                         punta sólo tiene que decir dónde acaba la línea, y un
                         disco lo hace sin clavar una cuña en el borde.

                         `context-stroke` es lo que hace que el punto herede el
                         color de SU línea: sin él, una rama elegida se pondría
                         de color y sus puntos se quedarían grises. --}}
                    <marker id="{{ $punta }}" viewBox="0 0 10 10" refX="5" refY="5"
                            markerWidth="3.6" markerHeight="3.6">
                        <circle cx="5" cy="5" r="3.4" fill="context-stroke" />
                    </marker>
                </defs>

                {{-- Una `<path>` por arista, escritas por Blade y no por un
                     `x-for`: un `<template>` dentro de un `<svg>` no lo parsea
                     el navegador —el modelo de contenido de SVG no lo admite—
                     y Alpine se queda sin nada que clonar. El número de
                     aristas se conoce aquí, así que no hace falta. --}}
                @foreach ($aristas as $i => $arista)
                    <path
                        :d="rutas[{{ $i }}]?.d ?? ''"
                        class="{{ $trazo($arista['trazo'] ?? null) }}"
                        :class="{
                            'zygma-elegido': rama && enCamino({{ $js($arista['rama'] ?? '') }}),
                            'zygma-apagado': rama && ! enCamino({{ $js($arista['rama'] ?? '') }}),
                            'zygma-encendido': encendida({{ $i }}),
                        }"
                        marker-end="url(#{{ $punta }})"
                    />

                    {{-- El haz: un tramo corto y brillante que recorre la
                         arista de principio a fin. `pathLength="100"` normaliza
                         la longitud, así que la misma animación sirve para una
                         arista de 60 px y para una de 600. Existe en todas: se
                         ve en las vivas, y en las que enciende una aprobación. --}}
                    @php $viva = ($arista['trazo'] ?? null) === 'vivo'; @endphp
                    <path
                        :d="rutas[{{ $i }}]?.d ?? ''"
                        pathLength="100"
                        class="zygma-haz"
                        x-show="{{ $viva ? 'true' : 'false' }} || encendida({{ $i }})"
                        @unless ($viva) x-cloak @endunless
                        :class="{
                            'zygma-elegido': rama && enCamino({{ $js($arista['rama'] ?? '') }}),
                            'zygma-apagado': rama && ! enCamino({{ $js($arista['rama'] ?? '') }}),
                            'zygma-encendido': encendida({{ $i }}),
                        }"
                    />
                @endforeach
            </svg>

            {{-- Las etiquetas, fuera del SVG: así son HTML normal y heredan la
                 tipografía y los tokens como cualquier otra cosa. --}}
            @foreach ($aristas as $i => $arista)
                @isset($arista['etiqueta'])
                    <span
                        x-show="rutas[{{ $i }}]"
                        x-cloak
                        aria-hidden="true"
                        class="zygma-nodo absolute -translate-x-1/2 -translate-y-1/2 whitespace-nowrap rounded-full bg-panel px-2 py-0.5 text-[0.6875rem] font-medium text-content-muted ring-1 ring-line"
                        :class="{ 'zygma-apagado': rama && ! enCamino({{ $js($arista['rama'] ?? '') }}) }"
                        :style="rutas[{{ $i }}] ? `left: ${rutas[{{ $i }}].x}px; top: ${rutas[{{ $i }}].y}px` : ''"
                    >{{ $arista['etiqueta'] }}</span>
                @endisset
            @endforeach

            {{-- Los nodos. Nacen en el origen y sin opacidad: se miden ahí y
                 se colocan cuando dagre ha dicho dónde. --}}
            @foreach ($nodos as $nodo)
                @php
                    $estado = $nodo['estado'] ?? null;
                    $rotulo = $estado ? __('zygma-ui::flow.estados.'.$estado) : null;
                    $idJs = $js($nodo['id']);
                    $alterno = $alternativa[(string) $nodo['id']] ?? null;
                    $alEncender = match ($alterno) {
                        'ok' => 'zygma-nodo-aprobado',
                        'corriendo' => 'zygma-nodo-vivo zygma-nodo-corriendo',
                        default => 'zygma-nodo-corriendo',
                    };
                @endphp

                <div
                    data-nodo="{{ $nodo['id'] }}"
                    class="zygma-nodo absolute left-0 top-0"
                    :style="cajas[{{ $idJs }}]
                        ? `transform: translate(${cajas[{{ $idJs }}].x}px, ${cajas[{{ $idJs }}].y}px)`
                        : ''"
                    :class="{
                        'opacity-0': ! colocado,
                        'zygma-apagado': colocado && rama && ! enCamino({{ $js($nodo['rama'] ?? '') }}),
                    }"
                >
                    @if ($compacta && isset($nodo['accion']))
                        {{-- La excepción de la vista compacta: un paso que
                             espera a una persona necesita sitio para el botón,
                             y se gana el ancho por eso y sólo por eso. --}}
                        <div :class="{ 'zygma-nodo-elegido': rama && enCamino({{ $js($nodo['rama'] ?? '') }}), '{{ $alEncender }}': encendido({{ $idJs }}) }" class="relative flex w-64 items-center gap-2.5 rounded-2xl border bg-panel p-2 shadow-sm {{ $marco($estado) }} {{ $estado === 'corriendo' ? 'zygma-nodo-vivo' : '' }}">
                            <x-zygma-tile :tone="$tono($nodo['tipo'] ?? null)" size="md">{!! $svgNodo($nodo) !!}</x-zygma-tile>
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-mono text-xs font-medium text-content">{{ $nodo['titulo'] }}</p>
                                @isset($nodo['detalle'])
                                    <p class="truncate text-[0.6875rem] text-content-subtle">{{ $nodo['detalle'] }}</p>
                                @endisset
                            </div>
                            {{-- La compuerta. Pulsar abre el paso: la señal sigue
                                 aguas abajo, el botón da paso a la insignia de
                                 aprobado y se emite `zygma-flow-accion` con el id.
                                 Desde Livewire, `x-on:zygma-flow-accion="$wire.aprobar($event.detail.nodo)"`. --}}
                            <x-zygma-btn type="button" variant="ghost" class="border border-line"
                                        x-show="! encendido({{ $idJs }})"
                                        x-on:click="aprobar({{ $idJs }})">
                                {{ $nodo['accion'] }}
                            </x-zygma-btn>
                            <span x-cloak x-show="encendido({{ $idJs }})" data-aprobado tabindex="-1"
                                  class="inline-flex shrink-0 items-center gap-1 rounded-full px-2 py-0.5 text-[0.6875rem] font-medium ring-1 {{ $chip('ok') }}">
                                {!! $pinta($iconoEstado('ok'), 'size-3') !!}
                                {{ __('zygma-ui::flow.estados.ok') }}
                            </span>
                        </div>
                    @elseif ($compacta)
                        {{-- El rótulo va en `absolute` y eso no es cosmética:
                             lo que dagre mide es este contenedor, y con el
                             rótulo dentro del flujo medía 144x96 en vez de
                             56x56. Las líneas terminaban en el borde de esa
                             caja invisible, o sea a 44 px del cuadrado, y el
                             grafo salía sin conectar. Fuera del flujo, la caja
                             ES el cuadrado y las líneas lo tocan. --}}
                        <div class="relative size-14">
                            <div :class="{ 'zygma-nodo-elegido': rama && enCamino({{ $js($nodo['rama'] ?? '') }}), '{{ $alEncender }}': encendido({{ $idJs }}) }" class="grid size-full place-items-center rounded-2xl border bg-panel shadow-sm {{ $marco($estado) }} {{ $texto($tono($nodo['tipo'] ?? null)) }} {{ $estado === 'corriendo' ? 'zygma-nodo-vivo' : '' }}">
                                {!! $iconoNodo($nodo, 'size-6') !!}
                            </div>

                            @if ($estado)
                                <span
                                    class="absolute -bottom-1 -right-1 z-10 grid size-5 place-items-center rounded-full ring-2 ring-canvas {{ $chip($estado) }}"
                                    title="{{ $rotulo }}"
                                    @if ($alterno) x-show="! encendido({{ $idJs }})" @endif
                                >
                                    {!! $pinta($iconoEstado($estado), 'size-3') !!}
                                    <span class="sr-only">{{ $rotulo }}</span>
                                </span>
                            @endif

                            @if ($alterno)
                                {{-- El estado al que pasa cuando la señal le llega. --}}
                                <span
                                    x-cloak x-show="encendido({{ $idJs }})"
                                    class="absolute -bottom-1 -right-1 z-10 grid size-5 place-items-center rounded-full ring-2 ring-canvas {{ $chip($alterno) }}"
                                    title="{{ __('zygma-ui::flow.estados.'.$alterno) }}"
                                >
                                    {!! $pinta($iconoEstado($alterno), 'size-3') !!}
                                    <span class="sr-only">{{ __('zygma-ui::flow.estados.'.$alterno) }}</span>
                                </span>
                            @endif

                            <div class="absolute left-1/2 top-full w-28 -translate-x-1/2 pt-2 text-center">
                                <p class="font-mono text-xs font-medium leading-tight text-content">{{ $nodo['titulo'] }}</p>
                                @isset($nodo['detalle'])
                                    <p class="mt-0.5 text-[0.6875rem] leading-snug {{ $estado === 'error' ? 'text-danger' : 'text-content-subtle' }}">{{ $nodo['detalle'] }}</p>
                                @endisset
                            </div>
                        </div>
                    @else
                        <div :class="{ 'zygma-nodo-elegido': rama && enCamino({{ $js($nodo['rama'] ?? '') }}) }" class="relative w-60 rounded-2xl border border-line bg-panel shadow-sm {{ $estado === 'corriendo' ? 'zygma-nodo-vivo' : '' }}">
                            <div class="flex items-start gap-2.5 px-3 py-2.5">
                                <x-zygma-tile :tone="$tono($nodo['tipo'] ?? null)" size="sm">{!! $svgNodo($nodo) !!}</x-zygma-tile>
                                <div class="min-w-0 pt-0.5">
                                    <p class="text-sm font-medium leading-tight text-content">{{ $nodo['titulo'] }}</p>
                                    @isset($nodo['detalle'])
                                        <p class="mt-0.5 text-xs leading-snug text-content-subtle">{{ $nodo['detalle'] }}</p>
                                    @endisset
                                </div>
                            </div>

                            @if ($ramas && $decide !== null && (string) $nodo['id'] === (string) $decide)
                                {{-- Los botones no son un control del lienzo
                                     sino del proceso, así que viven donde el
                                     proceso se bifurca y no en una barra
                                     flotante: lo que se pulsa está en la
                                     pregunta que se está respondiendo. --}}
                                <div class="flex flex-wrap gap-1 border-t border-line p-2">
                                    @foreach ($ramas as $clave => $r)
                                        <button
                                            type="button"
                                            @click="elegir({{ $js($clave) }})"
                                            :aria-pressed="rama === {{ $js($clave) }}"
                                            class="cursor-pointer rounded-lg px-2 py-1 text-xs font-medium ring-1 transition-colors"
                                            :class="rama === {{ $js($clave) }}
                                                ? '{{ $botonRama($r['tono']) }} ring-transparent'
                                                : 'text-content-muted ring-line hover:bg-panel-alt hover:text-content'"
                                        >{{ $r['rotulo'] }}</button>
                                    @endforeach
                                </div>
                            @endif

                            @if (isset($nodo['pie']) || $estado)
                                <div class="flex items-center justify-between gap-2 border-t border-line px-3 py-1.5">
                                    <span class="truncate font-mono text-[0.6875rem] text-content-muted">{{ $nodo['pie'] ?? '' }}</span>

                                    @if ($estado)
                                        <span class="inline-flex shrink-0 items-center gap-1 rounded-full px-2 py-0.5 text-[0.6875rem] font-medium ring-1 {{ $chip($estado) }}">
                                            {!! $pinta($iconoEstado($estado), 'size-3') !!}
                                            {{ $rotulo }}
                                        </span>
                                    @endif
                                </div>
                            @endif
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    </div>

    {{-- La pista de la rueda: sale cuando la rueda sola pasa de largo hacia
         la página, como en un mapa incrustado. --}}
    <p x-show="pista" x-cloak x-transition.opacity.duration.150ms aria-hidden="true"
       class="pointer-events-none absolute inset-x-0 top-3 mx-auto w-fit rounded-lg bg-content/85 px-3 py-1.5 text-xs font-medium text-content-invert shadow-sm"
       x-text="@js(__('zygma-ui::flow.wheel_hint')).replace(':tecla', () => /Mac|iPhone|iPad/.test(navigator.platform) ? '⌘' : 'Ctrl')"></p>

    {{-- La barra. Abajo a la izquierda, como en todo lienzo que se pueda
         mover: es donde no tapa el contenido al ampliarlo. --}}
    <div class="absolute bottom-3 left-3 flex items-center gap-0.5 rounded-xl border border-line bg-panel p-1 shadow-sm">
        <button type="button" @click="acercar(1 / 1.2)" aria-label="{{ __('zygma-ui::flow.zoom_out') }}"
                class="grid size-7 cursor-pointer place-items-center rounded-lg text-content-muted transition-colors hover:bg-panel-alt hover:text-content">
            {!! $pinta('minus', 'size-4') !!}
        </button>
        <span class="w-12 text-center font-mono text-xs tabular-nums text-content-muted" x-text="porcentaje + '%'"></span>
        <button type="button" @click="acercar(1.2)" aria-label="{{ __('zygma-ui::flow.zoom_in') }}"
                class="grid size-7 cursor-pointer place-items-center rounded-lg text-content-muted transition-colors hover:bg-panel-alt hover:text-content">
            {!! $pinta('plus', 'size-4') !!}
        </button>
        <span class="mx-1 h-4 w-px bg-line"></span>
        <button type="button" @click="encuadrar()" aria-label="{{ __('zygma-ui::flow.fit') }}"
                class="grid size-7 cursor-pointer place-items-center rounded-lg text-content-muted transition-colors hover:bg-panel-alt hover:text-content">
            {!! $pinta('maximize', 'size-4') !!}
        </button>
    </div>
</div>
