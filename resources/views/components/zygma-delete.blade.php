@props([
    'open' => false,
    'name' => 'eliminar',
    // Lo que se elimina, en minúscula: «producto». Arma el título por defecto
    // y el botón, «Eliminar producto».
    'label' => '',
    // El desenlace. `forever` se borra para siempre: rojo, con la papelera.
    // `trash` va a la papelera de la aplicación y se puede restaurar: ámbar,
    // con el archivo. Sin él, rojo y el glifo del tono, para la tabla que
    // solo archiva.
    'outcome' => null,
    // El título grande. Con desenlace, el desenlace: «Se borra para siempre».
    // Sin él, «Eliminar producto».
    'title' => null,
    // El registro, en una cápsula bajo el título: su nombre y su imagen o, sin
    // ella, su inicial sobre su color de marca.
    'record' => null,
    'image' => null,
    'color' => null,
    // `square` para lo que tiene marca, como una institución, un comercio o un
    // producto; `round` para una persona. Decide el avatar y la cápsula.
    'shape' => 'square',
    // Las viñetas: oraciones completas, una por punto.
    'points' => [],
    // La palabra que se teclea para confirmar; por defecto, la del idioma.
    'word' => null,
    // Tono e icono propios (un nombre de blade-icons), si el desenlace no basta.
    'tone' => null,
    'icon' => null,
    // El texto del botón de confirmar; por defecto, «Eliminar producto».
    'confirm' => null,
    // El método de Livewire que cierra (Escape, el telón y Cancelar) y la
    // expresión del clic de confirmar, como `softDelete('7')`.
    'dismiss' => null,
    'action' => null,
    'inline' => false,
    // La luz de x-zygma-dialog al abrirse, que nace al centro y se abre a los lados.
    'sweep' => true,
])

@php
    $tono = $tone ?? ($outcome === 'trash' ? 'warning' : 'danger');
    $iconoNombre = $icon ?? match ($outcome) {
        'forever' => 'lucide-trash-2',
        'trash' => 'lucide-archive',
        default => null,
    };

    // El paquete no obliga a instalar un set de iconos: sin `svg()`, o con un
    // nombre que no existe, el azulejo se queda con el glifo de su tono y el
    // botón sin icono, como en x-zygma-badge.
    $svg = function (?string $nombre, string $clases): ?string {
        try {
            return filled($nombre) && function_exists('svg') ? svg($nombre, $clases, ['aria-hidden' => 'true'])->toHtml() : null;
        } catch (\Throwable) {
            return null;
        }
    };
    $glifo = $svg($iconoNombre, 'size-5');
    $glifoBoton = $svg($iconoNombre ?? 'lucide-trash-2', 'size-3.5 shrink-0 opacity-90');

    $palabra = mb_strtoupper($word ?? __('zygma-ui::delete.word'));
    $titulo = $title ?? trim(__('zygma-ui::delete.title', ['label' => $label]));
    $boton = $confirm ?? trim(__('zygma-ui::delete.confirm', ['label' => $label]));
    [$antes, $despues] = array_pad(explode(':word', __('zygma-ui::delete.type'), 2), 2, '');
    $redondo = $shape === 'round';

    // Con `wire:model`, lo tecleado se enlaza a la propiedad sin peticiones
    // por tecla: viaja con el clic de confirmar, y el servidor compara otra
    // vez. Sin él, vive solo en el navegador.
    $modelo = $attributes->whereStartsWith('wire:model')->first();

    // Clases enteras: Tailwind compila lo que ve escrito.
    $tinta = match ($tono) {
        'warning' => ['texto' => 'text-warning', 'foco' => 'focus:border-warning focus:ring-warning'],
        'info' => ['texto' => 'text-info', 'foco' => 'focus:border-info focus:ring-info'],
        'success' => ['texto' => 'text-success', 'foco' => 'focus:border-success focus:ring-success'],
        default => ['texto' => 'text-danger', 'foco' => 'focus:border-danger focus:ring-danger'],
    };
@endphp

