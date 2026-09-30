{{--
    Un campo de texto, con su rótulo, su error y su pista.

    Sólo lleva props lo que el componente decide: el rótulo, la pista, si es
    obligatorio, el tipo, y el prefijo o el sufijo. Todo lo demás —`placeholder`,
    `min`, `max`, `step`, `maxlength`, `autocomplete`, `inputmode`, cualquier
    `wire:model`— son atributos nativos y viajan en la bolsa sin que este
    archivo tenga que enumerarlos.

    Con `rows` es un área de texto. Es el mismo campo con otra etiqueta, así
    que comparte rótulo, error, pista y estilo en vez de duplicarlos en un
    segundo componente.
--}}
@props([
    'label' => null,
    'hint' => null,
    'id' => null,
    'required' => false,
    'type' => 'text',
    // Con `rows` el campo pasa a ser un <textarea> de ese alto.
    'rows' => null,
    // Lo que no se escribe pero acompaña a lo que se escribe: `$`, `%`, `@`.
    'prefix' => null,
    'suffix' => null,
    // Modo dinero: el campo enseña «1,250.50» y lo que viaja al servidor son
    // 125050. La propiedad enlazada guarda un ENTERO de centavos.
    'money' => false,
    'decimals' => 2,
])

@php
    $uid = $id ?? 'zygma-input-'.Str::random(6);

    // El nombre del campo sale del `wire:model`, que es el mismo que usa el
    // validador: así el error se pinta sin repetirlo en un prop.
    //
    // Se busca por prefijo y no por una lista de variantes: los modificadores
    // se encadenan —`wire:model.live.debounce.400ms`— y enumerarlos deja
    // fuera todas las combinaciones menos las tres que a uno se le ocurran.
    $campoDelModelo = null;

    foreach ($attributes->getAttributes() as $clave => $valor) {
        if ($clave === 'wire:model' || str_starts_with($clave, 'wire:model.')) {
            $campoDelModelo = $valor;

            break;
        }
    }

    // `$errors` lo comparte un middleware del grupo `web`, y un paquete no
    // puede dar por hecho que está dentro de él: una plantilla de correo, un
    // PDF o una prueba renderizan sin sesión.
    $errors ??= new \Illuminate\Support\ViewErrorBag;
    $conError = $campoDelModelo && $errors->has($campoDelModelo);

    $esArea = $rows !== null;
    // El dinero siempre va en caja, lleve símbolo o no: es la rama que monta
    // el elemento de Alpine, y sin ella el campo se queda sin conversión.
    $conAfijo = ! $esArea && ($prefix !== null || $suffix !== null || $money);

    // El campo mide 36 px de fuera a fuera, con afijos o sin ellos. Dentro de
    // la caja el marco lo pone ella, así que al campo le sobran sus dos
    // píxeles de borde; sin ese descuento, un campo con prefijo quedaría dos
    // píxeles más alto que su vecino y la fila saldría desalineada.
    $alto = $esArea ? 'py-2' : ($conAfijo ? 'h-[34px]' : 'h-9');

    // En modo dinero el `wire:model` NO va al control: va al elemento de
    // Alpine que envuelve al campo, que es quien tiene los centavos. Lo que se
    // teclea es texto con comas y no serviría para guardar.
    $delCampo = $money
        ? $attributes->except(['class'])->whereDoesntStartWith('wire:model')
        : $attributes->except(['class']);

    $campo = $delCampo
        ->merge(['id' => $uid])
        ->class([
            'zygma-campo w-full rounded-md bg-transparent px-3 text-sm text-content transition-colors',
            'placeholder:text-content-subtle focus:outline-none',
            'disabled:cursor-not-allowed disabled:opacity-60',
            $alto,
            'border border-content-subtle hover:border-content-muted' => ! $conAfijo,
            'focus-visible:ring-2 focus-visible:ring-primary-600 dark:focus-visible:ring-primary-500' => ! $conAfijo,
            'rounded-none' => $conAfijo,
            // El dinero se lee por la derecha, que es donde coinciden los
            // puntos decimales de una columna.
            'text-right tabular-nums' => $money,
        ]);

    // El enlace de Alpine con Livewire, igual que en <x-zygma-select>:
    // `x-modelable` expone `centavos` y el `wire:model` del elemento se ata a
    // esa propiedad en vez de al texto del campo.
    $alpine = $money
        ? $attributes->whereStartsWith('wire:model')->merge([
            'x-data' => 'zygmaMoney({ decimales: '.(int) $decimals.' })',
            'x-modelable' => 'centavos',
        ])
        : new \Illuminate\View\ComponentAttributeBag;

    // El aviso va en la caja que envuelve al campo, no en el bloque entero.
    $marco = [
        'zygma-campo-invalid' => $conError,
        'zygma-campo-invalid-area' => $conError && $esArea,
        'zygma-campo-invalid-sufijo' => $conError && $suffix !== null,
    ];
