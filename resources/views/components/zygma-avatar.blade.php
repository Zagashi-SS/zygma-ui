{{--
    La cara de alguien —o de algo con identidad: <x-zygma-avatar>.

    Lo que se ve sale de la primera que haya: `image` pinta el retrato o el
    logotipo, `icon` un dibujo sobre el fondo, y sin ninguna de las dos va la
    inicial de `label`.

    **Es decorativa.** En los 13 usos medidos el nombre va siempre al lado, así
    que anunciarlo otra vez por el lector de pantalla lo dice dos veces. Si
    alguna vez va sola, el nombre se pone en lo que la envuelve.

    `color` es para lo que trae su marca —un banco, un proveedor— y tiñe el
    fondo de la inicial o del icono. No toca al retrato: un color de fondo
    detrás de una foto no se ve, y pisar el degradado sí.
--}}
@props([
    'label' => '',
    'image' => null,
    'icon' => null,
    'color' => null,
    // Cuadrada para lo que no es una persona: un logotipo dentro de un círculo
    // sale recortado por las esquinas.
    'square' => false,
    // xs 20px · sm 28px · md 36px · lg 48px. Son los cuatro que se usan.
    'size' => 'sm',
])

@php
    $medida = in_array($size, ['xs', 'sm', 'md', 'lg'], true) ? $size : 'sm';

    // La primera letra que se ve, no el primer punto de código: una bandera
    // son dos, y una «é» escrita con su acento aparte, también (DUI-67).
    $nombre = trim((string) $label) ?: '?';
    $inicial = mb_strtoupper(function_exists('grapheme_substr') ? (string) grapheme_substr($nombre, 0, 1) : mb_substr($nombre, 0, 1));

    // `image=""` es sin imagen: salía la inicial sin fondo (DUI-67).
    $image = filled($image) ? $image : null;

    // El icono llega como marcado: `svg('lucide-user')` devuelve un
    // `Htmlable` y pasa tal cual, con el mismo contrato que un slot. Un texto
    // se escapa, como `{{ }}`: si no, un texto del usuario usado como icono
    // era un XSS (DUI-2). Para marcado en texto, `new HtmlString(...)`.
    $pinta = fn (mixed $icono): string => $icono instanceof \Illuminate\Contracts\Support\Htmlable
        ? $icono->toHtml()
        : e((string) $icono);

    // Va dentro de un `style`: un color con CSS de más se descarta (DUI-2).
    $color = \Zygma\Ui\Support\Color::css($color);

    // El degradado de marca es para personas. Una cuadrada sin color se queda
    // en el hueco neutro: el naranja detrás de la inicial de un banco dice
    // «esto es nuestro», y no lo es.
    $fondo = match (true) {
        $image !== null => null,
        $color !== null => null,
        $square => 'zygma-avatar-hueco',
        default => 'zygma-avatar-marca',
    };
@endphp

@assets
<style>{!! app('zygma-ui.avatar-styles') !!}</style>
@endassets

<span
    {{ $attributes->class(['zygma-avatar', 'zygma-avatar-'.$medida, 'zygma-avatar-cuadrada' => $square, ...array_filter([$fondo])]) }}
    {{-- El texto contrasta solo con un color que el componente no controla;
         el blanco queda de respaldo donde `contrast-color()` no llegue. --}}
    @if ($color && ! $image) style="background-color: {{ $color }}; color: #fff; color: contrast-color({{ $color }})" @endif
    aria-hidden="true"
>
    @if ($image)
        {{-- Un avatar por fila: los de abajo esperan a que se vean. --}}
        <img src="{{ $image }}" alt="" loading="lazy" decoding="async">
    @elseif ($icon)
        {!! $pinta($icon) !!}
    @else
        {{ $inicial }}
    @endif
</span>
