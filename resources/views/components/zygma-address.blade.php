{{--
    Un domicilio de México que parte del código postal.

    Con el quinto dígito del CP pregunta a la fuente (`lookup-using`, un método
    de Livewire; lo trae `Concerns\BuscaCodigoPostal`) y llena el estado y el
    municipio, que quedan de solo lectura, y ofrece las colonias del CP en una
    lista con buscador. Si el CP no existe o la fuente falla, los campos se
    desbloquean: el domicilio siempre se puede capturar.

    Con `suggest-using` y `place-using` aparece arriba «Buscar dirección»: se
    escribe calle y número, se elige una sugerencia y se llena el bloque. La
    colonia oficial manda: la que trae la sugerencia se cruza con la lista
    del CP y, si no está, se abre la lista para elegirla.

    Con `map-key` (la llave de navegador de Google Maps) aparece un mapa a la
    derecha, o abajo si no cabe, con un pin en los dos sentidos: el domicilio
    que cambia mueve el pin (`geocode-using`, desde el CP) y el pin que se
    arrastra, o el punto que se toca, llena el domicilio (`reverse-using`).

    Viaja en un arreglo, con un `wire:model` por clave: `datos.codigo_postal`,
    `datos.calle`… Cada campo es un x-zygma-input con su error. `lat` y `lng`
    llegan del lugar elegido, de `geocode-using`, del pin o del mapa del slot
    (`ubicar(lat, lng)`); guardarlas o no es cosa de la aplicación.

    Para validar al guardar, `Rules\Domicilio::reglas('datos')`.
--}}
@props([
    'label' => null,
    'hint' => null,
    'tooltip' => null,
    'required' => false,
    // Métodos públicos del componente de Livewire.
    //   lookup-using   CP → CodigoPostal::toArray(), null o ['error' => true]
    //   suggest-using  texto → [{ id, principal, secundario }], hasta 5
    //   place-using    id → las claves del domicilio que sepa, con lat y lng
    //   geocode-using  el domicilio (completo; con mapa, desde el CP) → ['lat' => …, 'lng' => …] o null
    //   reverse-using  lat, lng → las claves del domicilio que sepa, o null
    'lookupUsing' => null,
    'suggestUsing' => null,
    'placeUsing' => null,
    'geocodeUsing' => null,
    'reverseUsing' => null,
    // El mapa de Google: la llave de navegador y, para producción, un Map ID propio.
    'mapKey' => null,
    'mapId' => 'DEMO_MAP_ID',
    // La colonia solo sale de la lista del CP: sin «Mi colonia no aparece».
    'strict' => false,
])

@php
    // El arreglo es el del `wire:model` del bloque; cada campo se enlaza a una
    // de sus claves sin modificadores: el motor escribe con `$set`, sin pedir
    // nada al servidor, y el arreglo viaja con la siguiente acción.
    $base = (string) $attributes->whereStartsWith('wire:model')->first();
    $uid = 'zygma-address-'.substr(md5($base), 0, 8);

    $config = \Illuminate\Support\Js::from([
        'base' => $base,
        'uid' => $uid,
        'lookupUsing' => $lookupUsing,
        'suggestUsing' => $suggestUsing,
        'placeUsing' => $placeUsing,
        'geocodeUsing' => $geocodeUsing,
        'reverseUsing' => $reverseUsing,
        'mapa' => filled($mapKey) ? ['key' => $mapKey, 'id' => $mapId] : null,
        'strict' => (bool) $strict,
        'textos' => __('zygma-ui::address'),
    ]);

    $t = fn (string $clave): string => __("zygma-ui::address.$clave");
@endphp

@include('zygma-ui::parts.hojas.input')
@include('zygma-ui::parts.hojas.dialog')
@include('zygma-ui::parts.hojas.select')
@assets
<script>{!! app('zygma-ui.address') !!}</script>
@endassets

