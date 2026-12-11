<?php

declare(strict_types=1);

namespace Zygma\Ui\Contracts;

use Zygma\Ui\Support\CodigoPostal;

/**
 * La fuente de códigos postales de México que consulta `<x-zygma-address>`.
 *
 * El paquete no trae ninguna: la aplicación enlaza la suya —una API, la tabla
 * del catálogo de Correos de México— y cambiar de fuente es cambiar esa clase.
 *
 *     $this->app->singleton(CodigosPostales::class, MiFuenteDeCp::class);
 *
 * El catálogo oficial no se empaqueta: su licencia prohíbe distribuirlo.
 */
interface CodigosPostales
{
    /**
     * El código postal con su estado, municipio y colonias, o null si no
     * existe en la fuente. Lanza si la fuente falla: el componente lo cuenta
     * aparte y deja capturar a mano.
     */
    public function buscar(string $codigoPostal): ?CodigoPostal;
}
