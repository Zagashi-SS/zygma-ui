<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Tests\TestCase;
use Illuminate\Support\Facades\Blade;

/**
 * `<x-zygma-exploded>` pinta la pieza una vez por capa y cada copia conserva la
 * suya. Lo que puede fallar sin que nada reviente: que falte una capa, que
 * las copias arranquen cinco shaders o que el lector de pantalla lea la
 * tarjeta cinco veces.
 */
class ExplodedTest extends TestCase
{
    private function render(string $blade): string
    {
        return (string) preg_replace('/<(style|script)>.*?<\/\1>/s', '', Blade::render($blade));
    }

    public function test_pinta_la_pieza_una_vez_por_capa_de_abajo_arriba(): void
    {
        $html = $this->render('<x-zygma-exploded><x-zygma-card bank="BBVA" last4="4821" /></x-zygma-exploded>');

        preg_match_all('/zygma-ex-layer zygma-ex-(\w+)/', $html, $capas);
        $this->assertSame(['base', 'material', 'veil', 'edge', 'engraving'], $capas[1]);
        $this->assertSame(5, substr_count($html, 'zygma-body '));
    }

    /**
     * Solo la copia del material arranca Alpine, que es la del shader; y solo
     * la primera se anuncia.
     */
    public function test_un_solo_shader_y_una_sola_tarjeta_para_el_lector(): void
    {
        $html = $this->render('<x-zygma-exploded><x-zygma-pass style="access" name="Ana" /></x-zygma-exploded>');

        $this->assertSame(4, substr_count($html, 'x-ignore'));
        $this->assertDoesNotMatchRegularExpression('/zygma-ex-material"[^>]*>\s*<div class="zygma-ex-copy" x-ignore/', $html);
        $this->assertSame(4, preg_match_all('/class="zygma-ex-layer[^"]*"[^>]*aria-hidden="true"/', $html));
        $this->assertDoesNotMatchRegularExpression('/zygma-ex-base"[^>]*aria-hidden/', $html);
    }

    public function test_quieta_y_sin_nombres(): void
    {
        $quieta = $this->render('<x-zygma-exploded :loop="false" :labels="false"><x-zygma-card /></x-zygma-exploded>');

        $this->assertStringContainsString('zygma-ex zygma-ex-still', $quieta);
        $this->assertStringNotContainsString('zygma-ex-label', $quieta);

        $enBucle = $this->render('<x-zygma-exploded><x-zygma-card /></x-zygma-exploded>');
        $this->assertStringNotContainsString('zygma-ex-still', $enBucle);
        $this->assertSame(5, substr_count($enBucle, 'class="zygma-ex-label"'));
        $this->assertStringContainsString('>'.__('zygma-ui::exploded.layers.engraving').'</span>', $enBucle);
    }

    public function test_la_hoja_entra_una_sola_vez(): void
    {
        $html = Blade::render('<x-zygma-exploded><x-zygma-card /></x-zygma-exploded><x-zygma-exploded><x-zygma-card /></x-zygma-exploded>');

        $this->assertSame(1, substr_count($html, '@keyframes zygma-ex-turn'));
    }

    /**
     * Con movimiento reducido queda el mismo cuadro que con `:loop="false"`,
     * también la opacidad de las copias de arriba.
     */
    public function test_con_movimiento_reducido_queda_el_cuadro_de_la_quieta(): void
    {
        $css = (string) file_get_contents(__DIR__.'/../../resources/css/zygma-exploded.css');
        $reducido = substr($css, (int) strpos($css, '@media (prefers-reduced-motion: reduce)'));

        $this->assertMatchesRegularExpression('/\.zygma-ex \.zygma-ex-layer:not\(:first-child\) \.zygma-ex-copy \{\s*opacity: 0\.86;/', $reducido);
    }
}