<fieldset x-data="zygmaAddress({{ $config }})" {{ $attributes->whereDoesntStartWith('wire:model')->class(['w-full min-w-0']) }}>
    @if ($label)
        <legend class="mb-3 flex items-center gap-1.5 text-sm font-semibold text-content">
            {{ $label }}
            @if ($tooltip)
                <x-zygma-tooltip :text="$tooltip" />
            @endif
        </legend>
    @endif

    {{-- Con mapa, el ancho que manda es el del bloque y no el de la ventana:
         en una card angosta el mapa baja. Un contenedor no aporta ancho propio,
         así que el padre tiene que dárselo (bloque, o `w-full` en un flex). --}}
    <div @class(['@container' => filled($mapKey)])>
        <div @class(['grid gap-4', '@2xl:grid-cols-[minmax(0,1fr)_minmax(16rem,0.85fr)]' => filled($mapKey)])>
            <div class="min-w-0">
                @if ($suggestUsing && $placeUsing)
                    {{-- No está enlazada: solo ayuda a llenar el bloque. --}}
                    <div class="mb-4">
                        <x-zygma-input :label="$t('buscar')" :tooltip="$t('buscar_tooltip')" id="{{ $uid }}-buscar" :placeholder="$t('buscar_placeholder')"
                            x-ref="buscar" x-model="busqueda" autocomplete="off" spellcheck="false"
                            role="combobox" aria-autocomplete="list" aria-controls="{{ $uid }}-lista"
                            x-bind:aria-expanded="lista === 'buscar' ? 'true' : 'false'"
                            x-bind:aria-activedescendant="lista === 'buscar' && activo >= 0 ? '{{ $uid }}-op-' + activo : null"
                            x-on:input="escribirBusqueda()" x-on:keydown.down.prevent="mover(1)" x-on:keydown.up.prevent="mover(-1)"
                            x-on:keydown.enter="enter($event)" x-on:keydown.escape="escape($event)" x-on:blur="cerrar()" />
                    </div>
                @endif

                <div class="grid gap-4 sm:grid-cols-6">
                    <div class="sm:col-span-2">
                        <x-zygma-input :label="$t('codigo_postal')" wire:model="{{ $base }}.codigo_postal" :required="$required"
                            x-ref="cp" inputmode="numeric" autocomplete="postal-code"
                            x-on:input="cpEscrito()" x-on:blur="cpSalir()" x-on:keydown.enter.prevent="cpSalir()"
                            x-bind:aria-busy="buscando ? 'true' : null" />
                        {{-- La región viva está siempre en la página, vacía hasta que hace falta. --}}
                        <div class="mt-1.5 flex items-start gap-2 text-xs has-[p:empty]:mt-0"
                             x-bind:class="falla ? 'text-warning' : 'text-content-muted'">
                            <p id="{{ $uid }}-estado-cp" role="status" x-text="aviso" class="min-w-0 flex-1"></p>
                            <button type="button" x-show="falla === 'fallo'" x-cloak x-on:click="buscar(cpBuscado)"
                                    class="shrink-0 cursor-pointer font-medium text-primary-700 underline-offset-2 hover:underline dark:text-primary-400">{{ $t('reintentar') }}</button>
                        </div>
                    </div>

                    <div class="sm:col-span-4">
                        <x-zygma-input :label="$t('colonia')" wire:model="{{ $base }}.colonia" :required="$required"
                            x-ref="colonia" autocomplete="off" spellcheck="false"
                            role="combobox" aria-autocomplete="list" aria-controls="{{ $uid }}-lista"
                            x-bind:aria-expanded="lista === 'colonia' ? 'true' : 'false'"
                            x-bind:aria-activedescendant="lista === 'colonia' && activo >= 0 ? '{{ $uid }}-op-' + activo : null"
                            x-on:focus="abrirColonias()" x-on:click="abrirColonias()" x-on:input="escribirColonia()"
                            x-on:keydown.down.prevent="lista ? mover(1) : abrirColonias()" x-on:keydown.up.prevent="mover(-1)"
                            x-on:keydown.enter="enter($event)" x-on:keydown.escape="escape($event)" x-on:blur="salirColonia()" />
                    </div>

                    <div class="sm:col-span-4">
                        <x-zygma-input :label="$t('calle')" wire:model="{{ $base }}.calle" :required="$required" autocomplete="address-line1" />
                    </div>
                    <div class="sm:col-span-1">
                        <x-zygma-input :label="$t('numero_exterior')" wire:model="{{ $base }}.numero_exterior" :required="$required" autocomplete="off" />
                    </div>
                    <div class="sm:col-span-1">
                        <x-zygma-input :label="$t('numero_interior')" wire:model="{{ $base }}.numero_interior" autocomplete="off" />
                    </div>

                    {{-- Con el CP encontrado son de solo lectura: el candado dice que los
                         puso la fuente. Sin él, el estado sugiere los 32 con un datalist. --}}
                    <div class="sm:col-span-3">
                        <x-zygma-input :label="$t('municipio')" wire:model="{{ $base }}.municipio" :required="$required"
                            autocomplete="address-level2" x-bind:readonly="encontrado" />
                    </div>
                    <div class="sm:col-span-3">
                        <x-zygma-input :label="$t('estado')" wire:model="{{ $base }}.estado" :required="$required"
                            autocomplete="address-level1" list="{{ $uid }}-estados" x-bind:readonly="encontrado" />
                        <datalist id="{{ $uid }}-estados">
                            @foreach (\Zygma\Ui\Support\Mx::ESTADOS as $estado)
                                <option value="{{ $estado['nombre'] }}"></option>
                            @endforeach
                        </datalist>
                    </div>

                    {{ $slot }}
                </div>
            </div>

            @if (filled($mapKey))
                {{-- `wire:ignore`: el mapa lo dibuja Google y Livewire no debe tocarlo al repintar. --}}
                <div wire:ignore class="flex min-h-72 flex-col overflow-hidden rounded-lg border border-line">
                    <div x-ref="mapa" class="min-h-72 flex-1 bg-panel-alt" role="application" aria-label="{{ $t('mapa') }}"></div>
                    <p class="border-t border-line px-3 py-2 text-xs text-content-muted" role="status" x-text="avisoMapa"></p>
                </div>
            @endif
        </div>
    </div>

    @isset($map)
        <div class="mt-4">{{ $map }}</div>
    @endisset

    @if (filled($hint))
        <p class="mt-2 text-xs text-content-muted">{{ $hint }}</p>
    @endif

    {{-- Un solo panel para la búsqueda y la colonia, anclado al campo que lo
         abrió. Sale al `body`, como el del select: dentro de una card con
         `overflow-hidden` uno absoluto sale cortado. Las filas no toman el
         foco (`mousedown.prevent`): se sigue escribiendo en el campo. --}}
    <template x-teleport="body">
        <div x-show="panelAbierto" x-cloak
             x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
             x-anchor.fixed.bottom-start.offset.6="panelAbierto && { getBoundingClientRect: () => ancla().getBoundingClientRect(), contextElement: ancla() }"
             x-bind:style="{ width: panelAbierto ? ancla().offsetWidth + 'px' : null }"
             class="zygma-select-panel zygma-dialog-chrome z-50 overflow-hidden rounded-lg border border-line backdrop-blur-md shadow-[0_24px_64px_-16px_rgba(0,0,0,0.45)] dark:shadow-[0_28px_72px_-18px_rgba(0,0,0,0.8)]">
            <ul id="{{ $uid }}-lista" role="listbox" x-bind:aria-busy="cargando || buscando" class="max-h-64 overflow-y-auto overscroll-contain py-1">
                <template x-for="(opcion, i) in opciones" :key="lista + i + opcion.titulo">
                    <li x-bind:id="'{{ $uid }}-op-' + i" role="option" x-bind:aria-selected="activo === i"
                        x-on:mousedown.prevent="elegir(i)" x-on:mouseenter="activo = i"
                        class="cursor-pointer px-3 py-2 text-sm transition-colors"
                        x-bind:class="{
                            'zygma-select-option-chosen font-semibold text-content': opcion.elegida,
                            'zygma-select-option-hover text-content': ! opcion.elegida && activo === i,
                            'text-content-muted': ! opcion.elegida && activo !== i,
                        }">
                        <span class="block truncate" x-text="opcion.titulo"></span>
                        <span x-show="opcion.detalle" class="block truncate text-xs font-normal text-content-muted" x-text="opcion.detalle"></span>
                    </li>
                </template>
                <li x-show="! opciones.length" class="px-3 py-4 text-center text-sm text-content-muted" x-text="vacio"></li>
            </ul>
            <button type="button" x-show="lista === 'colonia' && encontrado && ! @js((bool) $strict)" x-on:mousedown.prevent="coloniaLibre()"
                    class="block w-full cursor-pointer border-t border-line px-3 py-2 text-start text-sm font-medium text-primary-700 hover:bg-panel-alt dark:text-primary-400">{{ $t('no_aparece') }}</button>
        </div>
    </template>
</fieldset>
