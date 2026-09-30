<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests;

use Zygma\Ui\UiServiceProvider;
use Illuminate\Foundation\Application;
use Orchestra\Testbench\TestCase as Orchestra;

/**
 * La base de las pruebas del paquete.
 *
 * Aquí no hay base de datos a propósito: lo que se prueba son componentes de
 * interfaz, y lo que se comprueba de ellos es el HTML que renderizan. Levantar
 * SQLite sería arrastrar una dependencia que ninguna prueba usa.
 */
abstract class TestCase extends Orchestra
{
    /**
     * @param  Application  $app
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [UiServiceProvider::class];
    }
}