@if ($open)
    {{-- En el flujo (`inline`), el ancho de un diálogo, o el de su padre si es
         menor: sin un ancho definido, dentro de un padre que se ajusta al
         contenido la caja se encoge y el botón parte en dos líneas. --}}
    <div data-zygma-delete @class(['w-[28rem] max-w-full' => $inline])
         x-data="{ palabra: {!! $modelo ? "\$wire.entangle('".e($modelo)."')" : "''" !!}, objetivo: {{ \Illuminate\Support\Js::from($palabra) }},
            coincide() { return String(this.palabra ?? '').trim().toUpperCase() === this.objetivo } }">
        <x-zygma-dialog :open="true" align="center" :tone="$tono" :name="$name" :title="$titulo" :dismiss="$dismiss" :inline="$inline" :sweep="$sweep">
            @if ($glifo)
                <x-slot:icon>{!! $glifo !!}</x-slot:icon>
            @endif

            {{-- El registro con su forma: se reconoce la entidad antes de leer
                 su nombre. --}}
            @if (filled($record))
                <div class="-mt-1 flex justify-center">
                    <span @class([
                        'inline-flex max-w-full items-center gap-2 border border-line bg-panel-alt/60 py-1 pl-1 pr-3.5',
                        'rounded-full' => $redondo,
                        'rounded-lg' => ! $redondo,
                    ])>
                        <x-zygma-avatar :label="$record" :image="$image" :color="$color" :square="! $redondo" size="sm" />
                        <span class="truncate text-sm font-medium text-content">{{ $record }}</span>
                    </span>
                </div>
            @endif

            {{-- Las viñetas juntas, sin filetes. Los puntos parpadean en
                 cascada: el retraso va en cada uno. --}}
            @if ($points !== [])
                <ul class="mt-4 space-y-2 rounded-xl border border-line bg-panel-alt/40 px-4 py-3 text-left text-sm leading-relaxed text-content-muted">
                    @foreach ($points as $punto)
                        <li class="flex gap-3">
                            <span class="zygma-dialog-blink mt-2 size-1.5 shrink-0 rounded-full {{ $tinta['texto'] }}" style="animation-delay: {{ $loop->index * 0.3 }}s" aria-hidden="true"></span>
                            <span>{{ $punto }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif

            {{ $slot }}

            <div class="mt-5 text-left">
                <label for="{{ $name }}-palabra" class="mb-1.5 block text-xs font-medium text-content-muted">{{ $antes }}<span class="font-mono font-semibold tracking-wider {{ $tinta['texto'] }}">{{ $palabra }}</span>{{ $despues }}</label>
                <div class="relative">
                    {{-- Las mayúsculas las pone el CSS: lo que viaja es lo tecleado. --}}
                    <input id="{{ $name }}-palabra" type="text" x-model="palabra" autocomplete="off" autocapitalize="characters" spellcheck="false" autofocus
                           class="w-full rounded-lg border bg-canvas py-2 pl-3 pr-9 font-mono text-sm uppercase tracking-[0.18em] text-content transition-colors focus:outline-none focus:ring-1"
                           x-bind:class="coincide() ? 'border-success focus:border-success focus:ring-success' : 'border-line {{ $tinta['foco'] }}'">
                    <span x-show="coincide()" x-cloak class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-success" aria-hidden="true">
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                    </span>
                </div>
                <p class="mt-1.5 h-4 text-[11px] leading-4 text-content-subtle" aria-live="polite">
                    <span x-show="coincide()" x-cloak class="text-success">{{ __('zygma-ui::delete.matched') }}</span>
                    <span x-show="! coincide() && String(palabra ?? '').trim() !== ''" x-cloak>{{ __('zygma-ui::delete.no_match') }}</span>
                </p>
            </div>

            <x-slot:footer>
                <x-zygma-btn variant="ghost" type="button" class="flex-1 justify-center" :wire:click="$dismiss">{{ __('zygma-ui::delete.cancel') }}</x-zygma-btn>
                {{-- Nace deshabilitado y Alpine lo habilita al coincidir: sin
                     Alpine, nadie confirma sin haber tecleado. --}}
                <x-zygma-btn :variant="$tono" type="button" class="flex-1 justify-center" disabled x-bind:disabled="! coincide()" :wire:click="$action" data-zygma-delete-confirm>
                    @if ($glifoBoton)
                        <x-slot:icon>{!! $glifoBoton !!}</x-slot:icon>
                    @endif
                    {{ $boton }}
                </x-zygma-btn>
            </x-slot:footer>
        </x-zygma-dialog>
    </div>
@endif
