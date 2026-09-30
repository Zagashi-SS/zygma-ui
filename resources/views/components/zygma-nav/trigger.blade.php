{{--
    Un disparador de la barra. Abre su panel al señalarlo y con Enter, y las
    flechas recorren la barra entera.

    El chevron va incrustado: lo determina el componente —dice «esto despliega»
    y no qué despliega—, así que no es contenido que elija quien lo usa.
--}}
@props(['for'])

<li class="relative">
    <button
        type="button"
        x-init="registrarDisparador('{{ $for }}', $el)"
        :aria-expanded="abierto === '{{ $for }}'"
        :data-abierto="abierto === '{{ $for }}' ? '' : null"
        aria-haspopup="true"
        @pointerenter="entrar('{{ $for }}')"
        @click="alternar('{{ $for }}')"
        @keydown.arrow-right.prevent="mover(1)"
        @keydown.arrow-left.prevent="mover(-1)"
        @keydown.arrow-down.prevent="abrir('{{ $for }}')"
        {{ $attributes->class([
            'zygma-nav-trigger relative inline-flex h-9 w-max cursor-pointer items-center gap-1 rounded-full px-3 text-sm font-medium',
            'text-content-muted transition-colors hover:text-content',
            'focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600',
        ]) }}
    >
        {{ $slot }}

        <svg class="size-3 shrink-0 transition-transform duration-200"
             :class="abierto === '{{ $for }}' ? 'rotate-180' : ''"
             viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
             stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="m6 9 6 6 6-6"/>
        </svg>
    </button>
</li>
