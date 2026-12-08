@props([
    'label' => null,
    'placeholder' => null,
    'options' => [],
    // Las filas que se ven de golpe. El alto sale de aquí y no del número de
    // opciones: con tres o con trescientas, el pliegue abierto mide lo mismo.
    'rows' => 5,
    'multiple' => false,
    'searchable' => true,
    // El método del componente de Livewire que busca, como en el select
    // (DUI-6): recibe el término y devuelve las opciones que casan. Con él,
    // `options` solo trae lo elegido, para ponerle nombre antes de buscar.
    'searchUsing' => null,
    'searchPlaceholder' => null,
    'emptyText' => null,
    'clearable' => true,
    // A sangre: sin caja propia, para cuando el pliegue ES la lista de su
    // contenedor —una columna de filtros, un menú— y no un campo dentro de un
    // formulario. Lo que se quita es el marco; la sangría del texto se queda,
    // que es lo que alinea el rótulo con el resto de la columna.
    'flush' => false,
    'id' => null,
    'required' => false,
    // `xs` baja el disparador y las filas a 28 px con texto de 13: el de la
    // piel densa de una tabla (DUI-15). Sin él, 32 px.
    'size' => 'sm',
])

@php
    $searchable = $searchable || $searchUsing;

    // El catálogo se normaliza aquí, en PHP, y admite las dos formas con las
    // que llega en la práctica: el mapa corto —`['activo' => 'Solo activos']`,
    // que es como lo escriben los filtros— y la lista de pares, que es la de
    // <x-zygma-select>. Normalizar en el navegador obligaría a cada consumidor
    // a elegir una.
    $flat = [];
    foreach ($options as $clave => $opcion) {
        $flat[] = is_array($opcion)
            ? ['value' => (string) ($opcion['value'] ?? $clave), 'label' => (string) ($opcion['label'] ?? '')]
            : ['value' => (string) $clave, 'label' => (string) $opcion];
    }

    $mini = $size === 'xs';
    // La fila mide 2rem —1.75 en `xs`—, así que el recorte es filas × eso.
    // Un número raro —2.5 filas— dejaría media fila asomando, que es justo la
    // pista de «esto sigue» que el recorte quiere dar; se admite, pero el
    // defecto es entero.
    $alto = max(1, (float) $rows) * ($mini ? 1.75 : 2);

    $marcador = $placeholder ?? __('zygma-ui::fold.placeholder');

    // Enlace, id y error salen de `Support\Campo`, el mismo para todos los campos (DUI-55).
    $pieza = \Zygma\Ui\Support\Campo::de($attributes, 'zygma-fold', $id, $errors ?? null, xModel: false);
    $enlace = $pieza->enlace;
    $uid = $pieza->id;
    $errors ??= new \Illuminate\Support\ViewErrorBag;
    $conError = $pieza->error !== null;
@endphp

{{--
    Pliegue: elegir de una lista que se despliega DENTRO del padre.

    Existe porque un panel flotante no siempre cabe. En una columna de filtros
    —seis apilados en 216px— el desplegable del select tapa a sus vecinos, se
    sale de la card que lo contiene y obliga a cerrarlo para comparar dos
    filtros. Este se abre en el flujo, empuja lo de abajo y se queda abierto
    mientras se elige.

    Lo que lo distingue del select, en tres puntos:

      - No flota: nada de coordenadas, ni de `z-index`, ni de recolocarse al
        desplazar la página.
      - Alto fijo al abrir: `rows` manda, no el número de opciones. Filtrar con
        el buscador no cambia el alto del panel, así que lo de abajo no baila.
      - No se pliega al elegir: en un panel embebido, esconder la lista al
        primer clic estorba más que ayuda.

    Cerrado ocupa sólo su disparador. `options` acepta el mapa corto o la lista
    de pares:

        ['activo' => 'Solo activos']
        [['value' => 'activo', 'label' => 'Solo activos']]
--}}
@assets
    <script>{!! app('zygma-ui.fold') !!}</script>
@endassets

{{-- `wire:ignore` entero y no `.self`.
 
     `.self` protege el nodo y deja que Livewire re-renderice su interior, y el
     interior aquí lo pinta Alpine: el servidor manda un `<ul>` con la plantilla
     y nada más. Al llegar la respuesta, el morph reemplazaba la lista y el nodo
     nuevo nacía con el scroll a cero — medido eligiendo el último de 38
     proveedores con la lista al fondo: `scrollTop` de 1056 a 0, con el estado
     de Alpine intacto. Se veía como si el pliegue se reiniciara, y lo que se
     reiniciaba era su caja.
 
     El valor sigue viajando: lo lleva `x-modelable` con el `wire:model`, que es
     enlace de Alpine y no depende de que el DOM sobreviva.
 
     Lo que cuesta: un catálogo que cambie desde PHP —proveedores que dependan
     de la marca elegida— no llega a un pliegue ya pintado. Cuando haga falta,
     se resuelve mandándole las opciones nuevas, no destapando el subárbol.

     Va en un div interior y no en la raíz (DUI-55): el error y su borde
     dependen de la validación, así que viven fuera, en la raíz. --}}
