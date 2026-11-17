{{--
    Un árbol de navegación: carpetas que se abren y se cierran, y hojas que
    llevan a algún sitio. Para un menú lateral, un índice o un explorador de
    documentos.

    Dos dibujos, con `variant`:

      · `guides` · líneas guía conectadas con codo, carpeta abierta o
        cerrada, el contador en un círculo naranja; la entrada activa es una franja
        recta —el degradado de la selección y la barra en el borde— con un
        punto discreto donde el codo la toca. El de un explorador de archivos.
      · `tiles` · cada hoja con su icono en un cuadro teñido de su tono, una
        línea recta, y el contador de la carpeta que contiene la página
        abierta, en sólido. Para pocas entradas con personalidad.

    Los iconos son opcionales: `:icons="false"` los quita todos y deja el
    texto. El de cada entrada es un nombre de blade-icons —'lucide-file'—; sin
    `svg()` en la aplicación se ignora y quedan los de carpeta y archivo, que
    el paquete trae.

    Cada entrada: `label`, y `href` si es hoja o `children` si es carpeta;
    además `icon`, `count`, `tone` (success, warning, danger, info, primary),
    `active` en la página abierta, `open` para forzar una carpeta abierta,
    `navigate` para que el enlace vaya con `wire:navigate` y `new` para
    marcar una hoja recién publicada con un punto.
    Sin `open`, una carpeta empieza abierta si contiene la activa.

    El teclado es el del patrón de árbol de WAI-ARIA: ↑ ↓ se mueven por lo
    visible, → abre una carpeta o baja a su primer hijo, ← la cierra o sube a
    la carpeta, Inicio y Fin van a los extremos, y Enter sigue el enlace o
    abre la carpeta.
--}}
@props([
    'items' => [],
    'variant' => 'guides',
    'icons' => true,
    // El nombre del árbol para un lector de pantalla: «Componentes».
    'label' => null,
])

@php
    $variant = in_array($variant, ['guides', 'tiles'], true) ? $variant : 'guides';

    // Si una carpeta contiene la entrada activa, a cualquier profundidad.
    $contieneActiva = function (array $nodo) use (&$contieneActiva): bool {
        foreach ($nodo['children'] ?? [] as $hijo) {
            if (($hijo['active'] ?? false) || $contieneActiva($hijo)) {
                return true;
            }
        }

        return false;
    };

    $logica = <<<'JS'
    {
        // Una sola entrada del árbol se alcanza con Tab: la activa, o la
        // primera. Desde ella se recorre con las flechas.
        init() {
            const activa = this.$el.querySelector('[aria-current="page"]')?.closest('[role="treeitem"]');
            (activa ?? this.$el.querySelector('[role="treeitem"]'))?.setAttribute('tabindex', '0');
        },
        // Visible es que todas sus carpetas estén abiertas, leído del estado
        // y no de la caja: `x-show` oculta un tick después, y una flecha
        // pulsada justo tras cerrar vería todavía a los hijos.
        visibles() {
            const abierta = (li) => { const padre = li.parentElement.closest('[role="treeitem"]'); return ! padre || (Alpine.$data(padre).abierto && abierta(padre)) };
            return [...this.$el.querySelectorAll('[role="treeitem"]')].filter(abierta);
        },
        ir(li) {
            if (! li) return;
            this.$el.querySelectorAll('[role="treeitem"]').forEach(x => x.setAttribute('tabindex', '-1'));
            li.setAttribute('tabindex', '0');
            // Recién abierta su carpeta, `x-show` aún no la enseña —lo hace en
            // un requestAnimationFrame— y un elemento oculto no toma el foco:
            // el nuestro va a la cola detrás del suyo.
            li.offsetParent === null ? requestAnimationFrame(() => li.focus()) : li.focus();
        },
        teclas(e) {
            const actual = e.target.closest('[role="treeitem"]');
            if (! actual || e.target !== actual) return;
            const lista = this.visibles(), i = lista.indexOf(actual);
            // Del estado, no del atributo: `aria-expanded` se pinta un tick
            // después de abrir, y dos → seguidos abrirían dos veces.
            const carpeta = actual.hasAttribute('aria-expanded'), abierta = carpeta && Alpine.$data(actual).abierto;
            const acciones = {
                ArrowDown: () => this.ir(lista[i + 1]),
                ArrowUp: () => this.ir(lista[i - 1]),
                Home: () => this.ir(lista[0]),
                End: () => this.ir(lista[lista.length - 1]),
                ArrowRight: () => carpeta && (abierta ? this.ir(lista[i + 1]) : Alpine.$data(actual).abierto = true),
                ArrowLeft: () => carpeta && abierta ? Alpine.$data(actual).abierto = false : this.ir(actual.parentElement.closest('[role="treeitem"]')),
                Enter: () => carpeta ? Alpine.$data(actual).abierto = ! abierta : actual.querySelector('a')?.click(),
                ' ': () => carpeta ? Alpine.$data(actual).abierto = ! abierta : actual.querySelector('a')?.click(),
            };
            if (acciones[e.key]) { e.preventDefault(); acciones[e.key]() }
        },
    }
    JS;
@endphp

<ul
    role="tree"
    @if ($label) aria-label="{{ $label }}" @endif
    x-data="{{ $logica }}"
    x-on:keydown="teclas($event)"
    {{ $attributes->class(['zygma-tree text-sm', 'space-y-0.5' => $variant === 'tiles']) }}
>
    @include('zygma-ui::parts.tree-nodes', ['nodos' => $items, 'nivel' => 1, 'variant' => $variant, 'icons' => $icons, 'contieneActiva' => $contieneActiva])
</ul>
