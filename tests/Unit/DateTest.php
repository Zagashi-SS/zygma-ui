<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Tests\TestCase;
use Illuminate\Support\Facades\Blade;

/**
 * `<x-zygma-date>` es la fecha de un formulario (DUI-62): el campo por
 * secciones del calendario en la caja de `<x-zygma-input>`, y el mes en un
 * panel que abre su botón. Teclear y elegir lo recorre la e2e del sandbox;
 * aquí, lo que el servidor le entrega.
 */
class DateTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        app()->setLocale('es');
    }

    private function render(string $blade): string
    {
        return (string) preg_replace('/<style>.*?<\/style>/s', '', Blade::render($blade));
    }

    /**
     * El id es del grupo de las secciones, que pinta el servidor: las
     * secciones las crea Alpine. El rótulo nombra el grupo y, sin un campo al
     * que apuntar su `for`, lleva a la primera sección con un clic.
     */
    public function test_el_rotulo_nombra_las_secciones_y_lleva_a_la_primera(): void
    {
        $html = $this->render('<x-zygma-date wire:model="compra" label="Fecha de compra" required />');

        $this->assertStringContainsString('<label id="zygma-date-compra-label" x-on:click="seccion(0, orden[0])?.focus()"', $html);
        $this->assertMatchesRegularExpression('/id="zygma-date-compra"\s+x-ref="campo0"\s+role="group"\s+aria-labelledby="zygma-date-compra-label"/', $html);
        $this->assertStringContainsString('<span class="sr-only">'.__('zygma-ui::input.required').'</span>', $html);
    }

    /**
     * El enlace va a la raíz de Alpine, como en el calendario; el mes sale al
     * `body` en un panel que abre el botón de la caja. El formato no se elige
     * aquí: lo sigue del que se eligió en otro calendario.
     */
    public function test_el_enlace_va_a_la_raiz_y_el_mes_a_un_panel(): void
    {
        $html = $this->render('<x-zygma-date wire:model.live="compra" min="2026-01-01" />');

        $this->assertMatchesRegularExpression('/^\s*<div\s+wire:model.live="compra"\s+x-data="[^"]*"\s+x-init="[^"]*"\s+x-id="[^"]*"\s+x-modelable="valor"/', $html);
        $this->assertStringContainsString('"field":true', $html);
        $this->assertStringContainsString('"min":"2026-01-01"', $html);
        $this->assertStringContainsString('<template x-teleport="body">', $html);
        $this->assertMatchesRegularExpression('/aria-label="Abrir el calendario"\s+x-bind:aria-expanded="abierto"/', $html);
        $this->assertStringNotContainsString('aria-label="Formato de fecha"', $html);
    }

    /**
     * La caja es la del campo de texto, y su aviso de inválido vive en la hoja
     * de este: en una página sin otro campo, la fecha la trae.
     */
    public function test_trae_la_hoja_de_la_caja(): void
    {
        $this->assertStringContainsString('.zygma-campo-invalid::after', Blade::render('<x-zygma-date x-model="f" />'));
        $this->assertSame(1, substr_count(Blade::render('<x-zygma-date x-model="f" /><x-zygma-input x-model="g" />'), '.zygma-campo-invalid::after'));
    }

    /** Ocupa su fila, como el campo de texto, salvo que `class` traiga su ancho. */
    public function test_un_ancho_en_class_gana_al_de_siempre(): void
    {
        $this->assertMatchesRegularExpression('/class="[^"]*\bw-full\b/', $this->render('<x-zygma-date x-model="f" />'));
        $this->assertDoesNotMatchRegularExpression('/class="[^"]*\bw-full\b[^"]*"\s+x-data/', $this->render('<x-zygma-date x-model="f" class="w-40" />'));
    }
}
