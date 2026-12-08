{{--
    Elegir a alguien de una lista con cara: <x-zygma-roster>.

    Cada fila lleva retrato, nombre y una línea que sitúa a quien la lleva.
    Sale de `contact-select` de la app de origen, repetido en siete formularios —«¿de
    quién es este movimiento?», «¿a nombre de quién va la cuenta?»—, y de que
    ni el desplegable ni el pliegue sirven para eso: los dos miden una línea de
    texto por fila, y una cara no cabe en una línea de texto.

    Por dentro son radios nativos con la etiqueta encima, como
    <x-zygma-segmented>. De ahí salen gratis las flechas del teclado, un solo
    punto de tabulación para toda la lista y `wire:model`, sin que el paquete
    traiga una línea de JavaScript ni tenga que saber de Livewire. Con
    `multiple` son casillas y el valor viaja como array.

    `options` acepta la lista plana o la agrupada, igual que <x-zygma-select>:

        [['value' => 3, 'label' => 'Ana Sofía', 'note' => 'Hermana']]

        [['label' => 'Familia', 'options' => [...]]]

    Y de cada opción usa, todas opcionales menos las dos primeras:

        value  label  note  tag  image  icon  color

    La cara sale de la primera que haya: `image` pinta el retrato, `icon` un
    dibujo sobre el fondo, y sin ninguna de las dos va la inicial del nombre.
    `color` tiñe el fondo de esas dos últimas.

    Para dejar la lista sin elegir no hay prop: se declara la opción vacía,
    `['value' => '', 'label' => 'Cualquiera']`, y así el vacío es el que el
    consumidor sabe que aguanta su propiedad —cadena o `null`—, que es
    justo lo que un botón de limpiar dentro del paquete no puede adivinar.
--}}
@props([
    'label' => null,
    'hint' => null,
    'options' => [],
    // Las filas que se ven de golpe. El alto sale de aquí y no del número de
    // opciones: buscar no puede mover lo que hay debajo.
    'rows' => 5,
    'multiple' => false,
    'searchable' => true,
    'searchPlaceholder' => null,
    'emptyText' => null,
    // Cuadrada para lo que no es una persona: el logotipo de una marca dentro
    // de un círculo sale recortado por las esquinas.
    'square' => false,
    // A sangre: sin caja propia, para cuando el roster ES la lista de su
    // contenedor —una columna de filtros— y no un campo de un formulario.
    'flush' => false,
    'id' => null,
    'required' => false,
])

@php
    // Enlace, id y error salen de `Support\Campo`, el mismo para todos los campos (DUI-55).
    $pieza = \Zygma\Ui\Support\Campo::de($attributes, 'zygma-roster', $id, $errors ?? null, xModel: false);
    $uid = $pieza->id;
    $errors ??= new \Illuminate\Support\ViewErrorBag;
    $conError = $pieza->error !== null;
    $describe = $pieza->describe($hint);

    // El catálogo se normaliza aquí, en PHP, y no en el navegador: la fila la
    // pinta Blade, así que a JavaScript sólo le llega el texto por el que se
    // busca.
    $normaliza = function (mixed $opcion, int|string $clave): array {
        $fila = is_array($opcion)
            ? [
                'value' => (string) ($opcion['value'] ?? $clave),
                'label' => (string) ($opcion['label'] ?? ''),
                'note' => $opcion['note'] ?? null,
                'tag' => $opcion['tag'] ?? null,
                'image' => $opcion['image'] ?? null,
                'icon' => $opcion['icon'] ?? null,
                'color' => $opcion['color'] ?? null,
            ]
            : ['value' => (string) $clave, 'label' => (string) $opcion, 'note' => null, 'tag' => null, 'image' => null, 'icon' => null, 'color' => null];

        // Se busca por todo lo que se ve, no sólo por el nombre: quien escribe
        // «hermana» está buscando por la línea de debajo.
        $fila['buscar'] = mb_strtolower(trim(implode(' ', array_filter([$fila['label'], $fila['note'], $fila['tag']]))));

        return $fila;
    };

    $grupos = [];
    $sueltas = [];

    foreach ($options as $clave => $opcion) {
        if (is_array($opcion) && isset($opcion['options'])) {
            $grupos[] = [
                'label' => (string) ($opcion['label'] ?? ''),
                'filas' => collect($opcion['options'])->map($normaliza)->all(),
            ];

            continue;
        }

        $sueltas[] = $normaliza($opcion, $clave);
    }

    // Las sueltas van primero y sin encabezado. Un catálogo mezclado —«sin
    // asignar» arriba y los grupos debajo— es lo normal, no un error.
    if ($sueltas !== []) {
        array_unshift($grupos, ['label' => null, 'filas' => $sueltas]);
    }

    $todas = collect($grupos)->flatMap(fn (array $g): array => array_column($g['filas'], 'buscar'))->all();

    // La fila mide 3.5rem: 2.25 de la cara más el relleno de arriba y abajo.
    $alto = max(1, (float) $rows) * 3.5;


    // `$errors` lo comparte un middleware del grupo `web`, y un paquete no
    // puede dar por hecho que está dentro de él: un correo, un PDF o una
    // prueba renderizan sin sesión.
@endphp

@assets
<style>{!! app('zygma-ui.roster-styles') !!}</style>
@endassets

