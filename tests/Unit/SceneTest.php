<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Tests\TestCase;
use Illuminate\Support\Facades\Blade;

class SceneTest extends TestCase
{
    private function render(string $blade): string
    {
        return Blade::render($blade);
    }

    public function test_la_escena_pone_anverso_reverso_y_cinco_anillos_de_grosor(): void
    {
        $html = $this->render('<x-zygma-scene color="#1e3a8a"><x-zygma-card bank="Zygma" /><x-slot:back><x-zygma-card.back bank="Zygma" issuer="Banco Ejemplo" /></x-slot:back></x-zygma-scene>');

        $this->assertStringContainsString('zygma-scene-front', $html);
        $this->assertStringContainsString('zygma-scene-back', $html);
        $this->assertSame(5, substr_count($html, 'class="zygma-scene-depth"'));
        $this->assertStringContainsString('Issued by Banco Ejemplo', $html);
        $this->assertSame(1, substr_count($html, '@keyframes zygma-scene-orbit'));
        // El canto sale del color de la tarjeta.
        $this->assertStringContainsString('--zygma-scene-edge: color-mix(in oklch, #1e3a8a 72%, black)', $html);
    }

    public function test_el_giro_se_puede_apagar_y_los_parametros_salen_como_variables(): void
    {
        // Se mira el atributo class: los selectores también viven en el CSS inline.
        $this->assertStringContainsString('class="@container zygma-scene zygma-scene-spin zygma-scene-hover"', $this->render('<x-zygma-scene><x-zygma-card /></x-zygma-scene>'));
        $this->assertStringContainsString('class="@container zygma-scene"', $this->render('<x-zygma-scene :spin="false" :float="false"><x-zygma-card /></x-zygma-scene>'));

        $html = $this->render('<x-zygma-scene :duration="12" edge="#e5e7eb" thickness="2cqw"><x-zygma-card /></x-zygma-scene>');
        $this->assertStringContainsString('--zygma-scene-duration: 12s', $html);
        $this->assertStringContainsString('--zygma-scene-edge: #e5e7eb', $html);
        $this->assertStringContainsString('--zygma-scene-thickness: 2cqw', $html);
        $this->assertStringContainsString('--zygma-scene-radius: 3.72cqw', $html);
        $this->assertStringContainsString('--zygma-scene-radius: 5.9cqw', $this->render('<x-zygma-scene radius="5.9cqw"><x-zygma-card /></x-zygma-scene>'));
    }

    public function test_el_reverso_del_pase_lleva_el_material_de_su_estilo_y_la_marca(): void
    {
        $html = $this->render('<x-zygma-pass.back style="mirror" brand="Zygma" logo="/zygma.svg" />');

        $this->assertStringContainsString('zygma-mat-chrome', $html);
        $this->assertStringContainsString('x-zygma-material data-material="chrome"', $html);
        $this->assertStringContainsString('<img src="/zygma.svg"', $html);
        $this->assertStringContainsString('aspect-ratio: 0.6305', $html);

        $this->assertStringContainsString('zygma-mat-carbon', $this->render('<x-zygma-pass.back style="forge" />'));
        $this->assertStringContainsString('aspect-ratio: 1.586', $this->render('<x-zygma-pass.back style="noir" />'));
    }

    public function test_el_reverso_de_la_bancaria_sigue_el_acabado(): void
    {
        $this->assertStringContainsString('zygma-mat-metal', $this->render('<x-zygma-card.back finish="metal" />'));
        $this->assertStringNotContainsString('zygma-mat-', $this->render('<x-zygma-card.back />'));
    }

    public function test_el_reverso_lleva_la_banda_en_su_zona_y_sigue_la_orientacion(): void
    {
        $html = $this->render('<x-zygma-card.back />');
        $this->assertStringContainsString('top: 6.5cqw; width: 100%; height: 14.8cqw;', $html);
        // La banda lleva el degradado de marca, orientado con la tarjeta.
        $this->assertStringContainsString('--zygma-stripe-angle: 90deg; background: linear-gradient(var(--zygma-stripe-angle, 90deg), #c44000', $html);
        $this->assertStringContainsString('background: #111;', $this->render('<x-zygma-card.back stripe="#111" />'));
        $this->assertStringContainsString('left: 10.3cqw; top: 0; width: 23.5cqw; height: 100%;', $this->render('<x-zygma-card.back orientation="portrait" />'));
        $this->assertStringContainsString('aspect-ratio: 0.6305', $this->render('<x-zygma-card.back orientation="portrait" />'));
    }

    public function test_la_red_de_pago_es_texto_en_el_anverso(): void
    {
        $html = $this->render('<x-zygma-card holder="A. Jacome" network="Visa" />');

        $this->assertStringContainsString('>Visa</span>', $html);
        $this->assertStringNotContainsString('<img', $html);
        $this->assertStringNotContainsString('Visa', $this->render('<x-zygma-card holder="A. Jacome" />'));
    }
}