<div {{ $attributes->except(array_keys($enlace->getAttributes()))->class(['zygma-fold group/fold w-full', 'zygma-fold-flush' => $flush]) }} @if ($conError) data-invalid @endif>
    <div wire:ignore>
        @if ($label)
            <label for="{{ $uid }}-btn" @class(['mb-1 block text-sm font-medium text-content', 'px-3' => $flush])>
                {{ $label }}

                {{-- El asterisco marca lo obligatorio como el resto de los campos.
                     Lleva `aria-hidden` y el rótulo dice «obligatorio» aparte: un
                     lector de pantalla que anuncia «asterisco» no informa de nada. --}}
                @if ($required)
                    <span class="text-danger" aria-hidden="true">*</span>
                    <span class="sr-only">{{ __('zygma-ui::fold.required') }}</span>
                @endif
            </label>
        @endif

        <div
            x-data="zygmaFold({
                options: @js($flat),
                searchable: @js((bool) $searchable),
                searchUsing: @js($searchUsing),
                placeholder: @js($marcador),
                multiple: @js((bool) $multiple),
                chosenLabel: @js(__('zygma-ui::fold.chosen_count')),
            })"
            x-modelable="model"
            {{ $enlace }}
            @keydown.escape="escape($event)"
            {{-- «Tiene valor puesto», dicho en el DOM para quien vista el pliegue
                 desde fuera: cerrado, el rótulo es lo único que lo delata, y eso no
                 se ve de un vistazo en una columna de seis. Se expone aquí y no se
                 deduce de la equis, que es un adorno y podría no estar
                 (`:clearable="false"`). --}}
            :data-chosen="count ? 'true' : null"
            {{-- El borde rojo lo enciende el `data-invalid` de la raíz: este nodo
                 no se entera de la validación. --}}
            @class([
                'overflow-hidden rounded-md border border-content-subtle group-data-[invalid]/fold:border-danger' => ! $flush,
                'group-data-[invalid]/fold:border-l-2 group-data-[invalid]/fold:border-danger' => $flush,
            ])
        >
            {{-- El disparador. Es un `button` con `role="combobox"`, como el del
                 select: lo que cambia es dónde sale su lista, no qué clase de
                 control es. --}}
            <button
                type="button"
                id="{{ $uid }}-btn"
                {{-- Siempre, aunque no haya error: este nodo está bajo
                     `wire:ignore`, y el error que llegue después ya tendrá a
                     quién describir. --}}
                aria-describedby="{{ $uid }}-error"
                x-ref="trigger"
                role="combobox"
                aria-haspopup="listbox"
                :aria-expanded="open"
                aria-controls="{{ $uid }}-list"
                @click="toggle()"
                @keydown.down.prevent="open ? move(1) : openPanel()"
                @keydown.up.prevent="open ? move(-1) : openPanel()"
                @keydown.enter.prevent="open ? choose(active) : openPanel()"
                class="flex {{ $mini ? 'h-7 px-2 text-[13px]' : 'h-8 px-3 text-sm' }} w-full cursor-pointer items-center gap-2 bg-transparent text-start transition-colors hover:bg-panel-alt focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary-600 dark:focus-visible:ring-primary-500"
            >
                <span
                    class="min-w-0 flex-1 truncate"
                    :class="count ? 'text-content' : 'text-content-muted'"
                    x-text="summary"
                ></span>

                @if ($clearable)
                    {{-- La equis va dentro del disparador pero no es un botón: un
                         `button` dentro de otro no es HTML válido, y son dos
                         acciones distintas. --}}
                    <span
                        x-show="count"
                        x-cloak
                        role="button"
                        tabindex="0"
                        aria-label="{{ __('zygma-ui::fold.clear') }}"
                        @click.stop="clear()"
                        @keydown.enter.stop.prevent="clear()"
                        class="cursor-pointer rounded p-0.5 text-content-muted transition-colors hover:text-danger"
                    >
                        <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                    </span>
                @endif

                {{-- El chevrón gira en vez de cambiar de icono: es el mismo control
                     en otro estado, y el giro lo dice sin pedir un segundo dibujo. --}}
                <svg
                    class="size-4 shrink-0 text-content-muted transition-transform duration-150"
                    :class="open && 'rotate-180'"
                    viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"
                ><path d="m6 9 6 6 6-6"/></svg>
            </button>

            <div x-show="open" x-cloak class="border-t border-line">
                @if ($searchable)
                    <div class="border-b border-line p-1.5">
                        {{-- El buscador vive dentro del pliegue y no flota con la
                             lista: al filtrar, el foco no se mueve y el recorte
                             sigue midiendo lo mismo. --}}
                        <input
                            type="text"
                            x-ref="search"
                            {{ $searchUsing ? 'x-model.debounce.250ms' : 'x-model' }}="search"
                            @keydown.down.prevent="move(1)"
                            @keydown.up.prevent="move(-1)"
                            @keydown.enter.prevent="choose(active)"
                            :aria-activedescendant="visible.length ? '{{ $uid }}-opt-' + active : null"
                            aria-controls="{{ $uid }}-list"
                            placeholder="{{ $searchPlaceholder ?? __('zygma-ui::fold.search') }}"
                            aria-label="{{ $searchPlaceholder ?? __('zygma-ui::fold.search') }}"
                            autocomplete="off"
                            spellcheck="false"
                            class="w-full rounded border border-line bg-panel-alt/60 px-2.5 py-1 text-base sm:text-sm text-content placeholder:text-content-muted focus:border-primary-600 focus:outline-none dark:focus:border-primary-500"
                        />
                    </div>
                @endif

                {{-- El alto es de `rows` y va en `style` porque es un número que
                     decide quien lo usa: una clase de Tailwind tendría que existir
                     para cada valor posible. --}}
                <ul
                    id="{{ $uid }}-list"
                    x-ref="list"
                    role="listbox"
                    :aria-multiselectable="multiple"
                    :aria-busy="loading"
                    style="height: {{ $alto }}rem"
                    class="overflow-y-auto overscroll-contain"
                >
                    <template x-for="(item, i) in visible" :key="item.value">
                        <li
                            :id="'{{ $uid }}-opt-' + i"
                            role="option"
                            :aria-selected="isChosen(item.value)"
                            @click="choose(i)"
                            @mouseenter="active = i"
                            class="flex {{ $mini ? 'h-7' : 'h-8' }} cursor-pointer items-center {{ $mini ? 'px-2 text-[13px]' : 'px-3 text-sm' }} text-content"
                            :class="{
                                'bg-primary-500/15 font-medium': isChosen(item.value),
                                'bg-panel-alt': active === i && !isChosen(item.value),
                            }"
                        >
                            {{-- La casilla sólo con `multiple`. Es un dibujo y no un
                                 `<input type="checkbox">`: la fila entera ya es el
                                 control —un `role="option"` que se pulsa— y meter
                                 dentro otro control da dos cosas pulsables para una
                                 sola decisión. El estado lo dice `aria-selected`,
                                 que es lo que el lector de pantalla lee. --}}
                            <template x-if="multiple">
                                <span
                                    class="mr-2 flex size-4 shrink-0 items-center justify-center rounded border transition-colors"
                                    :class="isChosen(item.value)
                                        ? 'border-primary-500 bg-primary-500 text-white dark:border-primary-400 dark:bg-primary-400'
                                        : 'border-content-subtle'"
                                    aria-hidden="true"
                                >
                                    <svg x-show="isChosen(item.value)" x-cloak class="size-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                                </span>
                            </template>

                            <span class="truncate" x-text="item.label"></span>
                        </li>
                    </template>

                    {{-- El vacío ocupa la caja entera y va centrado: como una fila
                         más se leía como si fuera la primera opción —32px arriba
                         del todo y 128 de hueco debajo—, y lo que dice no es una
                         opción, es que no hay ninguna.

                         La caja no se encoge hasta el texto a propósito: su alto
                         fijo es lo que evita que lo de abajo baile mientras se
                         escribe, y encogerla al quedarse sin coincidencias sería
                         justo el salto que ese alto viene a quitar. --}}
                    <li x-show="!visible.length" x-cloak class="flex h-full items-center justify-center px-3 text-center text-sm text-content-muted">
                        <span x-show="loading">{{ __('zygma-ui::fold.loading') }}</span>
                        @if ($searchUsing)
                            <span x-show="waiting">{{ __('zygma-ui::fold.type_to_search') }}</span>
                        @endif
                        <span x-show="!loading && !waiting">{{ $emptyText ?? __('zygma-ui::fold.empty') }}</span>
                    </li>
                </ul>
            </div>
        </div>
    </div>

    @include('zygma-ui::parts.pie', ['pieza' => $pieza, 'hint' => null])
</div>
