<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Tests\TestCase;
use Illuminate\Support\Facades\Blade;

/**
 * `<x-zygma-hint>` es marcado y una hoja, así que se vigila lo que se rompe en
 * silencio: que el texto conserve su énfasis, que el icono por defecto salga
 * sin depender de ningún set de iconos, y que la hoja viaje una sola vez.
 */
class HintTest extends TestCase
{
    private function marcado(string $blade): string
    {
        return (string) preg_replace('/<style>.*?<\/style>/s', '', $this->render($blade));
    }

    /**
     * Un slot con nombre dentro de `Blade::render` deja un buffer abierto, y
     * PHPUnit marca la prueba como arriesgada. Se cierra lo que sobre, como
     * en BtnTest.
     */
    private function render(string $blade): string
    {
        $nivel = ob_get_level();

        try {
            return Blade::render($blade);
        } finally {
            while (ob_get_level() > $nivel) {
                ob_end_clean();
            }
        }
    }

    public function test_el_texto_conserva_lo_que_va_en_negrita(): void
    {
        $html = $this->marcado('<x-zygma-hint><strong>Tu papá</strong>, al que le pagaste una vez.</x-zygma-hint>');

        $this->assertSame(1, preg_match('/zygma-hint-texto">\s*<strong>Tu papá<\/strong>, al que le pagaste una vez\./', $html));
    }

    public function test_sin_icono_sale_la_cita_incrustada(): void
    {
        $html = $this->marcado('<x-zygma-hint>Un ejemplo</x-zygma-hint>');

        $this->assertSame(1, preg_match('/zygma-hint-icono" aria-hidden="true">\s*<svg/', $html));
    }

    public function test_el_slot_icon_sustituye_a_la_cita(): void
    {
        $html = $this->marcado('<x-zygma-hint><x-slot:icon><i class="propio"></i></x-slot:icon>Un ejemplo</x-zygma-hint>');

        $this->assertStringContainsString('<i class="propio"></i>', $html);
        $this->assertStringNotContainsString('<svg', $html);
    }

    public function test_las_clases_del_consumidor_se_suman_a_las_suyas(): void
    {
        $html = $this->marcado('<x-zygma-hint class="mx-0">Un ejemplo</x-zygma-hint>');

        $this->assertStringContainsString('class="zygma-hint mx-0"', $html);
    }

    public function test_la_hoja_se_inyecta_una_sola_vez(): void
    {
        $html = $this->render('<x-zygma-hint>Uno</x-zygma-hint><x-zygma-hint>Dos</x-zygma-hint>');

        $this->assertSame(1, substr_count($html, '.zygma-hint{') + substr_count($html, '.zygma-hint {'));
    }
}
