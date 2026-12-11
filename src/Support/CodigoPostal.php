<?php

declare(strict_types=1);

namespace Zygma\Ui\Support;

/**
 * Lo que devuelve una fuente de códigos postales (`Contracts\CodigosPostales`).
 *
 * El estado va con el nombre de `Mx::ESTADOS`, que es el que se guarda: cada
 * fuente escribe el suyo («CDMX», «Veracruz de Ignacio de la Llave») y el
 * driver lo traduce. La ciudad cae al municipio cuando falta, como en dos
 * tercios del catálogo oficial.
 */
final readonly class CodigoPostal
{
    public string $ciudad;

    /** @param  list<array{nombre: string, tipo?: string, destacada?: bool}>  $colonias  `destacada` sube la colonia al principio */
    public function __construct(
        public string $codigo,
        public string $estado,
        public string $municipio,
        public array $colonias,
        ?string $ciudad = null,
    ) {
        $this->ciudad = filled($ciudad) ? $ciudad : $municipio;
    }

    /** @return array{codigo: string, estado: string, municipio: string, ciudad: string, colonias: list<array{nombre: string, tipo?: string, destacada?: bool}>} */
    public function toArray(): array
    {
        return [
            'codigo' => $this->codigo,
            'estado' => $this->estado,
            'municipio' => $this->municipio,
            'ciudad' => $this->ciudad,
            'colonias' => array_values($this->colonias),
        ];
    }
}
