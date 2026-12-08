<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * El JS que va en `@assets` llega intacto a la cabecera de la página.
 *
 * En la carga inicial, Livewire lo pone antes de `</head>` con un
 * `preg_replace` (`SupportAutoInjectedAssets::injectAssets`), y el JS va en la
 * cadena de reemplazo: ahí `$1`, `\0` o `\\` son referencias y escapes, y
 * cambian el código sin dar error. La prueba repite esa llamada.
 */
class AssetsEnLaCabeceraTest extends TestCase
{
    /** @return array<string, array{string}> */
    public static function scriptsEnAssets(): array
    {
        return array_combine(
            $claves = ['materials', 'select', 'autocomplete', 'combobox', 'color', 'fold', 'nav', 'money', 'flow', 'dagre', 'matrix', 'reveal', 'toast', 'dialogs'],
            array_map(fn (string $clave): array => [$clave], $claves),
        );
    }

    #[DataProvider('scriptsEnAssets')]
    public function test_el_script_llega_a_la_cabecera_sin_cambios(string $clave): void
    {
        $js = app("zygma-ui.{$clave}");

        $pagina = preg_replace('/(<\s*\/\s*head\s*>)/i', $js.'$1', '<html><head></head><body></body></html>');

        $this->assertStringContainsString($js, (string) $pagina, "El JS de zygma-ui.{$clave} cambia al ponerlo en la cabecera.");
    }
}
