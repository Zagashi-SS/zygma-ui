<?php

declare(strict_types=1);

namespace Zygma\Ui\Concerns;

use Zygma\Ui\Contracts\CodigosPostales;
use Livewire\Attributes\Renderless;
use Throwable;

/**
 * El método que atiende al `lookup-using` de `<x-zygma-address>`:
 *
 *     use BuscaCodigoPostal;
 *
 *     <x-zygma-address wire:model="datos" lookup-using="buscarCodigoPostal" />
 *
 * Pregunta a la fuente que la aplicación enlazó a `Contracts\CodigosPostales`.
 * Devuelve el código con sus colonias, null si no existe, o `['error' => true]`
 * si la fuente falló: así el componente distingue «no existe» de «no se pudo
 * preguntar», y en los dos casos deja capturar a mano. Sin una fuente
 * enlazada responde null.
 *
 * Es público porque el navegador lo llama; no pinta nada (`Renderless`).
 */
trait BuscaCodigoPostal
{
    /** @return array<string, mixed>|null */
    #[Renderless]
    public function buscarCodigoPostal(string $codigoPostal): ?array
    {
        if (! preg_match('/^\d{5}$/', $codigoPostal) || ! app()->bound(CodigosPostales::class)) {
            return null;
        }

        try {
            return app(CodigosPostales::class)->buscar($codigoPostal)?->toArray();
        } catch (Throwable $e) {
            report($e);

            return ['error' => true];
        }
    }
}
