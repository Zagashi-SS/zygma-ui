<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Tests\TestCase;
use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Las figuras de x-zygma-iso son dibujos, así que lo que se vigila es lo que
 * se rompe sin que se vea: que sigan siendo decorativas y un solo nodo, que
 * las cuatro vayan a la misma escala —si no, al cambiar de una a otra la hoja
 * salta—, que cada una mueva algo, y que el logo entre escapado y solo con un
 * esquema seguro.
 */
class IsoTest extends TestCase
{
    /** @return array<string, array{string, int}> */
    public static function figuras(): array
    {
        // Cuántas piezas se mueven en cada una.
        return [
            'editar' => ['edit', 1],
            'capturar' => ['capture', 3],
            'importar' => ['import', 4],
            'exportar' => ['export', 4],
        ];
    }

    #[DataProvider('figuras')]
    public function test_es_un_solo_svg_decorativo_a_la_escala_de_las_demas(string $figura, int $piezas): void
    {
        $html = trim(Blade::render("<x-zygma-iso.$figura class=\"h-40\" />"));

        $this->assertStringStartsWith('<svg', $html);
        $this->assertStringEndsWith('</svg>', $html);
        $this->assertStringNotContainsString('<style', $html, 'la hoja se importa; inyectada rompe los paneles teletransportados');
        $this->assertMatchesRegularExpression('/class="zygma-iso block overflow-visible h-40"/', $html);
        $this->assertStringContainsString('aria-hidden="true" focusable="false"', $html);
        $this->assertMatchesRegularExpression('/viewBox="-?[\d.]+ -?[\d.]+ 100 66"/', $html);
        $this->assertSame($piezas, substr_count($html, 'class="zygma-iso-m '));
    }

    public function test_el_logo_va_tendido_en_la_cabecera_y_sin_el_un_disco(): void
    {
        foreach (array_column(self::figuras(), 0) as $figura) {
            $con = Blade::render("<x-zygma-iso.$figura logo=\"/marca.svg?a=1&b=2\" />");
            $sin = Blade::render("<x-zygma-iso.$figura />");

            $this->assertSame(1, substr_count($con, '<image href="/marca.svg?a=1&amp;b=2"'), $figura);
            $this->assertStringNotContainsString('<image', $sin, $figura);
        }
    }

    /**
     * El mismo `viewBox` en las cuatro: la caja se centra en la hoja y no en
     * lo que flota sobre ella, así que al cambiar de figura la hoja no salta.
     */
    public function test_las_cuatro_ponen_la_hoja_en_el_mismo_sitio(): void
    {
        $cajas = array_map(function (string $figura): string {
            preg_match('/viewBox="([^"]+)"/', Blade::render("<x-zygma-iso.$figura />"), $m);

            return $m[1];
        }, array_column(self::figuras(), 0));

        $this->assertCount(1, array_unique($cajas), implode(' | ', $cajas));
    }

    public function test_un_logo_con_un_esquema_que_no_es_seguro_no_se_pinta(): void
    {
        $html = Blade::render('<x-zygma-iso.edit logo="javascript:alert(1)" />');

        $this->assertStringNotContainsString('javascript:', $html);
        $this->assertStringNotContainsString('<image', $html);
    }
}
