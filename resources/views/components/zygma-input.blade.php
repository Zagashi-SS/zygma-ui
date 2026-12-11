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

    Con `type="password"` trae lo que traía la contraseña de TallStackUI
    (DUI-80): un botón al final para ver lo escrito, con `aria-pressed`, y
    un aviso mientras Bloq Mayús está activado. Sin prop nuevo: es la
    contraseña de siempre. Con prefijo o sufijo no lleva botón.

    Esa contraseña admite dos botones más, a la izquierda del de ver. Con
    `generate` uno escribe una al azar —12 caracteres, o los que diga el
    prop—, la deja a la vista y la manda al dato enlazado; con `copy` otro
    copia lo escrito. Son para el alta de un usuario, donde la contraseña la
    pone quien administra y se la tiene que pasar a alguien.

    Con `mx` es una clave de México —`curp`, `rfc` o `nss`—, lo que piden
    x-zygma-curp, x-zygma-rfc y x-zygma-nss. Lo que se teclea o se pega queda en
    mayúsculas y sin espacios ni guiones, un contador dice cuánto falta y,
    al completar o al salir, el campo da el mismo veredicto que las reglas
    `Rules\Curp`, `Rules\Rfc` y `Rules\Nss`. El valor es del control,
    como en la contraseña: el `wire:model` se queda en el `<input>`.
--}}
@props([
    'label' => null,
    'hint' => null,
    // El «?» junto al rótulo (x-zygma-tooltip), para lo que el campo quiere
    // decir y no tiene que estar siempre a la vista. Lo que se lee para
    // actuar va en `hint`.
    'tooltip' => null,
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
    // Modo número: los decimales que lleva, 0 para un entero. El campo enseña
    // «1,250.5» y lo que viaja es el número, 1250.5, o null si queda vacío.
    // `min` y `max` lo recortan al salir. Lo pide x-zygma-number.
    'number' => null,
    // Con `number`, botones de paso a los lados —menos y más—, que respetan
    // `min` y `max`; las flechas del teclado hacen lo mismo. Ocupan el lugar
    // del prefijo y del sufijo.
    'stepper' => false,
    // Modo teléfono: las ladas que ofrece, como las arma
    // `Support\Paises::telefonos()`, y la elegida al empezar. Lo que viaja es
    // el número internacional: «+525512345678». Lo pide x-zygma-phone.
    'phone' => null,
    'country' => null,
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
    // Con `type="password"`: un botón que escribe una contraseña al azar, la
    // enseña y la manda al dato. `generate` a secas son 12 caracteres;
    // `generate="16"`, los que diga. Sin los que se confunden (0 y O, 1 y l).
    'generate' => false,
    // Con `type="password"`: un botón que copia lo escrito.
    'copy' => false,
    // Una clave de México: 'curp', 'rfc' o 'nss'. Solo en el campo suelto,
    // sin prefijo, sufijo ni contraseña.
    'mx' => null,
    // Con `mx="rfc"`: 'fisica' (13 caracteres) o 'moral' (12); sin él, las dos.
    'mxKind' => null,
    // Con `mx`, expresiones de JS para cruzar, como `titleFrom`: la fecha de
    // nacimiento en AAAA-MM-DD y, en el RFC, la CURP. Un cruce que no cuadra
    // es aviso: se deja guardar.
    'birthFrom' => null,
    'curpFrom' => null,
])

