{{--
    Un nivel de `x-zygma-tree`. Se incluye a sí misma para los hijos de cada
    carpeta, con `nivel` + 1.
--}}
@php
    $guias = $variant === 'guides';
    $cuadros = $variant === 'tiles';

    // Clases enteras: Tailwind compila lo que ve en el código.
    $tinte = fn (?string $tono): string => match ($tono) {
        'success' => 'bg-success/10 text-success',
        'warning' => 'bg-warning/10 text-warning',
        'danger' => 'bg-danger/10 text-danger',
        'info' => 'bg-info/10 text-info',
        'primary' => 'bg-primary-500/10 text-primary-600 dark:text-primary-400',
        default => 'bg-panel-alt text-content-muted',
    };
    $color = fn (?string $tono): string => match ($tono) {
        'success' => 'text-success',
        'warning' => 'text-warning',
        'danger' => 'text-danger',
        'info' => 'text-info',
        'primary' => 'text-primary-600 dark:text-primary-400',
        default => 'text-content-subtle',
    };

    $icono = fn (?string $nombre, string $clases): ?string => $nombre !== null && function_exists('svg')
        ? svg($nombre, $clases, ['aria-hidden' => 'true'])->toHtml()
        : null;

    $carpetaCerrada = '<path d="M20 20a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.9a2 2 0 0 1-1.69-.9L9.6 3.9A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2Z"/>';
    $carpetaAbierta = '<path d="m6 14 1.5-2.9A2 2 0 0 1 9.24 10H20a2 2 0 0 1 1.94 2.5l-1.54 6a2 2 0 0 1-1.95 1.5H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h3.9a2 2 0 0 1 1.69.9l.81 1.2a2 2 0 0 0 1.67.9H18a2 2 0 0 1 2 2v2"/>';
    $archivo = '<path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/>';
    $svg = 'size-4 shrink-0 fill-none stroke-current';
@endphp

