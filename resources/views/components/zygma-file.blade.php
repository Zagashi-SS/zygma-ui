{{--
    Un documento que se sube: la caja punteada donde se hace clic o se suelta
    el archivo, su avance mientras sube y, ya subido, su vista con los tres
    botones de reemplazar, ver y quitar.

    Sale del `file-drop` de Kasba —los documentos de un asesor: INE, acta,
    constancia fiscal—, con lo que a aquel le faltaba: soltar el archivo en la
    caja, el porcentaje con su cancelar, el error con su reintentar y una
    confirmación antes de quitar.

    Sube con Livewire, a la propiedad de su `wire:model`, que recibe un
    archivo temporal como con un `<input type="file">`: el componente necesita
    `WithFileUploads`. El archivo ya guardado llega por `url`, `filename` y
    `filesize`, y lo borra la aplicación con `remove`.

    Una imagen o un PDF se ven en grande aquí mismo, en un diálogo.
    Contrato y trampas en la skill `zygma-ui-components`.
--}}
@props([
    'label' => null,
    'hint' => null,
    'id' => null,
    'required' => false,
    // Lo que se admite, como el `accept` nativo: tipos MIME, comodines o
    // extensiones, con comas. Filtra el selector y también lo que se suelta.
    'accept' => null,
    // El peso máximo en kilobytes, como la regla `max` del validador: 10240
    // son 10 MB. Lo que pese más no se sube.
    'max' => null,
    // La línea de la caja vacía: «JPG, PNG o PDF, hasta 10 MB». Sin ella se
    // arma con `accept` y `max`, para que no se separe de las reglas.
    'formats' => null,
    // El archivo ya guardado: su dirección, su nombre y su peso en bytes. El
    // nombre, si falta, sale de la dirección.
    'url' => null,
    'filename' => null,
    'filesize' => null,
    // Cómo se borra el guardado: la expresión de un `wire:click`, como
    // `remove="removeDocument('ine')"`. Sin ella, el guardado solo se
    // reemplaza.
    'remove' => null,
])

@php
    use Zygma\Ui\Support\Archivo;

    // Enlace, id y error salen de `Support\Campo`, el mismo para todos los
    // campos (DUI-55). Sin `x-model`: un archivo no cabe en un dato de Alpine.
    $pieza = \Zygma\Ui\Support\Campo::de($attributes, 'zygma-file', $id, $errors ?? null, xModel: false);
    $uid = $pieza->id;
    $errors ??= new \Illuminate\Support\ViewErrorBag;
    $conError = $pieza->error !== null;
    $describe = $pieza->describe($hint);

    $apagado = (bool) $attributes->get('disabled');
    $tope = is_numeric($max) ? (int) $max : null;
    $pista = $formats ?? Archivo::formatos($accept, $tope);

    // Lo que el campo ya tiene: la subida temporal que sigue en la propiedad
    // gana al guardado, porque es lo que se va a guardar.
    $archivo = Archivo::temporal($pieza->nombre) ?? Archivo::guardado($url, $filename, $filesize);

    // Lo que lee el motor. Va en un `<script>` hijo y no en el `x-data`: el
    // archivo guardado cambia de un render a otro.
    $config = [
        'propiedad' => $pieza->nombre,
        'archivo' => $archivo,
        'accept' => $accept,
        'max' => $tope,
        'quitar' => $remove,
        // El evento que sale al quitar, para quien no lo oye por Livewire.
        'evento' => 'zygma-file-remove',
        'apagado' => $apagado,
        // Distinto en cada render: el motor relee la configuración cuando
        // este script cambia, y así se entera de que el servidor respondió
        // aunque el archivo siga siendo el mismo.
        'latido' => hrtime(true),
        'textos' => [
            'titulo' => __('zygma-ui::file.title'),
            'soltar' => __('zygma-ui::file.drop'),
            'subiendo' => __('zygma-ui::file.uploading'),
            'subido' => __('zygma-ui::file.uploaded'),
            'quitado' => __('zygma-ui::file.removed'),
            'fallo' => __('zygma-ui::file.error_upload'),
            'tipo' => __('zygma-ui::file.error_type'),
            'pesado' => __('zygma-ui::file.error_size'),
            'confirmar' => __('zygma-ui::file.remove_text'),
        ],
    ];

    $trazo = 'viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"';

    // Los tres botones redondos de debajo de la caja. Siempre están, apagados
    // si no hay archivo: en una rejilla de documentos, las cajas quedan a la
    // misma altura tengan archivo o no.
    $redondo = 'inline-flex size-9 cursor-pointer items-center justify-center rounded-full border bg-panel transition-colors '
        .'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 dark:focus-visible:outline-primary-500 '
        .'disabled:cursor-not-allowed disabled:opacity-40';
    $neutro = $redondo.' border-line text-content-muted enabled:hover:border-content-subtle enabled:hover:bg-panel-alt enabled:hover:text-content';
    $rojo = $redondo.' border-danger/30 text-danger enabled:hover:border-danger/60 enabled:hover:bg-danger/10';

    // La caja de x-zygma-dialogs sobre un `<dialog>` nativo: su cristal, su
    // telón y su entrada salen de la misma hoja.
    $ventana = 'zygma-dialogs zygma-dialog-chrome m-auto w-[calc(100%-2rem)] overflow-hidden rounded-2xl border border-line p-0 text-content '
        .'shadow-[0_24px_64px_-16px_rgba(0,0,0,0.45)] backdrop-blur-md dark:shadow-[0_28px_72px_-18px_rgba(0,0,0,0.8)]';