@php
    // Enlace, id y error salen de `Support\Campo`, el mismo para todos los campos (DUI-55).
    $pieza = \Zygma\Ui\Support\Campo::de($attributes, 'zygma-input', $id, $errors ?? null);
    $uid = $pieza->id;
    $errors ??= new \Illuminate\Support\ViewErrorBag;
    $conError = $pieza->error !== null;
    $describe = $pieza->describe($hint);

    $esArea = $rows !== null;
    $cell = $cell && $esArea;

    // Los tres modos en que lo que viaja no es lo que se ve: el valor lo
    // tiene un elemento de Alpine alrededor del control, y no el control.
    $numero = $number !== null && ! $money && ! $esArea;
    $telefono = is_array($phone) && $phone !== [] && ! $money && ! $numero && ! $esArea;
    $conMotor = $money || $numero || $telefono;
    $conPasos = $numero && $stepper;
    $lada = $telefono ? (array_key_exists((string) $country, $phone) ? (string) $country : (string) array_key_first($phone)) : null;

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
        // Con los modificadores de la tecla, que el `CustomEvent` no lleva: con
        // Ctrl, la celda guarda y pide fila.
        avisar(nombre, e = null) {
            const raiz = this.raiz, area = this.$refs.area, ctrlKey = !! e?.ctrlKey, metaKey = !! e?.metaKey;
            // Desde el diálogo, se cierra antes de avisar (DUI-66): abierto, lo
            // de fuera está `inert`, y la celda no podría tomar el foco al guardar.
            if (this.$refs.panel.open) this.$refs.panel.close();
            this.$nextTick(() => raiz.dispatchEvent(new CustomEvent(nombre, { bubbles: true, detail: { value: area.value, ctrlKey, metaKey } })));
        },
        tecla(e) {
            // A media composición (IME), Enter y Escape son del IME: ni guardan
            // ni cancelan, y no llegan a la celda.
            if (e.isComposing || e.keyCode === 229) { if (e.key === 'Enter' || e.key === 'Escape') e.stopPropagation(); return }
            // Escape no sale del área: el `body` lo llevaría a `window`, donde lo
            // oyen un slide o un diálogo de fuera. La celda recibe el reenviado.
            if (e.key === 'Escape') {
                e.preventDefault();
                e.stopPropagation();
                if (this.grande) { this.cancelar(); return }
                this.raiz.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true, cancelable: true }));
                return;
            }
            // Tab, anclada, sale reenviado desde la raíz, como Escape (DUI-66):
            // el motor lo oye en la celda, sin `window` ni `_x_teleportBack`.
            // El reenviado burbujea, así que quien oye en `window` lo sigue
            // oyendo. En grande, Tab es del panel (`atrapar`).
            if (e.key === 'Tab' && ! this.grande) {
                e.preventDefault();
                e.stopPropagation();
                this.raiz.dispatchEvent(new KeyboardEvent('keydown', { key: 'Tab', shiftKey: e.shiftKey, bubbles: true, cancelable: true }));
                return;
            }
            if (e.key !== 'Enter') return;
            if (this.grande) {
                if (e.ctrlKey || e.metaKey) { e.preventDefault(); this.avisar('zygma-cell-save', e) }
                return;
            }
            if (e.shiftKey) return;
            e.preventDefault();
            if (e.altKey) { document.execCommand('insertText', false, '\n'); return }
            this.avisar('zygma-cell-enter', e);
        },
        // Entra como un diálogo modal (DUI-66): sube 8 px y crece de 98 %, con
        // el telón apareciendo; con movimiento reducido, sin animar.
        agrandar() {
            this.grande = true;
            this.$nextTick(() => {
                this.$refs.panel.showModal();
                this.$refs.area.focus();
                if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;
                const entrada = { duration: 200, easing: 'ease-out' };
                this.$refs.panel.animate([{ opacity: 0, transform: 'translateY(8px) scale(0.98)' }, { opacity: 1, transform: 'none' }], entrada);
                this.$refs.panel.animate([{ opacity: 0 }, { opacity: 1 }], { ...entrada, pseudoElement: '::backdrop' });
            });
        },
        cancelar() {
            this.grande = false;
            if (this.$refs.panel.open) this.$refs.panel.close();
            this.$nextTick(() => this.$refs.area.focus());
        },
        // La salida del foco, avisada desde la raíz con `zygma-cell-leave`
        // (DUI-66): a algo enfocable fuera del área y de su panel. A un hueco
        // sin foco no, como en el motor: cortaría una elección a medias.
        salir(e) {
            const a = e.relatedTarget;
            if (! a || this.$refs.panel.contains(a) || this.raiz.contains(a)) return;
            this.raiz.dispatchEvent(new CustomEvent('zygma-cell-leave', { bubbles: true, detail: { relatedTarget: a } }));
        },
        // En grande el panel es un diálogo: Tab recorre el área y sus dos
        // botones sin salir —en `window` la celda lo tomaría por guardar y
        // avanzar— y Escape desde un botón vuelve, como desde el área.
        atrapar(e) {
            if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); this.cancelar(); return }
            if (e.key !== 'Tab') return;
            e.preventDefault();
            e.stopPropagation();
            const paradas = [...this.$refs.panel.querySelectorAll('textarea, button')].filter((el) => ! el.closest('[hidden]'));
            const i = paradas.indexOf(document.activeElement);
            paradas[(i + (e.shiftKey ? -1 : 1) + paradas.length) % paradas.length].focus();
        },
    }
    JS;
    $logicaCelda = str_replace('__TITULO__', $titleFrom ?? 'null', $logicaCelda);
    $acento = 'var(--ui-primary-500,var(--color-primary-500))';
    // 24rem, sin pasar del ancho de la ventana: en un celular de 360 px el ⤢
    // quedaba fuera, y es la vía al salto de línea donde no hay Mayús+Enter.
    $panelAnclado = "w-96 max-w-[calc(100vw-10px)] border-2 border-[{$acento}]";
    // En grande, la caja de x-zygma-dialog (DUI-43): su superficie, radio,
    // borde y sombra. La superficie sale de zygma-dialog.css, que la
    // aplicación importa; `bg-panel` queda debajo de respaldo.
    $panelGrande = 'zygma-dialog-chrome inset-0! m-auto! h-[min(70vh,40rem)]! w-[min(44rem,92vw)]! overflow-hidden rounded-2xl border border-line '
        .'shadow-[0_24px_64px_-16px_rgba(0,0,0,0.45)] backdrop-blur-md dark:shadow-[0_28px_72px_-18px_rgba(0,0,0,0.8)]';
    // El dinero siempre va en caja, lleve símbolo o no: es la rama que monta
    // el elemento de Alpine, y sin ella el campo se queda sin conversión.
    $conAfijo = ! $esArea && ($prefix !== null || $suffix !== null || $conMotor);

    // La contraseña con su botón de ver: solo en el campo suelto, porque en
    // la caja de un afijo el final es del sufijo.
    $esClave = $type === 'password' && ! $esArea && ! $conAfijo;

    // Generar y copiar son de esa contraseña con botón: sin él no hay final
    // donde ponerlos. Cada botón mide lo que el de ver, y la vista le dice a
    // la hoja cuánto ocupan juntos para que el campo les deje su aire.
    $generar = $esClave && $generate !== false && $generate !== null;
    $copiar = $esClave && (bool) $copy;
    $conExtras = $generar || $copiar;
    $finClave = (1 + (int) $generar + (int) $copiar) * ($size === 'xs' ? 1.75 : ($size === 'sm' ? 2 : 2.25));
    // La clave de México va en el campo suelto: en la caja de un afijo o
    // en la contraseña, el final del campo ya tiene dueño.
    $claveMx = in_array($mx, ['curp', 'rfc', 'nss'], true) && ! $esArea && ! $conAfijo && ! $esClave;
    if ($claveMx) {
        $describe = trim(($describe ?? '').' '.$uid.'-mx');
    }
    $botonClave = 'flex cursor-pointer items-center justify-center text-content-subtle transition-colors hover:text-content focus-visible:text-content focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-60';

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

    // En modo dinero, número o teléfono el `wire:model` NO va al control: va
    // al elemento de Alpine que envuelve al campo, que es quien tiene el
    // valor. Lo que se teclea es texto con comas o espacios y no serviría
    // para guardar.
    $delCampo = $conMotor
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
            // El aire del botón de ver y, con error, también el del aviso.
            // Con generar o copiar el aire lo pone la hoja, que sabe
            // cuántos botones hay (`zygma-campo-clave-botones`).
            'pe-9' => $esClave && ! $conError && ! $conExtras,
            'pe-16' => $esClave && $conError && ! $conExtras,
            'placeholder:text-content-subtle focus:outline-none',
            'disabled:cursor-not-allowed disabled:opacity-60',
            $alto,
            'border border-content-subtle hover:border-content-muted' => ! $conAfijo,
            'focus-visible:ring-2 focus-visible:ring-primary-600 dark:focus-visible:ring-primary-500' => ! $conAfijo,
            'rounded-none' => $conAfijo,
            // El dinero se lee por la derecha, que es donde coinciden los
            // puntos decimales de una columna.
            'text-right tabular-nums' => $money || $numero,
            'tabular-nums' => $telefono,
        ]);

    // La clave: el motor normaliza lo que se teclea y da el veredicto. Sin
    // `maxlength`, que cortaría un pegado con espacios antes de limpiarlo.
    if ($claveMx) {
        $campo = $campo->merge([
            'autocomplete' => 'off',
            'autocapitalize' => 'characters',
            'spellcheck' => 'false',
            'inputmode' => $mx === 'nss' ? 'numeric' : 'text',
            'x-ref' => 'campo',
            'x-on:input' => 'alEscribir()',
            'x-on:blur' => 'alSalir()',
            'x-bind:aria-invalid' => "estado === 'error' || (servidor && ! tocado) ? 'true' : null",
        ]);
    }
    $mxDatos = $claveMx ? \Illuminate\Support\Js::from([
        'clave' => $mx,
        'tipo' => in_array($mxKind, ['fisica', 'moral'], true) ? $mxKind : null,
        'entidades' => $mx === 'curp'
            ? array_map(fn (array $estado): string => $estado['nombre'], \Zygma\Ui\Support\Mx::ESTADOS) + [\Zygma\Ui\Support\Mx::EXTRANJERO => __('zygma-ui::mx.campo.extranjero')]
            : (object) [],
        'inconvenientes' => match ($mx) {
            'curp' => explode(' ', \Zygma\Ui\Support\Mx::CURP_INCONVENIENTES),
            'rfc' => explode(' ', \Zygma\Ui\Support\Mx::RFC_INCONVENIENTES),
            default => [],
        },
        'textos' => __('zygma-ui::mx.campo'),
    ]) : null;
    $mxCruces = '{ nacimiento: () => ('.($birthFrom ?: 'null').'), curp: () => ('.($curpFrom ?: 'null').') }';

    // El enlace de Alpine con Livewire, igual que en <x-zygma-select>:
    // `x-modelable` expone `centavos` y el `wire:model` del elemento se ata a
    // esa propiedad en vez de al texto del campo.
    $limite = fn (string $nombre): ?float => is_numeric($attributes->get($nombre)) ? (float) $attributes->get($nombre) : null;
    $alpine = match (true) {
        $money => $attributes->whereStartsWith('wire:model')->merge([
            'x-data' => 'zygmaMoney({ decimales: '.(int) $decimals.' })',
            'x-modelable' => 'centavos',
        ]),
        $numero => $attributes->whereStartsWith('wire:model')->merge([
            'x-data' => 'zygmaNumber('.\Illuminate\Support\Js::from(['decimales' => (int) $number, 'min' => $limite('min'), 'max' => $limite('max')]).')',
            'x-modelable' => 'valor',
        ]),
        $telefono => $attributes->whereStartsWith('wire:model')->merge([
            'x-data' => 'zygmaPhone('.\Illuminate\Support\Js::from(['paises' => $phone, 'pais' => $lada]).')',
            'x-modelable' => 'valor',
        ]),
        default => new \Illuminate\View\ComponentAttributeBag,
    };

    // Un ancho que llega en `class` gana al de siempre: los dos juntos, el
    // `w-full` ganaba por el orden de la hoja y el buscador de una barra
    // ocupaba la fila entera. Uno con prefijo (`sm:w-56`) deja el de base.
    $anchoPropio = (bool) preg_match('/(^|\s)!?w-/', (string) $attributes->get('class'));

    // El aviso va en la caja que envuelve al campo, no en el bloque entero.
    $marco = [
        'zygma-campo-invalid' => $conError,
        'zygma-campo-invalid-area' => $conError && $esArea,
        'zygma-campo-clave' => $esClave,
        'zygma-campo-clave-botones' => $conExtras,
        'zygma-campo-mx' => $claveMx,
    ];
