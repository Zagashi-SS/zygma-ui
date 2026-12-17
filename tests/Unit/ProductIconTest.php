<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Tests\TestCase;
use Illuminate\Support\Facades\Blade;

/**
 * `<x-zygma-product-icon>` decide en silencio qué dibujo lleva, de qué color
 * va, con qué tinta y si pinta el sello. Todo sale bien en la página aunque
 * esté mal: una tarjeta con la tinta equivocada sigue siendo una tarjeta.
 */
class ProductIconTest extends TestCase
{
    public function test_cada_tipo_lleva_su_dibujo_y_otro_valor_cae_a_debito(): void
    {
        $this->assertStringContainsString('data-product-icon="credit"', Blade::render('<x-zygma-product-icon type="credit" />'));
        $this->assertStringContainsString('data-product-icon="savings"', Blade::render('<x-zygma-product-icon type="savings" />'));
        $this->assertStringContainsString('data-product-icon="debit"', Blade::render('<x-zygma-product-icon type="otro" />'));
    }

    /**
     * Las apps guardan el tipo en un enum. Comparado tal cual con los textos,
     * el ahorro salía de débito sin que nada avisara.
     */
    public function test_un_enum_respaldado_vale_por_su_valor(): void
    {
        $html = Blade::render('<x-zygma-product-icon :type="$tipo" />', ['tipo' => TipoDePrueba::Ahorro]);

        $this->assertStringContainsString('data-product-icon="savings"', $html);
    }

    public function test_el_color_de_la_institucion_pinta_la_tarjeta_y_uno_con_css_de_mas_se_descarta(): void
    {
        $this->assertStringContainsString('color-mix(in oklch, #820AD1 72%, white)', Blade::render('<x-zygma-product-icon color="#820AD1" />'));

        $malo = Blade::render('<x-zygma-product-icon color="red; background: url(x)" />');
        $this->assertStringNotContainsString('url(x)', $malo);
        $this->assertStringContainsString('bg-panel-alt', $malo);
    }

    /**
     * La red de sello hereda la tinta de la tarjeta: con la equivocada, un
     * logotipo en `currentColor` desaparece sobre su institución.
     */
    public function test_la_tinta_es_blanca_sobre_un_color_oscuro_y_oscura_sobre_uno_claro(): void
    {
        $this->assertStringContainsString('color: #fff;', Blade::render('<x-zygma-product-icon color="#820AD1" />'));
        $this->assertStringContainsString('color: rgb(0 0 0 / 0.8);', Blade::render('<x-zygma-product-icon color="#FFD400" />'));
    }

    /**
     * El ahorro no lleva tarjeta ni red: aunque le llegue un sello, no lo
     * pinta, y va en el color de su institución como sus tarjetas.
     */
    public function test_el_ahorro_va_en_el_color_de_su_institucion_y_sin_sello(): void
    {
        $html = Blade::render('<x-zygma-product-icon type="savings" color="#820AD1"><x-slot:badge><i id="sello"></i></x-slot:badge></x-zygma-product-icon>');

        $this->assertStringContainsString('color-mix(in oklch, #820AD1 72%, white)', $html);
        $this->assertStringNotContainsString('id="sello"', $html);
    }

    public function test_con_tarjeta_el_sello_va_en_la_esquina(): void
    {
        $html = Blade::render('<x-zygma-product-icon type="credit"><x-slot:badge><i id="sello"></i></x-slot:badge></x-zygma-product-icon>');

        $this->assertStringContainsString('id="sello"', $html);
        $this->assertStringContainsString('aria-hidden="true"', $html);
    }
}

enum TipoDePrueba: string
{
    case Ahorro = 'savings';
}
