{{--
    Elegir uno de unos pocos, con todos a la vista: la vista de una lista, el
    rango de un informe, el estado de un borrador. Cuando las opciones no
    caben a la vista, eso es un desplegable y no esto.

    Por dentro son radios nativos con la etiqueta encima. De ahí salen gratis
    las flechas del teclado, un solo punto de tabulación para todo el grupo y
    `wire:model`, sin que el paquete tenga que saber de Livewire ni traer una
    línea de JavaScript.
--}}
@props([
    'options' => [],
    // El `name` de los radios. Dos segmentados en la misma pantalla necesitan
    // nombres distintos o se pisan la selección.
    'name' => null,
    'value' => null,
    'size' => 'sm',
    'label' => null,
    // `segmented` es una pista con una ficha, para unas pocas opciones en una
    // línea. `pills` son piezas sueltas que envuelven, para cuando son muchas.
    'variant' => 'segmented',
    // Solo para `pills`: la píldora se queda con el icono y el rótulo pasa a
    // `sr-only`. Es el selector de icono de una cuenta o de un parentesco.
    'iconsOnly' => false,
])

@php
    $uid = $name ?? 'zygma-segmented-'.Str::random(6);

    $pildoras = $variant === 'pills';

    // Las píldoras NO llevan `zygma-group`: no son una pieza única, así que
    // ninguna de sus reglas de marco y redondeo hay que deshacerla después.
    $contenedor = $pildoras
        ? ['zygma-pildoras', 'zygma-pildoras-iconos' => $iconsOnly]
        : ['zygma-group zygma-segmented'];

    // El catálogo admite las dos formas con las que llega: el mapa corto
    // —`['grid' => 'Grid']`— y la lista de pares, que es donde caben el icono
    // y el enlace.
    $opciones = [];
    foreach ($options as $clave => $opcion) {
        $opciones[] = is_array($opcion)
            ? [
                'value' => (string) ($opcion['value'] ?? $clave),
                'label' => (string) ($opcion['label'] ?? ''),
                'icon' => $opcion['icon'] ?? null,
                'href' => $opcion['href'] ?? null,
            ]
            : ['value' => (string) $clave, 'label' => (string) $opcion, 'icon' => null, 'href' => null];
    }

    // El icono llega como marcado —`svg('lucide-grid')` devuelve un
    // `Htmlable`— o ya en texto. Ninguno se escapa: es SVG que el consumidor
    // aporta a propósito, con el mismo contrato que un slot.
    $pinta = fn (mixed $icono): string => $icono instanceof \Illuminate\Contracts\Support\Htmlable
        ? $icono->toHtml()
        : e((string) $icono);
@endphp

@once('zygma-ui-group-styles')
<style>{!! app('zygma-ui.group-styles') !!}</style>
@endonce

<div
    {{ $attributes->whereDoesntStartWith('wire:')->class([...$contenedor, $size === 'md' ? 'zygma-group-md' : 'zygma-group-sm']) }}
    role="radiogroup"
    @if ($label) aria-label="{{ $label }}" @endif
>
    @foreach ($opciones as $opcion)
        @if ($opcion['href'])
            {{-- Una opción con destino es un enlace, no un radio: lo que
                 cambia es la página, y eso se comparte, se abre en otra
                 pestaña y vuelve con el botón de atrás. --}}
            <a
                href="{{ \Zygma\Ui\Support\Url::safe($opcion['href']) ?? '#' }}"
                class="zygma-segmento"
                @if ((string) $value === $opcion['value']) aria-current="page" @endif
            >
                @isset($opcion['icon']){!! $pinta($opcion['icon']) !!}@endisset
                @if ($iconsOnly)
                    {{-- Escondido a la vista y presente para el lector de
                         pantalla: una píldora con solo un icono dentro no
                         tiene nombre accesible. --}}
                    <span class="sr-only">{{ $opcion['label'] }}</span>
                @else
                    {{ $opcion['label'] }}
                @endif
            </a>
        @else
            <label class="zygma-segmento">
                {{-- Escondido para la vista y presente para el teclado y para
                     el lector de pantalla: `sr-only` y no `display:none`, que
                     lo sacaría del grupo de radios. --}}
                <input
                    type="radio"
                    class="sr-only"
                    name="{{ $uid }}"
                    value="{{ $opcion['value'] }}"
                    @checked((string) $value === $opcion['value'])
                    {{ $attributes->whereStartsWith('wire:') }}
                >
                @isset($opcion['icon']){!! $pinta($opcion['icon']) !!}@endisset
                @if ($iconsOnly)
                    {{-- Escondido a la vista y presente para el lector de
                         pantalla: una píldora con solo un icono dentro no
                         tiene nombre accesible. --}}
                    <span class="sr-only">{{ $opcion['label'] }}</span>
                @else
                    {{ $opcion['label'] }}
                @endif
            </label>
        @endif
    @endforeach
</div>