@endphp

@unless ($cell)
@include('zygma-ui::parts.hojas.input')
@endunless

{{-- La lada abre el mismo panel que x-zygma-select: su hoja y la del cromo. --}}
@if ($telefono)
@include('zygma-ui::parts.hojas.dialog')
@include('zygma-ui::parts.hojas.select')
@endif

{{-- El JS sólo entra si hay un campo de dinero, número o teléfono en la
     página: un formulario de texto no paga la conversión que no usa. --}}
@if ($conMotor)
    @assets
    <script>{!! app('zygma-ui.money') !!}</script>
    @endassets
@endif

@if ($claveMx)
    @assets
    <script>{!! app('zygma-ui.mx') !!}</script>
    @endassets
@endif

{{-- Generar y copiar traen su lógica; ver lo escrito no la necesita. --}}
@if ($conExtras)
    @assets
    <script>{!! app('zygma-ui.password') !!}</script>
    @endassets
@endif

@if ($cell)
    {{-- La raíz se queda en la celda, sin medir nada: el área sale al `body`. --}}
    <div x-data="{{ $logicaCelda }}" x-id="['zygma-area-titulo']" class="contents">
        {{-- El panel es un `<dialog>` (DUI-66). Anclado va cerrado y a la vista
             por su clase, como un elemento cualquiera; en grande se abre con
             `showModal()`: lo de fuera queda `inert` sin código, y el telón es
             su `::backdrop`. Así, al cerrar, el foco vuelve al área y no a la
             celda, que lo tenía al montarse. Sale al `body` con `x-teleport`:
             el motor sigue `_x_teleportBack` para contarlo como de la celda. --}}
        <template x-teleport="body">
                <dialog
                    x-ref="panel"
                    x-anchor.fixed.bottom-start="ancla()"
                    x-on:keydown="grande && atrapar($event)"
                    x-on:focusout="salir($event)"
                    x-on:cancel.prevent="cancelar()"
                    x-on:click="grande && $event.target === $el && cancelar()"
                    x-bind:role="grande ? null : 'none'"
                    x-bind:aria-labelledby="grande ? $id('zygma-area-titulo') : null"
                    x-bind:style="{ minWidth: grande ? null : `min(${ancho}px, 100vw - 10px)` }"
                    x-bind:class="grande ? @js($panelGrande) : @js($panelAnclado)"
                    class="inset-auto z-50 m-0 flex flex-col bg-panel p-0 text-content backdrop:bg-[var(--ui-dialog-backdrop,rgb(0_0_0/0.45))] backdrop:backdrop-blur-[3px]"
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
                        x-bind:enterkeyhint="grande ? 'enter' : 'done'"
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
                </dialog>
        </template>
    </div>
