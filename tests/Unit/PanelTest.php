<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Tests\TestCase;
use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * `<x-zygma-panel>` es un marco, así que lo que se vigila es lo que decide si
 * sirve: que no acolche por su cuenta, que no envuelva el contenido en un
 * `<div>` de más, y que cabecera y pie solo salgan cuando se piden.
 */
class PanelTest extends TestCase
{
    /**
     * Blade tiene una trampa con `Blade::render()` sobre una cadena: si un
     * slot con nombre es el PRIMER hijo y todo va en una línea, no se compila
     * —el `@endslot` sale como texto y el contenido se cuela en el slot por
     * defecto—. En un archivo de vista no pasa.
     *
     * Por eso los casos que abren con un slot se escriben en varias líneas,
     * que además es como se usa el componente de verdad.
     */
    private function render(string $blade): string
    {
        $nivel = ob_get_level();

        try {
            return Blade::render($blade);
        } finally {
            // Un slot con nombre deja búferes abiertos; ver la nota de BtnTest.
            while (ob_get_level() > $nivel) {
                ob_end_clean();
            }
        }
    }

    /**
     * El caso que manda: 176 de los 231 paneles de la app de origen no llevan
     * relleno, porque dentro hay listas y tablas cuyos filetes tienen que
     * llegar de borde a borde.
     */
    public function test_no_acolcha_ni_envuelve_por_defecto(): void
    {
        $html = $this->render('<x-zygma-panel><table id="mia"></table></x-zygma-panel>');

        // El contenido es hijo directo del marco: sin envoltorio intermedio.
        $this->assertSame(1, preg_match('/<div[^>]*>\s*<table id="mia">/', $html));
        $this->assertDoesNotMatchRegularExpression('/class="p-\d/', $html);
    }

    public function test_con_padded_acolcha_el_contenido(): void
    {
        $html = $this->render('<x-zygma-panel padded>hola</x-zygma-panel>');

        $this->assertMatchesRegularExpression('/<div class="p-4">\s*hola/', $html);
    }

    /** @return array<string, array{string, string, string}> */
    public static function medidas(): array
    {
        return [
            'pequeño' => ['size="sm"', 'rounded-lg', 'px-3 py-2'],
            'normal' => ['', 'rounded-xl', 'px-4 py-3'],
            'grande' => ['size="lg"', 'rounded-2xl', 'px-5 py-4'],
        ];
    }

    #[DataProvider('medidas')]
    public function test_el_tamano_mueve_radio_y_sangria(string $prop, string $radio, string $sangria): void
    {
        $html = $this->render('<x-zygma-panel '.$prop.' title="T">c</x-zygma-panel>');

        $this->assertStringContainsString($radio, $html);
        $this->assertStringContainsString($sangria, $html);
    }

    public function test_la_cabecera_y_el_pie_solo_salen_cuando_se_piden(): void
    {
        $pelado = $this->render('<x-zygma-panel>c</x-zygma-panel>');
        $this->assertStringNotContainsString('border-b border-line', $pelado);
        $this->assertStringNotContainsString('border-t border-line', $pelado);

        $completo = $this->render('<x-zygma-panel title="Periodo">c<x-slot:footer>acciones</x-slot:footer></x-zygma-panel>');
        $this->assertStringContainsString('border-b border-line', $completo);
        $this->assertStringContainsString('border-t border-line', $completo);
        $this->assertStringContainsString('Periodo', $completo);
        $this->assertStringContainsString('acciones', $completo);
    }

    /** El slot `header` manda sobre el atajo `title`. */
    public function test_el_slot_de_cabecera_gana_al_titulo(): void
    {
        $html = $this->render(<<<'BLADE'
            <x-zygma-panel title="Corto">
                <x-slot:header><b id="mia">Mío</b></x-slot:header>
                c
            </x-zygma-panel>
            BLADE);

        $this->assertStringContainsString('<b id="mia">Mío</b>', $html);
        $this->assertStringNotContainsString('Corto', $html);
    }

    /** Cabecera, contenido y pie, en ese orden. */
    public function test_las_tres_partes_salen_en_orden(): void
    {
        $html = $this->render('<x-zygma-panel title="A">CUERPO<x-slot:footer>PIE</x-slot:footer></x-zygma-panel>');

        $this->assertSame(1, preg_match('/A.*CUERPO.*PIE/s', $html));
    }

    public function test_la_clase_del_consumidor_llega_al_marco(): void
    {
        $html = $this->render('<x-zygma-panel class="overflow-hidden shadow-sm">c</x-zygma-panel>');

        $this->assertMatchesRegularExpression('/<div[^>]*class="[^"]*overflow-hidden shadow-sm/', $html);
        $this->assertMatchesRegularExpression('/<div[^>]*class="[^"]*border border-line bg-panel/', $html);
    }

    /** Sin luz no trae hoja: todo lo que hace son utilidades. */
    public function test_no_inyecta_ninguna_hoja(): void
    {
        $this->assertStringNotContainsString('<style>', $this->render('<x-zygma-panel>c</x-zygma-panel>'));
    }

    /** `glow` a secas es el amanecer, y sólo con luz se inyecta la hoja. */
    public function test_la_luz_de_cabecera_trae_su_hoja(): void
    {
        $html = $this->render('<x-zygma-panel glow>c</x-zygma-panel>');

        $this->assertStringContainsString('zygma-panel-glow zygma-panel-dawn', $html);
        $this->assertStringContainsString('<style>', $html);
        $this->assertStringContainsString('zygma-panel-edge', $this->render('<x-zygma-panel glow="edge">c</x-zygma-panel>'));
        $this->assertStringNotContainsString('zygma-panel-glow', $this->render('<x-zygma-panel glow="aurora">c</x-zygma-panel>'));
    }

    /** El color sólo se escribe cuando hay luz que teñir. */
    public function test_el_tinte_solo_va_con_luz(): void
    {
        $this->assertStringContainsString('--zygma-panel-tinta: #8a5a00', $this->render('<x-zygma-panel glow tint="#8a5a00">c</x-zygma-panel>'));
        $this->assertStringNotContainsString('--zygma-panel-tinta', $this->render('<x-zygma-panel tint="#8a5a00">c</x-zygma-panel>'));
    }
}
