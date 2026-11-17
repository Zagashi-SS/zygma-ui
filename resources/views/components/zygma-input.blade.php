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

    Con `rows` y `cell`, esa área es el editor de una celda de captura para
    un texto largo (DUI-42): sale al `body` y se ancla encima del <td>, desde
    su esquina, con el recuadro de la activa crecido. Enter avisa con
    `zygma-cell-enter`; Mayús o Alt+Enter, salto de línea. ⤢ lleva la misma
    área a un panel grande y centrado, con Guardar (`zygma-cell-save`) y
    Cancelar. Escape y Tab son de la celda: como el área vive en el `body`,
    su Escape no subiría hasta ella, así que se reenvía desde la raíz.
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
    // `sm` mide 32 px con radio de 8: el alto de los controles de una tabla,
    // para un filtro que va en su barra. `xs`, 28 px con radio de 6 y texto
    // de 13: el de la piel densa (DUI-15). Sin él, los 36 px de un formulario.
    'size' => 'md',
    // Con `rows`, el editor de una celda de captura para un texto largo.
    'cell' => false,
    // Una expresión de JS, evaluada en la celda: el título del panel grande,
    // como «Notas de Ana López». Vacía o null, sin título.
    'titleFrom' => null,
    // Nombre de un icono de blade-icons —'lucide-search'— que va a la
    // izquierda, como la lupa de un buscador. Como en la insignia, sin `svg()`
    // en la aplicación el nombre se ignora. No va con prefijo ni con `rows`.
    'icon' => null,
])

