{{--
    Un color en hexadecimal: escrito, tomado del selector del sistema o
    elegido de unos sugeridos.

    Junta en un campo lo que la app de origen ponía lado a lado en el formulario de
    una cuenta —el `<input type="color">` y el texto con el hexadecimal—, y
    añade lo que faltaba: lo escrito a mano se queda en la forma larga y en
    minúsculas, «#ABC» pasa a «#aabbcc», y lo que no es un color no llega al
    dato. Vacío es null, que en una cuenta quiere decir «el color del banco».

    Con `strict` no hay campo ni selector: solo los sugeridos. Es para una
    paleta cerrada, como la de las categorías.
--}}
@props([
    'label' => null,
    'hint' => null,
    'id' => null,
    'required' => false,
    // Los sugeridos: hexadecimales sueltos, o con el nombre que los dice.
    //   ['#004481', '#820ad1']
    //   [['value' => '#004481', 'label' => 'BBVA']]
    'colors' => [],
    'strict' => false,
    'placeholder' => '#e85002',
])

@php
    // Enlace, id y error salen de `Support\Campo`, el mismo para todos los campos (DUI-55).
    $pieza = \Zygma\Ui\Support\Campo::de($attributes, 'zygma-color', $id, $errors ?? null);
    $enlace = $pieza->enlace;
    $uid = $pieza->id;
    $errors ??= new \Illuminate\Support\ViewErrorBag;
    $conError = $pieza->error !== null;
    $describe = $pieza->describe($hint);

    $sugeridos = collect($colors)
        ->map(fn ($color): array => is_array($color)
            ? ['value' => strtolower((string) $color['value']), 'label' => $color['label'] ?? $color['value']]
            : ['value' => strtolower((string) $color), 'label' => (string) $color])
        // Van a un `style`: lo que no es un hexadecimal no entra.
        ->filter(fn (array $color): bool => (bool) preg_match('/^#([0-9a-f]{3}){1,2}$/', $color['value']))
        ->values()
        ->all();
@endphp

@include('zygma-ui::parts.hojas.input')
@assets
    <script>{!! app('zygma-ui.color') !!}</script>
@endassets

<div
    {{ $attributes->only('class')->class(['w-full' => ! preg_match('/(^|\s)!?w-/', (string) $attributes->get('class'))]) }}
    x-data="zygmaColor"
    x-modelable="model"
    {{ $enlace }}
>
    @if ($label)
        <label @unless ($strict) for="{{ $uid }}" @endunless id="{{ $uid }}-label" class="mb-1 block text-sm font-medium text-content">
            {{ $label }}

            @if ($required)
                <span class="text-danger" aria-hidden="true">*</span>
                <span class="sr-only">{{ __('zygma-ui::color.required') }}</span>
            @endif
        </label>
    @endif

    @unless ($strict)
        <div @class(['zygma-campo-caja', 'zygma-campo-invalid' => $conError])>
            {{-- La muestra es el disparador del selector del sistema: el
                 nativo va encima, transparente, así que pulsar la muestra lo
                 abre sin pelear con el estilo de cada navegador. --}}
            <span class="relative flex w-10 shrink-0 items-center justify-center border-e border-content-subtle">
                {{-- Vacía, un hueco punteado: «sin color» no es blanco. --}}
                <span
                    class="size-5 rounded"
                    :class="swatch ? 'shadow-[inset_0_0_0_1px_rgb(0_0_0/0.15)]' : 'border border-dashed border-content-subtle'"
                    :style="{ backgroundColor: swatch }"
                    aria-hidden="true"
                ></span>
                <input
                    type="color"
                    tabindex="-1"
                    aria-hidden="true"
                    class="absolute inset-0 size-full cursor-pointer opacity-0"
                    :value="swatch ?? '#000000'"
                    x-on:input="pick($event.target.value)"
                    @disabled($attributes->get('disabled'))
                >
            </span>

            <input
                type="text"
                id="{{ $uid }}"
                x-model="text"
                x-on:input="typed()"
                x-on:blur="commit()"
                autocomplete="off"
                spellcheck="false"
                maxlength="7"
                {{ $attributes->except(['class', ...array_keys($enlace->getAttributes())])->merge(['placeholder' => $placeholder])->class('zygma-campo h-[34px] w-full rounded-none bg-transparent px-3 font-mono text-base sm:text-sm text-content placeholder:text-content-subtle focus:outline-none disabled:cursor-not-allowed disabled:opacity-60') }}
                @if ($conError) aria-invalid="true" @endif @if ($describe) aria-describedby="{{ $describe }}" @endif
            >
        </div>
    @endunless

    @if ($sugeridos !== [])
        <div
            role="radiogroup"
            @if ($label) aria-labelledby="{{ $uid }}-label" @endif
            @class(['flex flex-wrap gap-2', 'mt-2' => ! $strict])
        >
            @foreach ($sugeridos as $color)
                <label class="cursor-pointer" title="{{ $color['label'] }}">
                    <input
                        type="radio"
                        class="peer sr-only"
                        name="{{ $uid }}-sugeridos"
                        value="{{ $color['value'] }}"
                        :checked="isChosen(@js($color['value']))"
                        x-on:change="pick($event.target.value)"
                        aria-label="{{ $color['label'] }}"
                        @disabled($attributes->get('disabled'))
                    >
                    {{-- Lo elegido se marca con un anillo del color del texto
                         y no de la marca: un anillo naranja alrededor de una
                         muestra naranja no se ve. --}}
                    <span
                        class="block size-6 rounded-full shadow-[inset_0_0_0_1px_rgb(0_0_0/0.15)] transition-[outline-color] peer-checked:outline-2 peer-checked:outline-offset-2 peer-checked:outline-content peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-primary-500"
                        style="background-color: {{ $color['value'] }}"
                        aria-hidden="true"
                    ></span>
                </label>
            @endforeach
        </div>
    @endif

    @include('zygma-ui::parts.pie', ['pieza' => $pieza, 'hint' => $hint])
</div>