@foreach ($nodos as $nodo)
    @php
        $hijos = $nodo['children'] ?? [];
        $carpeta = $hijos !== [];
        $activa = (bool) ($nodo['active'] ?? false);
        $dentro = $carpeta && $contieneActiva($nodo);
        $abierta = (bool) ($nodo['open'] ?? $dentro);
        // Dentro del círculo de una carpeta de guías, el icono va un punto más
        // chico para que respire.
        $propio = $icons ? $icono($nodo['icon'] ?? null, $guias && $carpeta ? 'size-3.5 shrink-0' : 'size-4 shrink-0') : null;

        // En guías la fila es recta y la activa, una franja: el degradado de
        // la selección que se desvanece hacia la derecha y la barra en el
        // borde, como el menú lateral de la app de origen.
        $fila = match (true) {
            $cuadros => $carpeta ? 'flex h-9 items-center gap-2.5 rounded-xl px-2 font-medium' : 'flex h-10 items-center gap-2.5 rounded-xl px-2',
            // El lado izquierdo redondeado y el derecho recto, donde va la
            // barra: la activa se lee como una pestaña que sale del borde.
            default => 'flex h-8 items-center gap-2 rounded-s-md px-2',
        };
        $estado = match (true) {
            $activa && $guias => 'border-e-2 border-primary-500 bg-linear-to-r from-primary-500/15 to-primary-500/5 font-medium text-primary-700 dark:border-primary-400 dark:text-primary-400',
            $activa => 'bg-panel-alt font-medium text-content',
            $carpeta => 'text-content hover:bg-panel-alt/60',
            default => 'text-content-muted hover:bg-panel-alt/60 hover:text-content',
        };
    @endphp

    <li
        role="treeitem"
        tabindex="-1"
        aria-level="{{ $nivel }}"
        @if ($carpeta)
            x-data="{ abierto: @js($abierta) }"
            x-bind:aria-expanded="abierto"
        @endif
        @class([
            'relative outline-none [&:focus-visible>[data-fila]]:outline-2 [&:focus-visible>[data-fila]]:-outline-offset-2 [&:focus-visible>[data-fila]]:outline-primary-600',
            // Las guías: el codo hasta la fila y, si no es la última, la línea
            // que sigue hasta la siguiente.
            'ps-5' => $guias && $nivel > 1,
        ])
    >
        {{-- Las guías: el codo hasta la mitad de la fila y, si no es la última,
             la línea que sigue hasta la siguiente. El primer hijo la sube hasta
             debajo del icono de su carpeta, para que no quede un hueco. En la
             entrada activa, un punto donde el codo toca la fila. --}}
        @if ($guias && $nivel > 1)
            {{-- Con iconos, la carpeta va en un círculo de 25px que acaba 3.5px
                 por encima del borde de su fila: la línea arranca ahí, sin
                 cruzarlo. Sin iconos, sube hasta debajo del texto. --}}
            <span @class([
                'absolute start-0 w-3.5 rounded-es-lg border-s border-b border-line',
                'top-0 h-4' => ! $loop->first,
                '-top-[3.5px] h-[19.5px]' => $loop->first && $icons,
                '-top-2 h-6' => $loop->first && ! $icons,
            ]) aria-hidden="true"></span>
            @unless ($loop->last)
                <span @class([
                    'absolute start-0 bottom-0 border-s border-line',
                    'top-0' => ! $loop->first,
                    '-top-[3.5px]' => $loop->first && $icons,
                    '-top-2' => $loop->first && ! $icons,
                ]) aria-hidden="true"></span>
            @endunless
            @if ($activa)
                {{-- En píxeles enteros: el trazo del codo es de 1px y su centro
                     cae en 15.5, y un punto de 5px que empieza en 13 lo tiene
                     ahí mismo. Con medio píxel, el navegador lo difumina y se
                     ve desplazado. --}}
                <span class="absolute start-[13px] top-[13px] size-[5px] rounded-full bg-primary-500" aria-hidden="true"></span>
            @endif
        @endif

        @if ($carpeta)
            <div data-fila x-on:click="abierto = ! abierto" @class([$fila, $estado, 'cursor-pointer select-none transition-colors', '!ps-1' => $guias && $icons])>
                @if ($icons)
                    {{-- En guías, la carpeta va en un círculo naranja que se
                         desvanece, el degradado de la selección; su centro cae
                         sobre la línea de sus hijos. --}}
                    <span @class([
                        'shrink-0',
                        $color($nodo['tone'] ?? null) => $cuadros,
                        'flex size-[25px] items-center justify-center rounded-full bg-linear-to-br from-primary-500/25 to-primary-500/5 text-primary-600 ring-1 ring-primary-500/15 ring-inset dark:text-primary-400' => $guias,
                        'text-content-subtle' => ! $cuadros && ! $guias,
                    ])>
                        @if ($propio)
                            {!! $propio !!}
                        @else
                            <svg class="{{ $svg }} {{ $guias ? 'size-3.5' : '' }}" viewBox="0 0 24 24" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <g x-show="! abierto">{!! $carpetaCerrada !!}</g>
                                <g x-show="abierto">{!! $carpetaAbierta !!}</g>
                            </svg>
                        @endif
                    </span>
                @endif

                <span class="min-w-0 grow truncate">{{ $nodo['label'] }}</span>

                @isset($nodo['count'])
                    {{-- En guías, un círculo naranja tintado —una píldora si no
                         cabe en una cifra—; en cuadros, la pastilla, sólida en
                         la carpeta de la activa. --}}
                    <span @class([
                        'shrink-0 text-xs tabular-nums',
                        'inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-primary-500/15 px-1.5 font-medium text-primary-700 dark:text-primary-400' => $guias,
                        'rounded-md border px-1.5 leading-5' => $cuadros,
                        'border-content bg-content text-canvas' => $cuadros && $dentro,
                        'border-line text-content-muted' => $cuadros && ! $dentro,
                    ])>{{ $nodo['count'] }}</span>
                @endisset
            </div>

            {{-- En guías, sin espacio entre filas ni bajo la carpeta: la línea
                 tiene que ir de una entrada a la siguiente sin cortes. --}}
            <ul role="group" x-show="abierto" @unless ($abierta) x-cloak @endunless @class([
                'ms-4' => $guias,
                'ms-4 mt-1 space-y-1 border-s border-line ps-3' => $cuadros,
            ])>
                @include('zygma-ui::parts.tree-nodes', ['nodos' => $hijos, 'nivel' => $nivel + 1])
            </ul>
        @else
            <a
                data-fila
                href="{{ \Zygma\Ui\Support\Url::safe($nodo['href'] ?? null) ?? '#' }}"
                tabindex="-1"
                @if ($nodo['navigate'] ?? false) wire:navigate @endif
                @if ($activa) aria-current="page" @endif
                class="{{ $fila }} {{ $estado }} transition-colors"
            >
                @if ($icons)
                    @if ($cuadros)
                        <span class="flex size-7 shrink-0 items-center justify-center rounded-lg {{ $tinte($nodo['tone'] ?? null) }}">
                            {!! $propio ?? '<svg class="'.$svg.'" viewBox="0 0 24 24" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$archivo.'</svg>' !!}
                        </span>
                    @else
                        <span class="shrink-0 text-content-subtle">{!! $propio ?? '<svg class="'.$svg.'" viewBox="0 0 24 24" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$archivo.'</svg>' !!}</span>
                    @endif
                @endif

                <span class="min-w-0 grow truncate">{{ $nodo['label'] }}</span>

                {{-- Recién publicada: un punto, no una insignia, para que el
                     nombre mande en una columna estrecha. --}}
                @if ($nodo['new'] ?? false)
                    <span class="size-1.5 shrink-0 rounded-full bg-success" title="{{ __('zygma-ui::tree.new') }}"><span class="sr-only">{{ __('zygma-ui::tree.new') }}</span></span>
                @endif

                @isset($nodo['count'])
                    <span class="shrink-0 text-xs text-content-subtle tabular-nums">{{ $nodo['count'] }}</span>
                @endisset
            </a>
        @endif
    </li>
@endforeach