@php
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

    // El id sale del dato y no del azar: uno nuevo en cada render hacía que
    // el morph de Livewire tomara el campo por otro y lo reemplazara, y con
    // `.live` se perdía el foco a media escritura.
    $uid = $id ?? 'zygma-input-'.($campoDelModelo ? Str::slug($campoDelModelo) : Str::random(6));

    // `$errors` lo comparte un middleware del grupo `web`, y un paquete no
    // puede dar por hecho que está dentro de él: una plantilla de correo, un
    // PDF o una prueba renderizan sin sesión.
    $errors ??= new \Illuminate\Support\ViewErrorBag;
    $conError = $campoDelModelo && $errors->has($campoDelModelo);

    $esArea = $rows !== null;
    $cell = $cell && $esArea;

    // La celda: la lógica del área y su ancla, que es el borde de arriba del
    // <td> con alto cero, para que el área empiece en su esquina y crezca
    // hacia abajo en vez de salir debajo.
    $logicaCelda = <<<'JS'
    {
        titulo: (__TITULO__) || '',
        grande: false,
        ancho: 0,
        raiz: null,
        init() {
            this.raiz = this.$el;
            this.ancho = this.$el.closest('td')?.offsetWidth ?? 0;
        },
        ancla() {
            const td = this.raiz.closest('td') ?? this.raiz;
            return {
                getBoundingClientRect: () => {
                    const r = td.getBoundingClientRect();
                    return { x: r.left, y: r.top, left: r.left, top: r.top, right: r.right, bottom: r.top, width: r.width, height: 0 };
                },
                contextElement: td,
            };
        },
        avisar(nombre) {
            const raiz = this.raiz, area = this.$refs.area;
            this.$nextTick(() => raiz.dispatchEvent(new CustomEvent(nombre, { bubbles: true, detail: { value: area.value } })));
        },
        tecla(e) {
            if (e.key === 'Escape') {
                e.preventDefault();
                if (this.grande) { e.stopPropagation(); this.cancelar(); return }
                this.raiz.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true, cancelable: true }));
                return;
            }
            if (e.key !== 'Enter') return;
            if (this.grande) {
                if (e.ctrlKey || e.metaKey) { e.preventDefault(); this.avisar('zygma-cell-save') }
                return;
            }
            if (e.shiftKey) return;
            e.preventDefault();
            if (e.altKey) { document.execCommand('insertText', false, '\n'); return }
            this.avisar('zygma-cell-enter');
        },
        // Entra como un diálogo: sube 8 px y crece de 98 %, con el telón
        // apareciendo; con movimiento reducido, sin animar.
        agrandar() {
            this.grande = true;
            this.$nextTick(() => {
                this.$refs.area.focus();
                if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;
                const entrada = { duration: 200, easing: 'ease-out' };
                this.$refs.panel.animate([{ opacity: 0, transform: 'translateY(8px) scale(0.98)' }, { opacity: 1, transform: 'none' }], entrada);
                this.$refs.telon.animate([{ opacity: 0 }, { opacity: 1 }], entrada);
            });
        },
        cancelar() { this.grande = false; this.$nextTick(() => this.$refs.area.focus()) },
    }
    JS;
    $logicaCelda = str_replace('__TITULO__', $titleFrom ?? 'null', $logicaCelda);
    $acento = 'var(--ui-primary-500,var(--color-primary-500))';
    $panelAnclado = "w-96 border-2 border-[{$acento}]";
    // En grande, la caja de x-zygma-dialog (DUI-43): su superficie, radio,
    // borde y sombra. La superficie sale de zygma-dialog.css, que la
    // aplicación importa; `bg-panel` queda debajo de respaldo.
    $panelGrande = 'zygma-dialog-chrome inset-0! m-auto! h-[min(70vh,40rem)]! w-[min(44rem,92vw)]! overflow-hidden rounded-2xl border border-line '
        .'shadow-[0_24px_64px_-16px_rgba(0,0,0,0.45)] backdrop-blur-md dark:shadow-[0_28px_72px_-18px_rgba(0,0,0,0.8)]';
    // El dinero siempre va en caja, lleve símbolo o no: es la rama que monta
    // el elemento de Alpine, y sin ella el campo se queda sin conversión.
    $conAfijo = ! $esArea && ($prefix !== null || $suffix !== null || $money);

    // El campo mide 36 px de fuera a fuera, con afijos o sin ellos. Dentro de
    // la caja el marco lo pone ella, así que al campo le sobran sus dos
    // píxeles de borde; sin ese descuento, un campo con prefijo quedaría dos
    // píxeles más alto que su vecino y la fila saldría desalineada.
    $chico = $size === 'sm';
    $mini = $size === 'xs';
    $alto = match (true) {
        $esArea => 'py-2',
        $conAfijo => $mini ? 'h-[26px]' : ($chico ? 'h-[30px]' : 'h-[34px]'),
        default => $mini ? 'h-7' : ($chico ? 'h-8' : 'h-9'),
    };

    // El icono se aparta lo que mide más el aire de su lado: 16 px a 12 en
    // un formulario, 14 a 10 en `sm` y 14 a 8 en `xs`.
    $icono = $icon !== null && ! $conAfijo && ! $esArea && function_exists('svg')
        ? svg($icon, ($mini || $chico ? 'size-3.5 stroke-[1.5]' : 'size-4').' shrink-0', ['aria-hidden' => 'true'])
        : null;

    // En modo dinero el `wire:model` NO va al control: va al elemento de
    // Alpine que envuelve al campo, que es quien tiene los centavos. Lo que se
    // teclea es texto con comas y no serviría para guardar.
    $delCampo = $money
        ? $attributes->except(['class'])->whereDoesntStartWith('wire:model')
        : $attributes->except(['class']);

    $campo = $delCampo
        ->merge(['id' => $uid])
        ->class([
            'zygma-campo w-full bg-transparent text-content transition-colors',
            $mini ? 'text-base sm:text-[13px]' : 'text-base sm:text-sm',
            match (true) {
                $mini => 'rounded-md px-2',
                $chico => 'rounded-lg px-2.5',
                default => 'rounded-md px-3',
            },
            $mini ? 'ps-7' : ($chico ? 'ps-8' : 'ps-9') => $icono !== null,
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

    // Un ancho que llega en `class` gana al de siempre: los dos juntos, el
    // `w-full` ganaba por el orden de la hoja y el buscador de una barra
    // ocupaba la fila entera. Uno con prefijo (`sm:w-56`) deja el de base.
    $anchoPropio = (bool) preg_match('/(^|\s)!?w-/', (string) $attributes->get('class'));

    // El aviso va en la caja que envuelve al campo, no en el bloque entero.
    $marco = [
        'zygma-campo-invalid' => $conError,
        'zygma-campo-invalid-area' => $conError && $esArea,
        'zygma-campo-invalid-sufijo' => $conError && $suffix !== null,
    ];
@endphp

@unless ($cell)
@once('zygma-ui.input-styles')
<style>{!! app('zygma-ui.input-styles') !!}</style>
@endonce
@endunless

{{-- El JS sólo entra si hay un campo de dinero en la página: un formulario de
     texto no paga la conversión que no usa. --}}
@if ($money)
    @once('zygma-ui-money')
    <script>{!! app('zygma-ui.money') !!}</script>
    @endonce
@endif

@if ($cell)
    {{-- La raíz se queda en la celda, sin medir nada: el área sale al `body`. --}}
    <div x-data="{{ $logicaCelda }}" x-id="['zygma-area-titulo']" class="contents">
        <template x-teleport="body">
            <div>
                <div x-ref="telon" x-bind:hidden="! grande" x-on:click="cancelar()" class="zygma-dialog-backdrop fixed inset-0 z-40 bg-black/45" aria-hidden="true"></div>

                <div
                    x-ref="panel"
                    x-anchor.fixed.bottom-start="ancla()"
                    x-bind:role="grande ? 'dialog' : null"
                    x-bind:aria-modal="grande ? 'true' : null"
                    x-bind:aria-labelledby="grande ? $id('zygma-area-titulo') : null"
                    x-bind:style="{ minWidth: grande ? null : ancho + 'px' }"
                    x-bind:class="grande ? @js($panelGrande) : @js($panelAnclado)"
                    class="z-50 flex flex-col bg-panel"
                >
                    {{-- La cabecera de x-zygma-dialog: el distintivo, con un icono de
                         nota, y el título que da la celda. --}}
                    <div x-bind:hidden="! grande" class="flex items-center gap-3 px-5 pt-5">
                        <x-zygma-tile size="md" light="top-left">
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15.5 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V8.5L15.5 3Z"/><path d="M15 3v6h6"/><path d="M7 13h10"/><path d="M7 17h6"/></svg>
                        </x-zygma-tile>
                        <h2 x-bind:id="$id('zygma-area-titulo')" x-text="titulo" class="min-w-0 flex-1 truncate text-sm font-semibold leading-none text-content"></h2>
                    </div>

                    <textarea
                        x-ref="area"
                        rows="3"
                        x-init="$nextTick(() => { $el.focus(); $el.setSelectionRange($el.value.length, $el.value.length) })"
                        x-on:keydown="tecla($event)"
                        x-bind:class="grande ? 'mx-5 mt-4 mb-5 w-auto! flex-1 field-sizing-fixed rounded-lg border! border-line! bg-panel! px-3! focus:border-[var(--ui-primary-500,var(--color-primary-500))]!' : 'field-sizing-content max-h-[calc(8lh+1rem)]'"
                        {{ $attributes->except(['class'])->class([
                            'block min-h-[calc(3lh+1rem)] w-full resize-none border-0 bg-transparent px-4 py-2 text-base sm:text-sm text-content outline-none',
                            'aria-invalid:bg-[color-mix(in_oklab,var(--ui-danger)_7%,var(--ui-panel))]',
                        ]) }}
                    ></textarea>

                    <button type="button" x-bind:hidden="grande" x-on:click="agrandar()" aria-label="{{ __('zygma-ui::input.expand') }}" title="{{ __('zygma-ui::input.expand') }}"
                            class="absolute end-1 top-1 inline-flex size-6 cursor-pointer items-center justify-center rounded text-content-muted transition-colors hover:bg-panel-alt hover:text-content">
                        <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 3h6v6"/><path d="M9 21H3v-6"/><path d="M21 3l-7 7"/><path d="M3 21l7-7"/></svg>
                    </button>

                    <div x-bind:hidden="! grande" class="flex items-center justify-end gap-2 border-t border-line bg-panel-alt/40 px-5 py-3.5">
                        <x-zygma-btn type="button" variant="ghost" x-on:click="cancelar()">{{ __('zygma-ui::input.cancel') }}</x-zygma-btn>
                        <x-zygma-btn type="button" variant="primary" x-on:click="avisar('zygma-cell-save')">{{ __('zygma-ui::input.save') }}</x-zygma-btn>
                    </div>
                </div>
            </div>
        </template>
    </div>
@else
<div {{ $attributes->only('class')->class(['w-full' => ! $anchoPropio]) }}>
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
        <div @class(['zygma-campo-caja', 'zygma-campo-caja-sm' => $chico, 'zygma-campo-caja-xs' => $mini] + $marco) {{ $alpine }}>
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
            @if ($icono)
                <span @class(['pointer-events-none absolute inset-y-0 start-0 flex items-center text-content-subtle', $mini ? 'ps-2' : ($chico ? 'ps-2.5' : 'ps-3')]) aria-hidden="true">
                    {{ $icono }}
                </span>
            @endif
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
@endif
