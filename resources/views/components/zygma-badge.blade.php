{{--
    Una etiqueta corta al lado de un dato. El tratamiento sale de LO QUE
    SIGNIFICA, no del color que apetezca: es la regla D18 de la app de origen, que es
    de donde viene el componente.

    Tres, y sólo tres:

      · SIN `tone` · dato categórico. Contorno fino, texto normal, sin color.
        El parentesco de un contacto no es un estado: no hay bueno ni malo, y
        un color prometería una semántica que el dominio no tiene.

      · CON `tone` · estado normal, uno de varios valores esperados. Contorno
        fino, texto del color y un punto. Informa sin gritar: en una columna
        llena de estados, un fondo tintado la convierte en una mancha.
        `tone="neutral"` es un estado que no pide color —«Inactivo»—: lleva
        punto porque SÍ es un estado, y eso lo separa del dato categórico.

      · CON `tone` y `strong` · estado excepcional, el que pide atención.
        Fondo tintado y sin punto: la presencia la da el fondo. Si todo es
        `strong`, nada lo es.

    El acento de marca no entra: significa selección, no estado.
--}}
@props([
    'tone' => null,
    'strong' => false,
    // Nombre de un icono de blade-icons —'lucide-link'—, no marcado: así
    // llega igual de una variable, como el icono de un parentesco que sale de
    // la base. Ocupa el lugar del punto, en cualquiera de los tres
    // tratamientos. El paquete no obliga a instalar un set de iconos, así que
    // sin `svg()` en la aplicación el nombre se ignora y queda el punto.
    'icon' => null,
])

@php
    // Clases enteras en el `match`: Tailwind compila lo que ve en el código, y
    // `bg-{$tone}/10` no lo ve.
    $clases = match (true) {
        $tone === null => 'border border-line text-content-muted',

        // El borde transparente no se ve, salvo en `forced-colors`: ahí el
        // navegador quita los fondos y la excepcional quedaba en texto pelado,
        // menos visible que la normal (DUI-67). Iguala además su alto.
        (bool) $strong => match ($tone) {
            'success' => 'border border-transparent bg-success/10 text-success',
            'warning' => 'border border-transparent bg-warning/10 text-warning',
            'danger' => 'border border-transparent bg-danger/10 text-danger',
            'info' => 'border border-transparent bg-info/10 text-info',
            default => 'border border-transparent bg-panel-alt text-content-muted',
        },

        default => match ($tone) {
            'success' => 'border border-line text-success',
            'warning' => 'border border-line text-warning',
            'danger' => 'border border-line text-danger',
            'info' => 'border border-line text-info',
            default => 'border border-line text-content-muted',
        },
    };

    // El nombre sale de la base, uno por fila: uno viejo o vacío lanzaba y
    // tumbaba la página (DUI-67). Cae al punto, como sin `svg()`.
    try {
        $icono = filled($icon) && function_exists('svg')
            ? svg($icon, 'size-3 shrink-0', ['aria-hidden' => 'true'])
            : null;
    } catch (\Throwable) {
        $icono = null;
    }

    // Una pastilla con estado abre siempre con algo: su icono o el punto.
    $punto = $icono === null && $tone !== null && ! $strong;
@endphp

<span {{ $attributes->class([
    'inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2 py-0.5 text-xs font-medium',
    $clases,
]) }}>
    @if ($icono)
        {{ $icono }}
    @elseif ($punto)
        {{-- `currentColor` para que el punto y el texto no puedan divergir. --}}
        <span class="size-1.5 shrink-0 rounded-full bg-current" aria-hidden="true"></span>
    @endif

    {{-- En su caja, para que un `truncate` en la pastilla ponga la elipsis:
         en un `inline-flex`, el texto suelto no la toma. --}}
    <span class="min-w-0 truncate">{{ $slot }}</span>
</span>