@endphp

{{-- El brillo de esquina es el de los campos, y el cristal, el del diálogo. --}}
@include('zygma-ui::parts.hojas.input')
@include('zygma-ui::parts.hojas.dialog')
@include('zygma-ui::parts.subida')
@assets
    <script>{!! app('zygma-ui.file') !!}</script>
@endassets

<div
    {{ $attributes->only('class')->class(['w-full' => ! preg_match('/(^|\s)!?w-/', (string) $attributes->get('class'))]) }}
    x-data="zygmaFile"
>
    {{ \Zygma\Ui\Support\ConfigEnScript::script($config) }}

    @if ($label)
        {{-- El `for` apunta al botón de la caja vacía: pulsar el rótulo abre
             el selector, como en un `<input type="file">`. --}}
        <label for="{{ $uid }}" id="{{ $uid }}-label" class="mb-1 block text-sm font-medium text-content">
            {{ $label }}

            @if ($required)
                <span class="text-danger" aria-hidden="true">*</span>
                <span class="sr-only">{{ __('zygma-ui::file.required') }}</span>
            @endif
        </label>
    @endif

    {{-- El control de verdad, sin verse y fuera del orden de Tab: lo abren
         los botones. Lo nativo —`name`, `capture`, `disabled`— le llega a él;
         el `wire:model` no, porque quien sube es el motor. --}}
    <input
        type="file"
        x-ref="entrada"
        class="hidden"
        tabindex="-1"
        aria-hidden="true"
        @if ($accept) accept="{{ $accept }}" @endif
        x-on:change="elegir($event.target.files[0])"
        {{ $attributes->except(['class', ...array_keys($pieza->enlace->getAttributes())]) }}
    >

    {{-- La caja. Punteada mientras espera un archivo, como la de Kasba; con
         archivo, de marco entero. El error de validación la pinta de rojo. --}}
    <div
        x-ref="caja"
        role="group"
        @if ($label) aria-labelledby="{{ $uid }}-label" @endif
        x-on:dragenter="arrastrar($event)"
        x-on:dragover="arrastrar($event)"
        x-on:dragleave="salir($event)"
        x-on:drop="soltarEnCaja($event)"
        @class([
            'zygma-campo relative flex h-44 w-full overflow-hidden rounded-xl border-[1.5px] bg-panel transition-colors',
            'border-danger' => $conError,
            'border-content-subtle' => ! $conError,
            'opacity-60' => $apagado,
        ])
        x-bind:class="{
            'border-dashed': vacio || estado === 'error',
            'border-primary-600! bg-primary-500/10 dark:border-primary-500!': sobre,
            'border-danger!': estado === 'error',
            'hover:border-content-muted': vacio && ! sobre,
        }"
    >
        {{-- Vacía: un solo botón del tamaño de la caja. «Examinar archivo»
             tiene cara de botón pero es un `<span>`: un botón dentro de otro
             no es HTML válido, y pulsar en cualquier parte hace lo mismo. --}}
        <button
            type="button"
            id="{{ $uid }}"
            x-show="vacio"
            @if ($archivo) x-cloak @endif
            x-on:click="examinar()"
            @if ($describe) aria-describedby="{{ $describe }}" @endif
            @disabled($apagado)
            class="group flex size-full cursor-pointer flex-col items-center justify-center gap-1 rounded-[inherit] px-4 text-center
                   focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary-600
                   disabled:cursor-not-allowed dark:focus-visible:ring-primary-500"
        >
            <x-zygma-tile class="mb-1 transition-colors" x-bind:class="sobre && 'text-(--ui-primary-500)'">
                <svg {!! $trazo !!}><path d="M12 13v8"/><path d="M4 14.899A7 7 0 1 1 15.71 8h1.79a4.5 4.5 0 0 1 2.5 8.242"/><path d="m8 17 4-4 4 4"/></svg>
            </x-zygma-tile>
            <span class="text-sm font-medium text-balance text-content" x-text="sobre ? cfg.textos.soltar : cfg.textos.titulo">{{ __('zygma-ui::file.title') }}</span>
            @if ($pista)
                <span class="text-xs text-content-muted">{{ $pista }}</span>
            @endif
            <span class="zygma-dialog-chrome mt-1.5 inline-flex h-7 items-center rounded-md border border-line bg-panel px-2.5 text-[13px] font-medium text-content
                         transition-[translate,border-color] duration-150 ease-out group-hover:-translate-y-px group-hover:border-content-subtle group-disabled:translate-y-0 group-disabled:border-line">
                {{ __('zygma-ui::file.browse') }}
            </span>
        </button>

        {{-- Subiendo: el nombre, lo que pesa, la barra de x-zygma-progress con
             su cifra y la salida. --}}
        <div x-show="estado === 'subiendo'" x-cloak class="flex size-full flex-col items-center justify-center gap-3 px-6 text-center">
            <div class="flex w-full max-w-64 min-w-0 flex-col items-center gap-0.5">
                <span class="max-w-full truncate text-sm font-medium text-content" x-text="local?.nombre"></span>
                <span class="text-xs text-content-muted tabular-nums">
                    <span x-text="peso(local?.peso)"></span> · <span x-text="avance"></span>&#8239;%
                </span>
            </div>
            <div
                role="progressbar" aria-label="{{ __('zygma-ui::file.progress') }}" aria-valuemin="0" aria-valuemax="100" x-bind:aria-valuenow="avance"
                class="h-1.5 w-full max-w-64 overflow-hidden rounded-full bg-line"
            >
                <div class="h-full rounded-full bg-primary-600 transition-[width] duration-200 ease-out motion-reduce:transition-none dark:bg-primary-500" x-bind:style="{ width: avance + '%' }"></div>
            </div>
            <x-zygma-btn variant="ghost" size="xs" type="button" x-on:click="cancelar()">{{ __('zygma-ui::file.cancel') }}</x-zygma-btn>
        </div>

        {{-- Con archivo: lo que es arriba —la imagen, o el icono con su
             extensión— y cómo se llama y cuánto pesa en el pie. --}}
        <div x-show="estado === 'reposo' && archivo" @unless ($archivo) x-cloak @endunless class="flex size-full flex-col">
            <div class="relative flex min-h-0 flex-1 items-center justify-center overflow-hidden bg-panel-alt/50">
                <img x-show="conMiniatura" x-bind:src="conMiniatura ? archivo.url : null" alt="" decoding="async" class="size-full object-contain">
                {{-- El PDF, en el visor del navegador como miniatura: no recibe
                     el puntero ni el foco, y sobra de ancho lo que mide su
                     barra de desplazamiento para que quede fuera de la caja.
                     Una subida recién elegida es un `blob:`, así que la CSP de
                     la aplicación tiene que admitir `frame-src blob:`. --}}
                <template x-if="conPdf && visible">
                    <iframe x-bind:src="pdfUrl" x-bind:title="archivo?.nombre" tabindex="-1" loading="lazy"
                            class="pointer-events-none absolute inset-y-0 start-0 h-full w-[calc(100%+1.25rem)] max-w-none border-0 bg-panel"></iframe>
                </template>
                <span x-show="! conMiniatura && ! conPdf" class="flex flex-col items-center gap-1.5">
                    <x-zygma-tile size="lg">
                        <svg {!! $trazo !!}><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M10 9H8"/><path d="M16 13H8"/><path d="M16 17H8"/></svg>
                    </x-zygma-tile>
                    <span class="text-[0.6875rem] font-medium tracking-[0.12em] text-content-subtle" x-text="extension"></span>
                </span>
            </div>
            <div class="flex items-center gap-2 border-t border-line px-3 py-2">
                <svg class="size-4 shrink-0 text-success" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21.801 10A10 10 0 1 1 17 3.335"/><path d="m9 11 3 3L22 4"/></svg>
                <span class="min-w-0 flex-1 truncate text-sm font-medium text-content" x-text="archivo?.nombre" x-bind:title="archivo?.nombre">{{ $archivo['nombre'] ?? '' }}</span>
                <span class="shrink-0 text-xs text-content-muted tabular-nums" x-text="peso(archivo?.peso)">{{ isset($archivo['peso']) ? Archivo::peso($archivo['peso']) : '' }}</span>
            </div>
        </div>

        {{-- El error de la subida: qué pasó y por dónde se sale. `role="alert"`
             porque llega sin que nadie lo pida. La equis deja el campo como
             estaba antes de elegir. --}}
        <div x-show="estado === 'error'" x-cloak class="flex size-full flex-col items-center justify-center gap-1 px-5 text-center">
            <x-zygma-tile tone="danger" class="mb-1.5" />
            <span class="text-sm font-medium text-content">{{ __('zygma-ui::file.error_title') }}</span>
            <span role="alert" class="text-xs text-danger" x-text="falla"></span>
            <div class="mt-2 flex items-center gap-2">
                <x-zygma-btn variant="secondary" size="xs" type="button" x-show="reintentable" x-on:click="subir()">{{ __('zygma-ui::file.retry') }}</x-zygma-btn>
                <x-zygma-btn variant="ghost" size="xs" type="button" x-on:click="examinar()">{{ __('zygma-ui::file.choose_another') }}</x-zygma-btn>
            </div>
            <button type="button" x-on:click="descartar()" aria-label="{{ __('zygma-ui::file.dismiss') }}" title="{{ __('zygma-ui::file.dismiss') }}"
                    class="absolute end-2 top-2 inline-flex size-7 cursor-pointer items-center justify-center rounded-md text-content-subtle transition-colors hover:bg-panel-alt hover:text-content">
                <svg class="size-4" {!! $trazo !!}><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
            </button>
        </div>

        {{-- Soltar sobre una caja que ya tiene archivo lo reemplaza: el
             aviso tapa lo que hay para decirlo. No recibe el puntero: el
             `dragleave` lo mide la caja. --}}
        <div x-show="sobre && ! vacio" x-cloak class="pointer-events-none absolute inset-0 flex items-center justify-center bg-panel/90 text-sm font-medium text-content">
            {{ __('zygma-ui::file.drop') }}
        </div>
    </div>

    {{-- Reemplazar, ver y quitar. Ver se apaga si no hay de dónde: de una
         subida temporal que no es imagen, Livewire no firma dirección. --}}
    <div class="mt-2 flex items-center justify-end gap-2">
        <button type="button" x-on:click="examinar()" x-bind:disabled="! archivo || estado !== 'reposo' || cfg.apagado" @disabled(! $archivo || $apagado)
                aria-label="{{ __('zygma-ui::file.replace') }}" title="{{ __('zygma-ui::file.replace') }}" class="{{ $neutro }}">
            <svg class="size-4" {!! $trazo !!}><path d="M3 12a9 9 0 0 1 9-9 9.75 9.75 0 0 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/><path d="M21 12a9 9 0 0 1-9 9 9.75 9.75 0 0 1-6.74-2.74L3 16"/><path d="M8 16H3v5"/></svg>
        </button>
        <button type="button" x-on:click="ver()" x-bind:disabled="! archivo?.url || estado !== 'reposo'" @disabled(! ($archivo['url'] ?? null))
                aria-label="{{ __('zygma-ui::file.view') }}" title="{{ __('zygma-ui::file.view') }}" class="{{ $neutro }}">
            <svg class="size-4" {!! $trazo !!}><path d="M2.06 12.35a1 1 0 0 1 0-.7 10.75 10.75 0 0 1 19.88 0 1 1 0 0 1 0 .7 10.75 10.75 0 0 1-19.88 0"/><circle cx="12" cy="12" r="3"/></svg>
        </button>
        <button type="button" x-on:click="pedirQuitar()" x-bind:disabled="! quitable || estado !== 'reposo' || cfg.apagado" @disabled(! $archivo || $apagado || (! $archivo['temporal'] && ! $remove))
                aria-label="{{ __('zygma-ui::file.remove') }}" title="{{ __('zygma-ui::file.remove') }}" class="{{ $rojo }}">
            <svg class="size-4" {!! $trazo !!}><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/><line x1="10" x2="10" y1="11" y2="17"/><line x1="14" x2="14" y1="11" y2="17"/></svg>
        </button>
    </div>

    {{-- Lo que pasa, para quien no lo ve: «Subiendo…», «se subió», «se
         quitó». Siempre en la página y vacía hasta que hace falta. --}}
    <p role="status" class="sr-only" x-text="aviso"></p>

    @include('zygma-ui::parts.pie', ['pieza' => $pieza, 'hint' => $hint])

    {{-- La confirmación de quitar y el visor de una imagen. `wire:ignore`: un
         morph de Livewire cierra un `<dialog>` abierto que en el servidor no
         lo está. El clic que cae en el propio `<dialog>` es el del telón. --}}
    <dialog
        x-ref="confirmacion" wire:ignore
        class="{{ $ventana }} max-w-md"
        aria-labelledby="{{ $uid }}-quitar-titulo" aria-describedby="{{ $uid }}-quitar-texto"
        x-on:click="$event.target === $el && $el.close()"
    >
        <div class="flex items-center gap-3 px-5 pt-5">
            <x-zygma-tile tone="danger" light="top-left">
                <svg {!! $trazo !!}><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/><line x1="10" x2="10" y1="11" y2="17"/><line x1="14" x2="14" y1="11" y2="17"/></svg>
            </x-zygma-tile>
            <h2 id="{{ $uid }}-quitar-titulo" class="min-w-0 flex-1 text-sm font-semibold leading-snug text-content">{{ __('zygma-ui::file.remove_title') }}</h2>
        </div>
        <div class="px-5 pb-5 pt-4">
            {{-- El nombre del archivo lo escribió la gente: va por `x-text`. --}}
            <p id="{{ $uid }}-quitar-texto" class="break-words text-sm leading-6 text-content-muted" x-text="cfg.textos.confirmar.replace(':name', archivo?.nombre ?? '')"></p>
        </div>
        <div class="flex items-center justify-end gap-2 border-t border-line bg-panel-alt/40 px-5 py-3.5">
            {{-- El foco nace en Cancelar: Enter no borra nada. --}}
            <x-zygma-btn variant="secondary" type="button" autofocus x-on:click="$refs.confirmacion.close()">{{ __('zygma-ui::file.cancel') }}</x-zygma-btn>
            <x-zygma-btn variant="danger" type="button" x-on:click="confirmarQuitar()">{{ __('zygma-ui::file.remove') }}</x-zygma-btn>
        </div>
    </dialog>

    <dialog
        x-ref="visor" wire:ignore
        class="{{ $ventana }} max-w-3xl"
        aria-labelledby="{{ $uid }}-visor-titulo"
        x-on:click="$event.target === $el && $el.close()"
        x-on:close="viendo = false"
    >
        <div class="flex items-center gap-3 border-b border-line py-3 ps-5 pe-3">
            <h2 id="{{ $uid }}-visor-titulo" class="min-w-0 flex-1 truncate text-sm font-semibold text-content" x-text="archivo?.nombre"></h2>
            <span class="shrink-0 text-xs text-content-muted tabular-nums" x-text="peso(archivo?.peso)"></span>
            <button type="button" autofocus x-on:click="$refs.visor.close()" aria-label="{{ __('zygma-ui::file.close') }}"
                    class="inline-flex size-7 cursor-pointer items-center justify-center rounded-md text-content-subtle transition-colors hover:bg-panel-alt hover:text-content">
                <svg class="size-4" {!! $trazo !!}><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
            </button>
        </div>
        <div class="flex justify-center bg-canvas p-3">
            <img x-show="conMiniatura" x-bind:src="conMiniatura ? archivo.url : null" x-bind:alt="archivo?.nombre" class="max-h-[72vh] w-auto max-w-full rounded-lg object-contain">
            {{-- El PDF entero, con la barra del visor para pasar páginas y
                 acercar. Se monta al abrir y se va al cerrar. --}}
            <template x-if="viendo && conPdf">
                <iframe x-bind:src="archivo.url + '#navpanes=0&view=FitH'" x-bind:title="archivo?.nombre" class="h-[72vh] w-full rounded-lg border-0 bg-panel"></iframe>
            </template>
        </div>
    </dialog>
</div>