<div
    {{ $attributes->whereDoesntStartWith('wire:')->class(['w-full']) }}
    x-data="{
        q: '',
        coincide(texto) {
            const buscado = this.q.trim().toLowerCase();

            return ! buscado || texto.includes(buscado);
        },
    }"
>
    @if ($label)
        <p class="mb-1.5 block text-sm font-medium text-content">
            {{ $label }}

            {{-- El asterisco marca lo obligatorio como el resto de los campos.
                 Lleva `aria-hidden` y el rótulo dice «obligatorio» aparte: un
                 lector de pantalla que anuncia «asterisco» no informa de nada. --}}
            @if ($required)
                <span class="text-danger" aria-hidden="true">*</span>
                <span class="sr-only">{{ __('zygma-ui::roster.required') }}</span>
            @endif
        </p>
    @endif

    <div
        @class([
            'zygma-roster' => ! $flush,
            'zygma-roster zygma-roster-flush' => $flush,
            'zygma-roster-error' => $conError && ! $flush,
        ])
        style="--zygma-roster-alto: {{ $alto }}rem"
        role="{{ $multiple ? 'group' : 'radiogroup' }}"
        {{-- `aria-invalid` vale en un radiogroup, no en un group. --}}
        @if ($conError && ! $multiple) aria-invalid="true" @endif
        @if ($describe) aria-describedby="{{ $describe }}" @endif
        @if ($label) aria-label="{{ $label }}" @endif
    >
        @if ($searchable)
            <div class="zygma-roster-buscador">
                <svg class="size-4 shrink-0 text-content-subtle" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>

                {{-- El buscador filtra en el navegador y nada más: esconde
                     filas que ya están pintadas, así que no viaja al servidor
                     ni pierde la selección al escribir. --}}
                <input
                    type="text"
                    x-model="q"
                    class="text-base sm:text-sm"
                    placeholder="{{ $searchPlaceholder ?? __('zygma-ui::roster.search') }}"
                    aria-label="{{ $searchPlaceholder ?? __('zygma-ui::roster.search') }}"
                    autocomplete="off"
                    spellcheck="false"
                />

                <button
                    type="button"
                    x-show="q"
                    x-cloak
                    x-on:click="q = ''"
                    aria-label="{{ __('zygma-ui::roster.clear_search') }}"
                    class="shrink-0 cursor-pointer text-content-subtle transition-colors hover:text-content"
                >
                    <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                </button>
            </div>
        @endif

        <div class="zygma-roster-lista">
            @foreach ($grupos as $grupo)
                @if ($grupo['label'])
                    {{-- El encabezado se esconde con su grupo: buscar «ana» y
                         dejar «FAMILIA» colgando sin nadie debajo dice que hay
                         resultados donde no los hay. --}}
                    <p class="zygma-roster-grupo" x-show="{{ Js::from(array_column($grupo['filas'], 'buscar')) }}.some(t => coincide(t))" x-cloak>
                        {{ $grupo['label'] }}
                    </p>
                @endif

                @foreach ($grupo['filas'] as $fila)
                    <label class="zygma-roster-fila" x-show="coincide({{ Js::from($fila['buscar']) }})">
                        {{-- Escondido para la vista y presente para el teclado
                             y para el lector de pantalla: `sr-only` y no
                             `display:none`, que lo sacaría del grupo de
                             radios y se llevaría las flechas con él. --}}
                        <input
                            type="{{ $multiple ? 'checkbox' : 'radio' }}"
                            class="sr-only"
                            name="{{ $uid }}{{ $multiple ? '[]' : '' }}"
                            value="{{ $fila['value'] }}"
                            {{-- Solo con radios: el HTML no sabe decir «al menos
                                 una casilla», y `required` en cada una obligaba
                                 a marcarlas todas. Con `multiple`, el mínimo lo
                                 valida el servidor. --}}
                            @required($required && ! $multiple)
                            {{ $attributes->whereStartsWith('wire:') }}
                        >

                        {{-- La cara la pinta <x-zygma-avatar> y no esta vista: dos
                             sitios dibujando la misma cara se separan a la
                             primera vez que alguien calibre una. --}}
                        <x-zygma-avatar
                            size="md"
                            :square="$square"
                            :label="$fila['label']"
                            :image="$fila['image']"
                            :icon="$fila['icon']"
                            :color="$fila['color']"
                        />

                        <span class="min-w-0 flex-1">
                            <span class="zygma-roster-nombre block">{{ $fila['label'] }}</span>

                            @if ($fila['note'])
                                <span class="zygma-roster-nota block">{{ $fila['note'] }}</span>
                            @endif
                        </span>

                        @if ($fila['tag'])
                            <span class="zygma-roster-etiqueta">{{ $fila['tag'] }}</span>
                        @endif
                    </label>
                @endforeach
            @endforeach

            {{-- Dos vacíos distintos y a propósito: el catálogo que llega sin
                 nadie no es lo mismo que el buscador que no encuentra a
                 nadie, y decirlo con la misma frase manda a buscar un error
                 donde no lo hay. --}}
            @if ($todas === [])
                <p class="zygma-roster-vacio">{{ $emptyText ?? __('zygma-ui::roster.empty') }}</p>
            @else
                <p class="zygma-roster-vacio" x-show="! {{ Js::from($todas) }}.some(t => coincide(t))" x-cloak>
                    {{ __('zygma-ui::roster.no_matches') }}
                </p>
            @endif
        </div>
    </div>

    @include('zygma-ui::parts.pie', ['pieza' => $pieza, 'hint' => $hint])
</div>
