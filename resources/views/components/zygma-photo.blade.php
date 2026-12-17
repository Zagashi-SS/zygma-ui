{{--
    La foto de perfil: la cara de x-zygma-avatar, en grande, con «Cambiar
    foto» y «Quitar» al lado. Elegir una imagen abre un editor donde se
    encuadra —mover, acercar, girar— y lo que sube es el recorte, ya del
    tamaño de salida.

    Sube con Livewire, a la propiedad de su `wire:model`, que recibe un
    archivo temporal: el componente necesita `WithFileUploads`. La foto ya
    guardada llega por `url` y la borra la aplicación con `remove`.

    `shape` decide cómo se enseña y qué marco lleva el editor: redondo para
    una persona, cuadrado para una marca, como en x-zygma-avatar y en
    x-zygma-delete, y `card` para la foto de una tarjeta, apaisada en la
    proporción de x-zygma-card y con sus esquinas. En redondo el recorte
    también es cuadrado: guardar un círculo sería guardar esquinas vacías, y
    el círculo lo pone quien pinta la foto.

    Contrato y trampas en la skill `zygma-ui-components`.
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
    // La foto ya guardada.
    'url' => null,
    // De quién es. Sin foto, su inicial, como en x-zygma-avatar; sin nombre,
    // una silueta.
    'record' => null,
    // El dibujo de la cara sin foto, en lugar de la silueta: lo de algo que
    // no es una persona, como `svg('lucide-landmark')` para un banco. Es
    // marcado, como el `icon` de x-zygma-avatar, y gana a la inicial.
    'icon' => null,
    // `round` para una persona, `square` para lo que tiene marca, `card`
    // para la foto de una tarjeta.
    'shape' => 'round',
    // El lado del recorte que sube, en píxeles; con `card`, el largo.
    'output' => 512,
    // En qué se guarda: jpeg, webp o png. El JPEG no tiene transparencia: lo
    // que una PNG deje sin pintar sale en blanco.
    'format' => 'jpeg',
    // De 0 a 1, para jpeg y webp.
    'quality' => 0.9,
    // Lo que deja elegir el selector, como el `accept` nativo.
    'accept' => 'image/*',
    // Cómo se borra la guardada: la expresión de un `wire:click`, como
    // `remove="removePhoto"`. Sin ella, la guardada solo se cambia.
    'remove' => null,
])

