<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Tests\TestCase;
use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Slide, diálogo e inspector oyen Escape en `window`, y el `keydown` llega ahí
 * antes de que un `<dialog>` nativo abierto encima se cierre con él. Sin la
 * guarda, cancelar el recorte de x-zygma-photo dentro de una Hoja cierra
 * también la Hoja y se pierde el formulario (DUI-93).
 */
class EscapeConDialogoEncimaTest extends TestCase
{
    /** @return array<string, array{string, string}> */
    public static function piezas(): array
    {
        return [
            'slide' => ['<x-zygma-slide name="hoja" :open="true" title="Hoja" dismiss="cerrar">Cuerpo</x-zygma-slide>', 'cerrar()'],
            'dialog' => ['<x-zygma-dialog :open="true" title="Confirmar" dismiss="cancelar">Cuerpo<x-slot:footer>Pie</x-slot:footer></x-zygma-dialog>', '$wire.cancelar()'],
            // Una asignación: detrás de un `||` no compilaría.
            'inspector' => ['<x-zygma-inspector title="Detalle" close="abierto = false">Cuerpo</x-zygma-inspector>', 'abierto = false'],
        ];
    }

    #[DataProvider('piezas')]
    public function test_escape_no_cierra_con_un_dialogo_modal_encima(string $blade, string $cierre): void
    {
        $nivel = ob_get_level();

        try {
            $html = html_entity_decode(Blade::render($blade));
        } finally {
            while (ob_get_level() > $nivel) {
                ob_end_clean();
            }
        }

        $this->assertMatchesRegularExpression('/x-on:keydown\.escape\.window="([^"]*)"/', $html);
        preg_match('/x-on:keydown\.escape\.window="([^"]*)"/', $html, $m);

        $this->assertStringContainsString("document.querySelector('dialog:modal')", $m[1]);
        $this->assertStringContainsString($cierre, $m[1]);
        // El cierre va después de la guarda, no antes.
        $this->assertGreaterThan(strpos($m[1], 'dialog:modal'), strpos($m[1], $cierre));
    }
}
