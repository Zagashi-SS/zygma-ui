<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Tests\TestCase;
use Illuminate\Support\Facades\Blade;

/**
 * `<x-zygma-card>` se comprueba por lo que renderiza: lo que decide a partir
 * de un color y lo que muestra u oculta según los props.
 */
class CardTest extends TestCase
{
    private function render(string $blade): string
    {
        return Blade::render($blade);
    }

    public function test_muestra_el_nombre_del_banco_cuando_no_hay_logo(): void
    {
        $html = $this->render('<x-zygma-card bank="Banco Ejemplo" last4="4821" />');

        $this->assertStringContainsString('Banco Ejemplo', $html);
        $this->assertStringContainsString('•••• •••• •••• 4821', $html);
        $this->assertStringNotContainsString('<img', $html);
    }

    public function test_el_logo_sustituye_al_nombre(): void
    {
        $html = $this->render('<x-zygma-card bank="Banco Ejemplo" logo="/logo.svg" />');

        $this->assertStringContainsString('<img src="/logo.svg"', $html);
        // El nombre queda solo en la etiqueta accesible, no como texto visible.
        $this->assertSame(1, substr_count($html, 'Banco Ejemplo'));
    }

    public function test_un_color_claro_pide_texto_oscuro_y_uno_oscuro_texto_claro(): void
    {
        $this->assertStringContainsString('text-[#1c1b1a]', $this->render('<x-zygma-card color="#fde047" />'));
        $this->assertStringContainsString('text-white', $this->render('<x-zygma-card color="#1e3a8a" />'));
        $this->assertStringContainsString('text-white', $this->render('<x-zygma-card color="#fde047" tone="light" />'));
        // `#fff` se expande a `#ffffff`; sin esto la luminancia se calcula mal.
        $this->assertStringContainsString('text-[#1c1b1a]', $this->render('<x-zygma-card color="#fff" />'));
    }

    public function test_la_orientacion_cambia_la_proporcion_fisica(): void
    {
        $this->assertStringContainsString('aspect-ratio: 1.586', $this->render('<x-zygma-card />'));
        $this->assertStringContainsString('aspect-ratio: 0.6305', $this->render('<x-zygma-card orientation="portrait" />'));
    }

    public function test_titular_vencimiento_chip_y_sin_contacto_son_opcionales(): void
    {
        $completa = $this->render('<x-zygma-card holder="A. Jacome" expires="09/29" />');
        $this->assertStringContainsString('A. JACOME', strtoupper($completa));
        $this->assertStringContainsString('09/29', $completa);
        $this->assertStringContainsString('valid thru', $completa);
        // El chip (con sus dos degradados) y el icono sin contacto.
        $this->assertSame(2, substr_count($completa, '<svg'));
        $this->assertSame(2, substr_count($completa, '<linearGradient'));

        $pelada = $this->render('<x-zygma-card :chip="false" :contactless="false" />');
        $this->assertStringNotContainsString('valid thru', $pelada);
        $this->assertStringNotContainsString('<svg', $pelada);
    }

    public function test_la_mate_no_carga_texturas_y_un_acabado_si(): void
    {
        $mate = $this->render('<x-zygma-card />');
        $this->assertStringNotContainsString('<script', $mate);
        $this->assertStringNotContainsString('zygma-mat-', $mate);

        $metal = $this->render('<x-zygma-card finish="metal" />');
        $this->assertStringContainsString('zygma-mat-metal', $metal);
        $this->assertStringContainsString('x-zygma-material data-material="metal"', $metal);
        $this->assertStringContainsString('<script>', $metal);

        $carbon = $this->render('<x-zygma-card finish="carbon" />');
        $this->assertStringContainsString('zygma-mat-carbon', $carbon);
        $this->assertStringNotContainsString('data-material="', $carbon);

        // Un acabado desconocido es mate.
        $this->assertStringNotContainsString('zygma-mat-', $this->render('<x-zygma-card finish="oro" />'));
    }

    // `:last4="null"` no vale: @props rellena un null con el valor por defecto.
    public function test_sin_last4_no_hay_linea_de_numero(): void
    {
        $this->assertStringNotContainsString('••••', $this->render('<x-zygma-card last4="" />'));
    }

    public function test_la_tipografia_se_puede_temizar(): void
    {
        $this->assertStringContainsString('font-family: Outfit, sans-serif;', $this->render('<x-zygma-card font="Outfit, sans-serif" />'));
    }
}
