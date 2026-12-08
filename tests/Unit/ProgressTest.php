<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Tests\TestCase;
use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * `<x-zygma-progress>` (DUI-81) se rompe en silencio por tres sitios: una
 * cifra fuera de rango que saca la barra de su riel, un `role="progressbar"`
 * sin valor o sin nombre, y un tono que no llega porque la clase no está
 * escrita entera.
 */
class ProgressTest extends TestCase
{
    /** @return array<string, array{mixed, int, string}> */
    public static function cifras(): array
    {
        return [
            'en rango' => [42, 42, 'width: 42%'],
            'con decimales' => [33.4, 33, 'width: 33.4%'],
            'pasada del tope' => [137, 100, 'width: 100%'],
            'negativa' => [-5, 0, 'width: 0%'],
            'como texto' => ['80', 80, 'width: 80%'],
        ];
    }

    /** Los enviados pueden pasar la cuota: la barra se queda en su riel. */
    #[DataProvider('cifras')]
    public function test_acota_la_cifra_de_0_a_100(mixed $percent, int $valor, string $ancho): void
    {
        $html = Blade::render('<x-zygma-progress :percent="$p" />', ['p' => $percent]);

        $this->assertStringContainsString('aria-valuenow="'.$valor.'"', $html);
        $this->assertStringContainsString($ancho, $html);
    }

    public function test_es_una_barra_de_progreso_con_valor_y_nombre(): void
    {
        $html = Blade::render('<x-zygma-progress :percent="50" />');

        foreach (['role="progressbar"', 'aria-valuemin="0"', 'aria-valuemax="100"', 'aria-label="'.__('zygma-ui::progress.label').'"'] as $atributo) {
            $this->assertStringContainsString($atributo, $html);
        }
    }

    /** El nombre que pone quien lo usa gana al de reserva, y no se duplica. */
    public function test_el_nombre_de_quien_lo_usa_gana(): void
    {
        $conRotulo = Blade::render('<x-zygma-progress :percent="50" aria-label="Correos de este mes" />');
        $this->assertStringContainsString('aria-label="Correos de este mes"', $conRotulo);
        $this->assertSame(1, substr_count($conRotulo, 'aria-label='));

        $conReferencia = Blade::render('<x-zygma-progress :percent="50" aria-labelledby="mes" />');
        $this->assertStringContainsString('aria-labelledby="mes"', $conReferencia);
        $this->assertStringNotContainsString('aria-label=', $conReferencia);
    }

    /** @return array<string, array{string, string}> */
    public static function tonos(): array
    {
        return [
            'sin tono' => ['', 'bg-primary-600'],
            'success' => ['tone="success"', 'bg-success'],
            'warning' => ['tone="warning"', 'bg-warning'],
            'danger' => ['tone="danger"', 'bg-danger'],
            'info' => ['tone="info"', 'bg-info'],
        ];
    }

    #[DataProvider('tonos')]
    public function test_el_tono_llega_a_la_barra(string $tono, string $clase): void
    {
        $this->assertMatchesRegularExpression('/<div class="h-full[^"]*\b'.preg_quote($clase, '/').'\b/', Blade::render('<x-zygma-progress :percent="50" '.$tono.' />'));
    }

    /** @return array<string, array{string, string}> */
    public static function altos(): array
    {
        return [
            'xs' => ['size="xs"', 'h-1'],
            'sm' => ['size="sm"', 'h-1.5'],
            'md' => ['', 'h-2'],
        ];
    }

    #[DataProvider('altos')]
    public function test_el_tamano_es_el_alto_del_riel(string $tamano, string $alto): void
    {
        $this->assertMatchesRegularExpression('/<div class="[^"]*\s'.preg_quote($alto, '/').'"[^>]*role="progressbar"/', Blade::render('<x-zygma-progress :percent="50" '.$tamano.' />'));
    }

    /**
     * El anillo mide su trazo con `pathLength="100"`: el porcentaje es el
     * largo, y la cifra va al centro. En cero el trazo no se pinta, porque
     * su punta redonda dejaría un punto.
     */
    public function test_el_anillo_dibuja_el_porcentaje_y_lo_dice_al_centro(): void
    {
        $html = Blade::render('<x-zygma-progress circle :percent="75" size="sm" tone="success" />');

        $this->assertStringContainsString('role="progressbar"', $html);
        $this->assertStringContainsString('size-12', $html);
        $this->assertMatchesRegularExpression('/pathLength="100"\s+stroke-dasharray="75 100" class="[^"]*text-success/', $html);
        $this->assertStringContainsString('75&#8239;%', $html);

        $this->assertMatchesRegularExpression('/stroke-dasharray="0 100" class="[^"]*\bhidden\b/', Blade::render('<x-zygma-progress circle :percent="0" />'));
    }

    /** La clase que pone quien lo usa llega a la raíz, que es lo que se coloca. */
    public function test_la_clase_llega_a_la_raiz(): void
    {
        $this->assertMatchesRegularExpression('/<div class="[^"]*\bmt-2\b[^"]*"[^>]*role="progressbar"/', Blade::render('<x-zygma-progress :percent="10" class="mt-2" />'));
    }
}