@else
<div {{ $attributes->only('class')->class(['w-full' => ! $anchoPropio]) }}>
    @if ($label)
        {{-- Con `tooltip`, el «?» va junto al rótulo y fuera de él: dentro
             se metería en el nombre del campo. --}}
        <div @class(['mb-1 flex items-center gap-1.5' => $tooltip])>
        <label for="{{ $uid }}" @class(['block text-sm font-medium text-content', 'mb-1' => ! $tooltip])>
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
        @if ($tooltip)
            <x-zygma-tooltip :text="$tooltip" />
        @endif
        </div>
    @endif

    @if ($conAfijo)
        <div @class(['zygma-campo-caja', 'zygma-campo-caja-sm' => $chico, 'zygma-campo-caja-xs' => $mini] + $marco) {{ $alpine }}>
            @if ($conPasos)
                <button type="button" class="zygma-campo-afijo zygma-campo-paso" x-on:click="paso(-1)"
                        x-bind:disabled="limiteBajo()" aria-label="{{ __('zygma-ui::input.decrease') }}"
                        @disabled($attributes->get('disabled'))>
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" aria-hidden="true"><path d="M5 12h14"/></svg>
                </button>
            @elseif ($telefono)
                {{-- La lada: un botón con la bandera y el código que abre el
                     mismo panel que x-zygma-select —sus clases, su búsqueda, sus
                     filas con bandera—, en vez de la lista del navegador, que
                     no enseña banderas y se ve distinta en cada sistema. --}}
                <button type="button" x-ref="disparadorLada" class="zygma-campo-afijo cursor-pointer"
                        x-on:click="abierto ? cerrar() : abrir()" x-on:keydown.down.prevent="abrir()"
                        aria-haspopup="listbox" x-bind:aria-expanded="abierto" aria-controls="{{ $uid }}-ladas"
                        x-bind:aria-label="@js(__('zygma-ui::input.phone_country')) + ': ' + paises[pais].nombre + ' +' + paises[pais].codigo"
                        aria-label="{{ __('zygma-ui::input.phone_country') }}: {{ $phone[$lada]['nombre'] }} +{{ $phone[$lada]['codigo'] }}"
                        @disabled($attributes->get('disabled'))>
                    <span class="flex items-center gap-1.5 whitespace-nowrap tabular-nums" aria-hidden="true">
                        <img src="{{ $phone[$lada]['bandera'] }}" x-bind:src="paises[pais].bandera" alt="" width="18" height="18" class="size-[18px] shrink-0 rounded-full shadow-[0_0_0_1px_rgb(0_0_0/0.1)]">
                        <span x-text="'+' + paises[pais].codigo">+{{ $phone[$lada]['codigo'] }}</span>
                        <svg class="size-3.5 opacity-70" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
                    </span>
                </button>

                <template x-teleport="body">
                    <div x-ref="panelLada" x-show="abierto" x-cloak
                         x-on:keydown.escape.prevent.stop="cerrar(true)"
                         x-on:click.outside="if (! $refs.disparadorLada.contains($event.target)) cerrar()"
                         x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
                         x-anchor.fixed.bottom-start.offset.6="abierto && { getBoundingClientRect: () => $root.getBoundingClientRect(), contextElement: $root }"
                         x-bind:style="{ width: abierto ? $root.offsetWidth + 'px' : null }"
                         class="zygma-select-panel zygma-dialog-chrome z-50 overflow-hidden rounded-lg border border-line backdrop-blur-md shadow-[0_24px_64px_-16px_rgba(0,0,0,0.45)] dark:shadow-[0_28px_72px_-18px_rgba(0,0,0,0.8)]">
                        <div x-show="Object.keys(paises).length > 6" class="border-b border-line p-2">
                            <input type="text" x-ref="buscaLada" x-model="busqueda"
                                   x-on:keydown.down.prevent="mover(1)" x-on:keydown.up.prevent="mover(-1)" x-on:keydown.enter.prevent="elegir(activo)"
                                   placeholder="{{ __('zygma-ui::select.search') }}" aria-label="{{ __('zygma-ui::select.search') }}" autocomplete="off" spellcheck="false"
                                   class="w-full rounded border border-line bg-panel-alt/60 px-2.5 py-1.5 text-base text-content placeholder:text-content-muted focus:border-primary-600 focus:outline-none sm:text-sm dark:focus:border-primary-500">
                        </div>
                        <ul id="{{ $uid }}-ladas" role="listbox" aria-label="{{ __('zygma-ui::input.phone_country') }}" class="max-h-64 overflow-y-auto overscroll-contain"
                            x-on:keydown.down.prevent="mover(1)" x-on:keydown.up.prevent="mover(-1)" x-on:keydown.enter.prevent="elegir(activo)">
                            <template x-for="(iso, i) in visibles" :key="iso">
                                <li>
                                    <button type="button" role="option" tabindex="-1" x-bind:aria-selected="iso === pais"
                                            x-on:click="elegir(i)" x-on:mouseenter="activo = i"
                                            class="flex w-full cursor-pointer items-center gap-2.5 py-2 ps-3 pe-3 text-start text-sm transition-colors"
                                            x-bind:class="{
                                                'zygma-select-option-chosen font-semibold text-content': iso === pais,
                                                'zygma-select-option-hover text-content': iso !== pais && activo === i,
                                                'text-content-muted': iso !== pais && activo !== i,
                                            }">
                                        <span class="flex size-4 shrink-0 items-center justify-center rounded border transition-colors"
                                              x-bind:class="iso === pais ? 'border-primary-600 bg-primary-600 dark:border-primary-500 dark:bg-primary-500' : 'border-content-subtle'">
                                            <svg x-show="iso === pais" x-cloak class="size-2.5 text-white dark:text-content-invert" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                                        </span>
                                        <img x-bind:src="paises[iso].bandera" alt="" loading="lazy" decoding="async" width="20" height="20" class="size-5 shrink-0 rounded-full">
                                        <span class="min-w-0 flex-1 truncate" x-text="paises[iso].nombre"></span>
                                        <span class="shrink-0 text-xs font-normal text-content-muted tabular-nums" x-text="'+' + paises[iso].codigo"></span>
                                    </button>
                                </li>
                            </template>
                            <li x-show="! visibles.length" x-cloak class="px-3 py-6 text-center text-sm text-content-muted">{{ __('zygma-ui::input.phone_empty') }}</li>
                        </ul>
                    </div>
                </template>
            @elseif (isset($prefix))
                <span class="zygma-campo-afijo">{{ $prefix }}</span>
            @endif

            @if ($money || $numero)
                {{-- `type="text"` y no `number`: un campo numérico no admite
                     separadores de millares ni deja poner el cursor donde
                     haga falta. Lo que restringe la entrada es `alEscribir`. --}}
                <input type="text" inputmode="{{ $numero && (int) $number === 0 ? 'numeric' : 'decimal' }}" autocomplete="off"
                       x-ref="campo" x-model="texto"
                       @if ($conPasos) x-on:keydown.up.prevent="paso(1)" x-on:keydown.down.prevent="paso(-1)" @endif
                       x-on:focus="alEntrar()" x-on:input="alEscribir()" x-on:blur="alSalir()"
                       {{ $campo }} @if ($conError) aria-invalid="true" @endif @if ($describe) aria-describedby="{{ $describe }}" @endif>
            @elseif ($telefono)
                {{-- El ejemplo del país hace de `placeholder`: dice cuántos
                     dígitos van y cómo se agrupan. --}}
                <input type="tel" inputmode="tel" autocomplete="tel-national"
                       x-ref="campo" x-model="texto" x-on:input="alEscribir()" x-on:blur="alSalir()"
                       @unless ($attributes->has('placeholder')) placeholder="{{ $phone[$lada]['ejemplo'] }}" x-bind:placeholder="paises[pais].ejemplo" @endunless
                       {{ $campo }} @if ($conError) aria-invalid="true" @endif @if ($describe) aria-describedby="{{ $describe }}" @endif>
            @else
                <input type="{{ $type }}" {{ $campo }} @if ($conError) aria-invalid="true" @endif @if ($describe) aria-describedby="{{ $describe }}" @endif>
            @endif

            @if ($conPasos)
                <button type="button" class="zygma-campo-afijo zygma-campo-paso" x-on:click="paso(1)"
                        x-bind:disabled="limiteAlto()" aria-label="{{ __('zygma-ui::input.increase') }}"
                        @disabled($attributes->get('disabled'))>
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" aria-hidden="true"><path d="M5 12h14M12 5v14"/></svg>
                </button>
            @elseif (isset($suffix))
                <span class="zygma-campo-afijo">{{ $suffix }}</span>
            @endif
        </div>
    @elseif ($esArea)
        <div @class(['relative'] + $marco)>
            <textarea rows="{{ $rows }}" {{ $campo }} @if ($conError) aria-invalid="true" @endif @if ($describe) aria-describedby="{{ $describe }}" @endif>{{ $slot }}</textarea>
        </div>
    @else
        {{-- La contraseña envuelve campo y aviso en un `contents`: los dos
             leen el mismo estado y la caja `relative` sigue midiendo solo el
             campo, que es donde se centran el botón y el aviso de error. --}}
        @if ($conExtras)
        <div x-data="zygmaClave({{ \Illuminate\Support\Js::from([
            'largo' => is_numeric($generate) ? (int) $generate : 12,
            'generada' => __('zygma-ui::input.password_generated'),
            'copiado' => __('zygma-ui::input.password_copied'),
            'fallo' => __('zygma-ui::input.copy_failed'),
        ]) }})" class="contents">
        @elseif ($esClave)
        <div x-data="{ ver: false, mayus: false }" class="contents">
        @elseif ($claveMx)
        {{-- `data-servidor` cambia con cada render: así el motor sabe que hay
             un error del servidor nuevo, que manda sobre su pista. --}}
        <div x-data="zygmaMx({{ $mxDatos }}, {{ $mxCruces }})" data-servidor="{{ $conError ? 1 : 0 }}" class="contents">
        @endif
        {{-- Con la clave, el error del navegador se pinta como el del servidor.
             En cadena y no en objeto: así no le quita a la caja la clase que
             trae del servidor. --}}
        <div @class(['relative'] + $marco) @if ($conExtras) style="--zygma-clave-fin: {{ $finClave }}rem" @endif @if ($claveMx) x-bind:class="estado === 'error' ? 'zygma-campo-invalid' : ''" @endif>
            @if ($icono)
                <span @class(['pointer-events-none absolute inset-y-0 start-0 flex items-center text-content-subtle', $mini ? 'ps-2' : ($chico ? 'ps-2.5' : 'ps-3')]) aria-hidden="true">
                    {{ $icono }}
                </span>
            @endif
            @if ($esClave)
                {{-- Bloq Mayús se lee de cada tecla: el navegador no avisa
                     cuando cambia, y al salir del campo el aviso se va. --}}
                <input type="password" x-bind:type="ver ? 'text' : 'password'"
                       @if ($conExtras) x-ref="clave" @endif
                       x-on:keydown="mayus = $event.getModifierState?.('CapsLock') ?? false"
                       x-on:keyup="mayus = $event.getModifierState?.('CapsLock') ?? false"
                       x-on:blur="mayus = false"
                       {{ $campo }} @if ($conError) aria-invalid="true" @endif @if ($describe) aria-describedby="{{ $describe }}" @endif>

                @if ($conExtras)
                    {{-- Generar y copiar, a la izquierda del de ver y antes
                         que él en el marcado: Tab los recorre en el orden
                         en que se leen. --}}
                    <div @class(['absolute inset-y-0 flex', $mini ? 'end-7' : ($chico ? 'end-8' : 'end-9')])>
                        @if ($generar)
                            {{-- De solo lectura tampoco genera: escribiría
                                 en un dato que no se edita. --}}
                            <button type="button" x-on:click="generar()"
                                    aria-label="{{ __('zygma-ui::input.generate_password') }}" title="{{ __('zygma-ui::input.generate_password') }}"
                                    @disabled($attributes->get('disabled') || $attributes->get('readonly'))
                                    @class([$botonClave, $mini ? 'w-7' : ($chico ? 'w-8' : 'w-9')])>
                                <svg @class([$mini || $chico ? 'size-3.5' : 'size-4']) viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21.64 3.64-1.28-1.28a1.21 1.21 0 0 0-1.72 0L2.36 18.64a1.21 1.21 0 0 0 0 1.72l1.28 1.28a1.2 1.2 0 0 0 1.72 0L21.64 5.36a1.2 1.2 0 0 0 0-1.72"/><path d="m14 7 3 3"/><path d="M5 6v4"/><path d="M19 14v4"/><path d="M10 2v2"/><path d="M7 8H3"/><path d="M21 16h-4"/><path d="M11 3H9"/></svg>
                            </button>
                        @endif
                        @if ($copiar)
                            <button type="button" x-on:click="copiar()"
                                    aria-label="{{ __('zygma-ui::input.copy_password') }}" title="{{ __('zygma-ui::input.copy_password') }}"
                                    @disabled($attributes->get('disabled'))
                                    @class([$botonClave, $mini ? 'w-7' : ($chico ? 'w-8' : 'w-9')])>
                                <svg x-show="! copiado" @class([$mini || $chico ? 'size-3.5' : 'size-4']) viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="14" height="14" x="8" y="8" rx="2"/><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"/></svg>
                                <svg x-show="copiado" x-cloak @class(['text-success', $mini || $chico ? 'size-3.5' : 'size-4']) viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                            </button>
                        @endif
                    </div>
                @endif

                {{-- El rótulo no cambia y `aria-pressed` dice si está a la
                     vista: es el patrón de un botón de dos estados. --}}
                <button type="button" x-on:click="ver = ! ver" x-bind:aria-pressed="ver ? 'true' : 'false'" aria-pressed="false"
                        aria-label="{{ __('zygma-ui::input.show_password') }}" title="{{ __('zygma-ui::input.show_password') }}"
                        @disabled($attributes->get('disabled'))
                        @class([
                            'absolute inset-y-0 end-0 flex cursor-pointer items-center justify-center text-content-subtle transition-colors hover:text-content focus-visible:text-content focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-60',
                            $mini ? 'w-7' : ($chico ? 'w-8' : 'w-9'),
                        ])>
                    <svg x-show="! ver" @class([$mini || $chico ? 'size-3.5' : 'size-4']) viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.06 12.35a1 1 0 0 1 0-.7 10.75 10.75 0 0 1 19.88 0 1 1 0 0 1 0 .7 10.75 10.75 0 0 1-19.88 0"/><circle cx="12" cy="12" r="3"/></svg>
                    <svg x-show="ver" x-cloak @class([$mini || $chico ? 'size-3.5' : 'size-4']) viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c4.97 0 8.5 3.5 9.94 6.65a1 1 0 0 1 0 .7 10.8 10.8 0 0 1-1.66 2.6"/><path d="M14.08 14.16a3 3 0 0 1-4.17-4.17"/><path d="M17.48 17.5A10.75 10.75 0 0 1 2.06 12.35a1 1 0 0 1 0-.7 10.8 10.8 0 0 1 4.45-5.15"/><path d="m2 2 20 20"/></svg>
                </button>

                @if ($conExtras)
                    {{-- «Copiado», «Contraseña generada»: una burbuja sobre
                         los botones, que no empuja el formulario al salir y
                         al irse. Es una región viva y por eso está siempre en
                         la página, vacía, como el aviso de Bloq Mayús. --}}
                    <span role="status" x-text="aviso"
                          class="pointer-events-none absolute end-0 bottom-full z-10 mb-1.5 rounded-md bg-content px-2 py-1 text-xs font-medium whitespace-nowrap text-content-invert shadow-sm empty:hidden"></span>
                @endif
            @else
                <input type="{{ $type }}" {{ $campo }} @if ($conError) aria-invalid="true" @endif @if ($describe) aria-describedby="{{ $describe }}" @endif>
                @if ($claveMx)
                    <span x-show="valor.length" x-cloak x-text="valor.length + '/' + largo" aria-hidden="true"
                          class="zygma-mx-cuenta pointer-events-none absolute inset-y-0 flex items-center text-xs text-content-subtle tabular-nums"></span>
                @endif
            @endif
        </div>

        {{-- Siempre en la página y vacío hasta que hace falta: una región
             viva que aparece con su texto no siempre se anuncia. Vacía no
             ocupa alto. --}}
        @if ($esClave)
            <p role="status" class="mt-1.5 text-xs text-warning empty:mt-0" x-text="mayus ? @js(__('zygma-ui::input.caps_lock')) : ''"></p>
        </div>
        @endif

        {{-- La pista y el veredicto de la clave, en una región viva que está
             siempre en la página y vacía hasta que hace falta. El contador no
             se anuncia: diría cada tecla. --}}
        @if ($claveMx)
            <div class="mt-1.5 flex items-start gap-1.5 text-xs has-[p:empty]:mt-0"
                 x-bind:class="{ 'text-content-muted': estado === 'pista', 'text-success': estado === 'ok', 'text-warning': estado === 'aviso', 'text-danger': estado === 'error' }">
                <svg x-show="mostrar && estado === 'ok'" x-cloak class="mt-px size-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                <svg x-show="mostrar && estado === 'aviso'" x-cloak class="mt-px size-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>
                <p id="{{ $uid }}-mx" role="status" x-text="mostrar ? texto : ''"></p>
            </div>
        </div>
        @endif
    @endif

    @include('zygma-ui::parts.pie', ['pieza' => $pieza, 'hint' => $hint])
</div>
@endif
