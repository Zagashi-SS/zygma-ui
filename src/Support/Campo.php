<?php

declare(strict_types=1);

namespace Zygma\Ui\Support;

use Illuminate\Support\Str;
use Illuminate\Support\ViewErrorBag;
use Illuminate\View\ComponentAttributeBag;
use Livewire\Livewire;

/**
 * Lo que comparten los campos de formulario (DUI-55): con qué dato se
 * enlazan, qué id llevan y qué error les toca. Antes cada campo lo resolvía a
 * su manera, y un arreglo en uno no llegaba a sus hermanos.
 */
final readonly class Campo
{
    private function __construct(
        /** `wire:model` en cualquier variante y, si el campo lo admite, `x-model`. */
        public ComponentAttributeBag $enlace,
        /** El nombre del dato para el validador: el del `wire:model`, o null. */
        public ?string $nombre,
        public string $id,
        public ?string $error,
    ) {}

    /**
     * @param  string  $prefijo  `zygma-input`, `zygma-select`…: el id empieza por él.
     * @param  bool  $xModel  Si `x-model` es enlace del campo y viaja con él.
     * @param  string|null  $distintivo  Lo que separa a varias casillas sobre un mismo array: su `value`.
     */
    public static function de(
        ComponentAttributeBag $attributes,
        string $prefijo,
        ?string $id = null,
        ?ViewErrorBag $errors = null,
        bool $xModel = true,
        ?string $distintivo = null,
    ): self {
        // Por prefijo y no por una lista de variantes: los modificadores se
        // encadenan —`wire:model.live.debounce.300ms`— y enumerarlos deja
        // fuera todas las combinaciones menos las que a uno se le ocurran.
        $enlace = $attributes->filter(
            fn ($valor, string $clave): bool => ($xModel && $clave === 'x-model') || $clave === 'wire:model' || str_starts_with($clave, 'wire:model.')
        );
        $nombre = collect($enlace->getAttributes())->except('x-model')->first();

        // Sin nombre no se pregunta: `MessageBag::has(null)` responde «¿hay
        // algún error?», y pintaría el de otro campo debajo de este.
        $error = $nombre !== null && $errors?->has($nombre) ? $errors->first($nombre) : null;

        $dato = $nombre ?? $attributes->get('x-model') ?? $attributes->get('name');

        return new self($enlace, $nombre, $id ?? self::id($prefijo, $dato, $distintivo), $error);
    }

    /**
     * Los ids a los que apunta el `aria-describedby` del control, o null si
     * no hay ninguno. El lector anuncia «no válido» y, con esto, también por
     * qué.
     */
    public function describe(?string $hint): ?string
    {
        $ids = array_filter([
            $this->error !== null ? $this->id.'-error' : null,
            filled($hint) ? $this->id.'-hint' : null,
        ]);

        return $ids === [] ? null : implode(' ', $ids);
    }

    /**
     * El id sale del dato y no del azar: uno nuevo en cada render hacía que el
     * morph de Livewire tomara el campo por otro y lo reemplazara, y con
     * `.live` se perdía el foco a media escritura.
     *
     * Dentro de Livewire lleva además seis caracteres del componente: dos
     * tablas con su `wire:model="search"` en la misma página compartían id, y
     * el rótulo de la segunda enfocaba el buscador de la primera. El id del
     * componente viaja en su snapshot, así que el sufijo no cambia al repintar.
     */
    private static function id(string $prefijo, ?string $dato, ?string $distintivo): string
    {
        if (blank($dato)) {
            // ponytail: un campo sin nada que lo nombre se queda con el azar; dentro de Livewire se reemplaza en cada render. Darle `id` o `name` lo arregla.
            return $prefijo.'-'.Str::random(6);
        }

        $id = $prefijo.'-'.Str::slug(trim($dato.' '.$distintivo));
        $componente = self::componenteDeLivewire();

        return $componente === null ? $id : $id.'-'.$componente;
    }

    /** Seis caracteres del componente de Livewire que se está pintando, o null fuera de él. */
    private static function componenteDeLivewire(): ?string
    {
        // El paquete no depende de Livewire: sin él, no hay componente.
        if (! class_exists(Livewire::class)) {
            return null;
        }

        // `current()` es `last()` de una pila: fuera de un render da `false`, no null.
        $componente = Livewire::current();

        return $componente ? substr(hash('xxh3', $componente->getId()), 0, 6) : null;
    }
}
