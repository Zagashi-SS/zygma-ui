<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Tests\TestCase;
use Illuminate\Support\Facades\Blade;

/**
 * `<x-zygma-group>` no pinta nada suyo: pone el marco y une lo que le metan
 * dentro. Lo que se comprueba es el contrato con el lector de pantalla y que
 * la hoja no se pague dos veces.
 */
class GroupTest extends TestCase
{
    private function render(string $blade): string
    {
        return Blade::render($blade);
    }

    private function marcado(string $blade): string
    {
        return (string) preg_replace('/<style>.*?<\/style>/s', '', $this->render($blade));
    }

    public function test_el_tamano_es_una_clase_escrita_entera(): void
    {
        $this->assertStringContainsString('zygma-group zygma-group-sm', $this->marcado('<x-zygma-group>a</x-zygma-group>'));
        $this->assertStringContainsString('zygma-group zygma-group-md', $this->marcado('<x-zygma-group size="md">a</x-zygma-group>'));
    }

    /**
     * Un grupo con rótulo se anuncia como tal; sin rótulo no, porque un
     * `role="group"` sin nombre sólo añade ruido al árbol de accesibilidad.
     */
    public function test_solo_se_anuncia_como_grupo_cuando_tiene_nombre(): void
    {
        $con = $this->marcado('<x-zygma-group label="Formato">a</x-zygma-group>');
        $this->assertStringContainsString('role="group"', $con);
        $this->assertStringContainsString('aria-label="Formato"', $con);

        $this->assertStringNotContainsString('role="group"', $this->marcado('<x-zygma-group>a</x-zygma-group>'));
    }

    public function test_la_hoja_va_una_sola_vez(): void
    {
        $html = $this->render('<x-zygma-group>a</x-zygma-group><x-zygma-segmented :options="[1 => \'x\']" />');

        $this->assertSame(1, substr_count($html, '.zygma-group-sm {'));
    }

    /** Lo de dentro llega intacto: el grupo no envuelve ni reordena. */
    public function test_los_hijos_llegan_tal_cual(): void
    {
        $html = $this->marcado('<x-zygma-group><button id="uno">A</button><button id="dos">B</button></x-zygma-group>');

        $this->assertStringContainsString('<button id="uno">A</button><button id="dos">B</button>', $html);
    }
}