@php
    use Zygma\Ui\Support\Archivo;

    // Enlace, id y error salen de `Support\Campo`, el mismo para todos los
    // campos (DUI-55). Sin `x-model`: un archivo no cabe en un dato de Alpine.
    $pieza = \Zygma\Ui\Support\Campo::de($attributes, 'zygma-photo', $id, $errors ?? null, xModel: false);
    $uid = $pieza->id;
    $errors ??= new \Illuminate\Support\ViewErrorBag;
    $describe = $pieza->describe($hint);

    $apagado = (bool) $attributes->get('disabled');
    $forma = in_array($shape, ['round', 'square', 'card'], true) ? $shape : 'round';
    $cuadrada = $forma === 'square';
    $tarjeta = $forma === 'card';
    // ISO/IEC 7810 ID-1, la de x-zygma-card: 85,60 × 53,98 mm y esquinas del
    // 3,72 % del ancho.
    $proporcion = $tarjeta ? 85.6 / 53.98 : 1;
    $redondeo = match ($forma) {
        'round' => 'rounded-full',
        'square' => 'rounded-md',
        'card' => 'rounded-[3.72cqw]',
    };
    $formato = in_array($format, ['jpeg', 'webp', 'png'], true) ? $format : 'jpeg';

    // La subida temporal que sigue en la propiedad gana a la guardada,
    // porque es la que se va a guardar.
    $archivo = Archivo::temporal($pieza->nombre) ?? Archivo::guardado($url);

    // Lo que lee el motor. Va en un `<script>` hijo y no en el `x-data`: la
    // foto guardada cambia de un render a otro.
    $config = [
        'propiedad' => $pieza->nombre,
        'archivo' => $archivo,
        'quitar' => $remove,
        // El evento que sale al quitar, para quien no lo oye por Livewire.
        'evento' => 'zygma-photo-remove',
        'apagado' => $apagado,
        'redonda' => $forma === 'round',
        'proporcion' => $proporcion,
        'esquina' => $tarjeta ? 0.0372 : 0,
        // Acotada: es el lado de un lienzo, y uno de 20 000 px tumba la pestaña.
        'salida' => max(64, min(2048, (int) $output)),
        'formato' => $formato,
        'calidad' => max(0.1, min(1.0, (float) $quality)),
        // Distinto en cada render: el motor relee la configuración cuando
        // este script cambia, y así se entera de que el servidor respondió.
        'latido' => hrtime(true),
        'textos' => [
            'subiendo' => __('zygma-ui::photo.uploading'),
            'subido' => __('zygma-ui::photo.uploaded'),
            'quitado' => __('zygma-ui::photo.removed'),
            'fallo' => __('zygma-ui::photo.error_upload'),
            'ilegible' => __('zygma-ui::photo.error_read'),
        ],
    ];

    $trazo = 'viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"';

    // Sin nombre no hay inicial que poner: una silueta dice «aquí va una
    // foto» mejor que un interrogante.
    $silueta = blank($record)
        ? new \Illuminate\Support\HtmlString('<svg '.$trazo.'><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>')
        : null;

    // Los botones del editor: girar, acercar y alejar.
    $control = 'inline-flex size-8 shrink-0 cursor-pointer items-center justify-center rounded-lg text-content-muted transition-colors '
        .'hover:bg-panel-alt hover:text-content focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 '
        .'disabled:cursor-not-allowed disabled:opacity-40 dark:focus-visible:outline-primary-500';

    // La caja de x-zygma-dialogs sobre un `<dialog>` nativo: su cristal, su
    // telón y su entrada salen de la misma hoja.
    $ventana = 'zygma-dialogs zygma-dialog-chrome m-auto w-[calc(100%-2rem)] max-w-md overflow-hidden rounded-2xl border border-line p-0 text-content '
        .'shadow-[0_24px_64px_-16px_rgba(0,0,0,0.45)] backdrop-blur-md dark:shadow-[0_28px_72px_-18px_rgba(0,0,0,0.8)]';
@endphp

@include('zygma-ui::parts.hojas.dialog')
@include('zygma-ui::parts.subida')
@assets
    <script>{!! app('zygma-ui.photo') !!}</script>
@endassets

<div
    {{ $attributes->only('class')->class(['w-full' => ! preg_match('/(^|\s)!?w-/', (string) $attributes->get('class'))]) }}
    x-data="zygmaPhoto"