@endphp

@once
<style>{!! app('zygma-ui.input-styles') !!}</style>
@endonce

{{-- El JS sólo entra si hay un campo de dinero en la página: un formulario de
     texto no paga la conversión que no usa. --}}
@if ($money)
    @once('zygma-ui-money')
    <script>{!! app('zygma-ui.money') !!}</script>
    @endonce
@endif

<div {{ $attributes->only('class')->class(['w-full']) }}>
    @if ($label)
        <label for="{{ $uid }}" class="mb-1 block text-sm font-medium text-content">
            {{ $label }}

            {{-- El asterisco marca lo obligatorio como el resto de los campos.
                 Lleva `aria-hidden` y el rótulo dice «obligatorio» aparte: un
                 lector de pantalla que anuncia «asterisco» no informa de
                 nada. --}}
            @if ($required)
                <span class="text-danger" aria-hidden="true">*</span>
                <span class="sr-only">{{ __('zygma-ui::input.required') }}</span>
            @endif
        </label>
    @endif

    @if ($conAfijo)
        <div @class(['zygma-campo-caja'] + $marco) {{ $alpine }}>
            @isset($prefix)
                <span class="zygma-campo-afijo">{{ $prefix }}</span>
            @endisset

            @if ($money)
                {{-- `type="text"` y no `number`: un campo numérico no admite
                     separadores de millares ni deja poner el cursor donde
                     haga falta. Lo que restringe la entrada es `alEscribir`. --}}
                <input type="text" inputmode="decimal" autocomplete="off"
                       x-ref="campo" x-model="texto"
                       x-on:focus="alEntrar()" x-on:input="alEscribir()" x-on:blur="alSalir()"
                       {{ $campo }} @if ($conError) aria-invalid="true" @endif>
            @else
                <input type="{{ $type }}" {{ $campo }} @if ($conError) aria-invalid="true" @endif>
            @endif

            @isset($suffix)
                <span class="zygma-campo-afijo">{{ $suffix }}</span>
            @endisset
        </div>
    @elseif ($esArea)
        <div @class(['relative'] + $marco)>
            <textarea rows="{{ $rows }}" {{ $campo }} @if ($conError) aria-invalid="true" @endif>{{ $slot }}</textarea>
        </div>
    @else
        <div @class(['relative'] + $marco)>
            <input type="{{ $type }}" {{ $campo }} @if ($conError) aria-invalid="true" @endif>
        </div>
    @endif

    {{-- El error. Sin esto el campo se validaba y quien lo usaba no se
         enteraba de por qué no guardaba.

         El `@if` no sobra: `MessageBag::has(null)` no pregunta por un campo
         sin nombre, devuelve si hay ALGÚN error. Sin la guarda, un campo sin
         `wire:model` —uno deshabilitado, uno de solo lectura— se cuelga el
         primer error del formulario y dice que le falta un dato que no es
         suyo. Se veía en la vitrina: el campo «Folio» acusaba el error del
         alias. --}}
    @if ($campoDelModelo)
        @error($campoDelModelo)
            <p class="mt-1.5 text-xs text-danger">{{ $message }}</p>
        @enderror
    @endif

    @if ($hint)
        <p class="mt-1.5 text-xs text-content-muted">{{ $hint }}</p>
    @endif
</div>