>
    {{ \Zygma\Ui\Support\ConfigEnScript::script($config) }}

    @if ($label)
        {{-- El `for` apunta a «Cambiar foto»: pulsar el rótulo abre el selector. --}}
        {{-- Con `tooltip`, el «?» va junto al rótulo y fuera de él: dentro
             se metería en el nombre del campo. --}}
        <div @class(['mb-1.5 flex items-center gap-1.5' => $tooltip])>
        <label for="{{ $uid }}" id="{{ $uid }}-label" @class(['block text-sm font-medium text-content', 'mb-1.5' => ! $tooltip])>
            {{ $label }}

            @if ($required)
                <span class="text-danger" aria-hidden="true">*</span>
                <span class="sr-only">{{ __('zygma-ui::photo.required') }}</span>
            @endif
        </label>
        @if ($tooltip)
            <x-zygma-tooltip :text="$tooltip" />
        @endif
        </div>
    @endif

    {{-- El control de verdad, sin verse y fuera del orden de Tab: lo abre
         «Cambiar foto». Lo nativo —`name`, `capture`, `disabled`— le llega
         a él; el `wire:model` no, porque quien sube es el motor. --}}
    <input
        type="file"
        x-ref="entrada"
        class="hidden"
        tabindex="-1"
        aria-hidden="true"
        accept="{{ $accept }}"
        x-on:change="abrir($event.target.files[0])"
        {{ $attributes->except(['class', ...array_keys($pieza->enlace->getAttributes())]) }}
    >

    <div role="group" @if ($label) aria-labelledby="{{ $uid }}-label" @endif @class(['flex items-center gap-4', 'opacity-60' => $apagado])>
        {{-- La cara es la de x-zygma-avatar, con su inicial y su degradado,
             y la foto va encima cuando la hay. Mide 80 px y no uno de los
             cuatro tamaños del avatar: aquí la cara es lo que se está
             eligiendo, no el acompañante de un nombre. --}}
        {{-- Con `card`, la cara es la tarjeta: 128 px de ancho, sin inicial,
             con el contorno de una tarjeta mientras no hay foto. --}}
        <span @class(['relative inline-flex shrink-0', '@container w-32' => $tarjeta])>
            @if ($tarjeta)
                <span class="flex aspect-[85.6/53.98] w-full items-center justify-center rounded-[3.72cqw] bg-panel-alt text-content-subtle ring-1 ring-line ring-inset">
                    {{-- El `icon` reemplaza también el contorno de tarjeta. `{{ }}`
                         deja pasar un `Htmlable` y escapa un texto, como en
                         x-zygma-avatar. --}}
                    @if (filled($icon))
                        <span class="inline-flex [&>svg]:size-7" data-photo-icon>{{ $icon }}</span>
                    @else
                        <svg class="size-7" {!! $trazo !!}><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/></svg>
                    @endif
                </span>
            @else
                <x-zygma-avatar :label="$record" :icon="filled($icon) ? $icon : $silueta" :square="$cuadrada" size="lg"
                               style="--zygma-avatar-tam: 5rem; --zygma-avatar-letra: 1.75rem" />
            @endif
            {{-- Con su propio fondo: un logotipo con transparencia dejaría
                 ver la inicial de debajo. La guardada trae su `src` desde el
                 servidor, para que no parpadee la inicial al cargar; la
                 temporal no: el navegador ya tiene el recorte, y pedirla de
                 nuevo es una petición de más que falla si ya se quitó. --}}
            <img
                x-show="cara" @unless ($archivo['url'] ?? null) x-cloak @endunless
                x-bind:src="cara" @if ($archivo && ! $archivo['temporal']) src="{{ $archivo['url'] }}" @endif
                alt="" decoding="async"
                class="absolute inset-0 size-full bg-panel-alt object-cover {{ $redondeo }}"
            >
            {{-- Mientras sube, un velo con el giro de x-zygma-btn: la foto ya
                 se ve, pero todavía no está. --}}
            <span x-show="estado === 'subiendo'" x-cloak
                  class="absolute inset-0 flex items-center justify-center bg-black/45 text-white {{ $redondeo }}">
                <svg class="size-5 animate-spin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a9 9 0 1 1-6.219-8.56"/></svg>
            </span>
        </span>

        <div class="min-w-0 flex-1">
            {{-- En reposo: cambiarla o quitarla. --}}
            <div x-show="estado === 'reposo'" class="flex flex-wrap items-center gap-2">
                <x-zygma-btn variant="secondary" type="button" id="{{ $uid }}" x-on:click="examinar()" :disabled="$apagado"
                            :aria-describedby="$describe">
                    <x-slot:icon>
                        <svg {!! $trazo !!}><path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"/><circle cx="12" cy="13" r="3"/></svg>
                    </x-slot:icon>
                    <span x-text="archivo ? @js(__('zygma-ui::photo.change')) : @js(__('zygma-ui::photo.upload'))">{{ $archivo ? __('zygma-ui::photo.change') : __('zygma-ui::photo.upload') }}</span>
                </x-zygma-btn>
                {{-- Sin confirmación: quitar una foto se deshace eligiendo
                     otra, y no hay nada que se pierda con ella. --}}
                <x-zygma-btn variant="ghost" type="button" x-show="quitable" :x-cloak="! ($archivo && ($archivo['temporal'] || $remove))"
                            x-on:click="quitar()" :disabled="$apagado">
                    {{ __('zygma-ui::photo.remove') }}
                </x-zygma-btn>
            </div>

            {{-- Subiendo: la barra de x-zygma-progress con su cifra y la salida. --}}
            <div x-show="estado === 'subiendo'" x-cloak class="max-w-64">
                <div class="mb-1.5 flex items-center justify-between gap-3 text-xs text-content-muted">
                    <span>{{ __('zygma-ui::photo.uploading') }}</span>
                    <span class="tabular-nums"><span x-text="avance"></span>&#8239;%</span>
                </div>
                <div
                    role="progressbar" aria-label="{{ __('zygma-ui::photo.progress') }}" aria-valuemin="0" aria-valuemax="100" x-bind:aria-valuenow="avance"
                    class="h-1.5 w-full overflow-hidden rounded-full bg-line"
                >
                    <div class="h-full rounded-full bg-primary-600 transition-[width] duration-200 ease-out motion-reduce:transition-none dark:bg-primary-500" x-bind:style="{ width: avance + '%' }"></div>
                </div>
                <x-zygma-btn variant="ghost" size="xs" type="button" class="mt-1.5 -ms-2" x-on:click="cancelar()">{{ __('zygma-ui::photo.cancel') }}</x-zygma-btn>
            </div>

            {{-- El error: qué pasó y por dónde se sale. --}}
            <div x-show="estado === 'error'" x-cloak>
                <p role="alert" class="text-xs text-danger" x-text="falla"></p>
                <div class="mt-1.5 flex flex-wrap items-center gap-2">
                    <x-zygma-btn variant="secondary" size="xs" type="button" x-show="reintentable" x-on:click="subir()">{{ __('zygma-ui::photo.retry') }}</x-zygma-btn>
                    <x-zygma-btn variant="ghost" size="xs" type="button" x-on:click="examinar()">{{ __('zygma-ui::photo.choose_another') }}</x-zygma-btn>
                    <x-zygma-btn variant="ghost" size="xs" type="button" x-on:click="descartar()">{{ __('zygma-ui::photo.dismiss') }}</x-zygma-btn>
                </div>
            </div>

            <div x-show="estado === 'reposo'">
                @include('zygma-ui::parts.pie', ['pieza' => $pieza, 'hint' => $hint])
            </div>
        </div>
    </div>

    {{-- Lo que pasa, para quien no lo ve. Siempre en la página y vacía
         hasta que hace falta. --}}
    <p role="status" class="sr-only" x-text="aviso"></p>

    {{-- El editor. `wire:ignore`: un morph de Livewire cierra un `<dialog>`
         abierto que en el servidor no lo está, y le quitaría al lienzo el
         ancho y el alto que le puso el motor. El clic que cae en el propio
         `<dialog>` es el del telón. --}}
    <dialog
        x-ref="editor" wire:ignore
        class="{{ $ventana }}"
        aria-labelledby="{{ $uid }}-editor-titulo"
        x-on:close="alCerrar()"
        x-on:click="$event.target === $el && cerrar()"
    >
        <div class="flex items-center gap-3 px-5 pt-5">
            <x-zygma-tile light="top-left" class="text-(--ui-primary-500)">
                <svg {!! $trazo !!}><path d="M6 2v14a2 2 0 0 0 2 2h14"/><path d="M18 22V8a2 2 0 0 0-2-2H2"/></svg>
            </x-zygma-tile>
            <h2 id="{{ $uid }}-editor-titulo" class="min-w-0 flex-1 text-sm font-semibold leading-snug text-content">{{ __('zygma-ui::photo.editor_title') }}</h2>
            <button type="button" x-on:click="cerrar()" aria-label="{{ __('zygma-ui::photo.close') }}"
                    class="inline-flex size-7 cursor-pointer items-center justify-center rounded-md text-content-subtle transition-colors hover:bg-panel-alt hover:text-content">
                <svg class="size-4" {!! $trazo !!}><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
            </button>
        </div>

        <div class="px-5 pb-5 pt-4">
            {{-- El lienzo tiene el foco al abrir: las flechas mueven la foto y
                 más y menos la acercan. `touch-none` para que arrastrar con
                 el dedo mueva la foto y no la página. --}}
            <canvas
                x-ref="lienzo"
                tabindex="0"
                role="img"
                aria-label="{{ __('zygma-ui::photo.canvas') }}"
                @if ($tarjeta)
                    {{-- El alto antes de abrir, con el MARGEN de zygma-photo.js:
                         el motor lo vuelve a medir y manda el suyo. --}}
                    style="aspect-ratio: {{ round(1 / (0.84 / $proporcion + 0.16), 4) }}"
                @endif
                class="mx-auto block w-full max-w-[22rem] cursor-grab touch-none rounded-xl bg-canvas select-none {{ $tarjeta ? '' : 'aspect-square' }}
                       focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 active:cursor-grabbing
                       dark:focus-visible:outline-primary-500"
                x-on:pointerdown="agarrar($event)"
                x-on:pointermove="mover($event)"
                x-on:pointerup="soltarPuntero($event)"
                x-on:pointercancel="soltarPuntero($event)"
                x-on:wheel.prevent="rueda($event)"
                x-on:keydown="tecla($event)"
            ></canvas>

            {{-- Alejar, el control y acercar; al final, los dos giros. --}}
            <div class="mx-auto mt-4 flex max-w-[22rem] items-center gap-1.5">
                <button type="button" class="{{ $control }}" x-on:click="acercar(zoom - 0.25)" x-bind:disabled="zoom <= 1"
                        aria-label="{{ __('zygma-ui::photo.zoom_out') }}" title="{{ __('zygma-ui::photo.zoom_out') }}">
                    <svg class="size-4" {!! $trazo !!}><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/><path d="M8 11h6"/></svg>
                </button>
                <input
                    type="range" min="1" max="4" step="0.01"
                    x-bind:value="zoom" x-on:input="acercar(Number($event.target.value))"
                    aria-label="{{ __('zygma-ui::photo.zoom') }}"
                    class="min-w-0 flex-1 cursor-pointer accent-primary-600 dark:accent-primary-500"
                >
                <button type="button" class="{{ $control }}" x-on:click="acercar(zoom + 0.25)" x-bind:disabled="zoom >= 4"
                        aria-label="{{ __('zygma-ui::photo.zoom_in') }}" title="{{ __('zygma-ui::photo.zoom_in') }}">
                    <svg class="size-4" {!! $trazo !!}><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/><path d="M11 8v6"/><path d="M8 11h6"/></svg>
                </button>

                <span class="mx-1 h-5 w-px bg-line" aria-hidden="true"></span>

                <button type="button" class="{{ $control }}" x-on:click="girar(-1)"
                        aria-label="{{ __('zygma-ui::photo.rotate_left') }}" title="{{ __('zygma-ui::photo.rotate_left') }}">
                    <svg class="size-4" {!! $trazo !!}><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg>
                </button>
                <button type="button" class="{{ $control }}" x-on:click="girar(1)"
                        aria-label="{{ __('zygma-ui::photo.rotate_right') }}" title="{{ __('zygma-ui::photo.rotate_right') }}">
                    <svg class="size-4" {!! $trazo !!}><path d="M21 12a9 9 0 1 1-9-9c2.52 0 4.93 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/></svg>
                </button>
            </div>

            <p class="mt-3 text-center text-xs text-content-muted">{{ __('zygma-ui::photo.help') }}</p>
        </div>

        <div class="flex items-center gap-2 border-t border-line bg-panel-alt/40 px-5 py-3.5">
            <x-zygma-btn variant="ghost" type="button" class="me-auto" x-on:click="restablecer()">{{ __('zygma-ui::photo.reset') }}</x-zygma-btn>
            <x-zygma-btn variant="secondary" type="button" x-on:click="cerrar()">{{ __('zygma-ui::photo.cancel') }}</x-zygma-btn>
            <x-zygma-btn variant="primary" type="button" x-on:click="aplicar()" x-bind:disabled="aplicando">{{ __('zygma-ui::photo.apply') }}</x-zygma-btn>
        </div>
    </dialog>
</div>
