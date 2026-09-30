<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Tests\TestCase;
use Illuminate\Support\Facades\Blade;

/**
 * `<x-zygma-pass>`: cada estilo muestra a la persona, su número y su QR; lo
 * demás es lo que decide el componente a partir del estilo.
 */
class PassTest extends TestCase
{
    private const STYLES = ['access', 'specimen', 'aurora', 'ledger', 'forge', 'mirror', 'press', 'noir'];

    private function render(string $blade): string
    {
        return Blade::render($blade);
    }

    private function pass(string $style, string $extra = ''): string
    {
        return $this->render("<x-zygma-pass style=\"$style\" brand=\"Zygma\" name=\"Keshav\" role=\"Developer\" tier=\"Founding member\" since=\"2026\" id=\"3987 1634 951\" qr=\"https://example.test\" $extra />");
    }

    public function test_todos_los_estilos_muestran_persona_numero_y_qr(): void
    {
        foreach (self::STYLES as $style) {
            $html = $this->pass($style);

            $this->assertStringContainsString("zygma-pass-$style", $html, $style);
            $this->assertMatchesRegularExpression('/zygma-mat-(metal|chrome|glass|holo|carbon|paper|noir)/', $html, $style);
            $this->assertStringContainsString('Keshav', $html, $style);
            $this->assertStringContainsString('3987 1634 951', $html, $style);
            // El QR va inline, sin fondo y en el color del texto.
            $this->assertStringContainsString('width="100%" height="100%" fill="currentColor"', $html, $style);
            $this->assertStringNotContainsString('fill="#ffffff"', $html, $style);
        }
    }

    public function test_un_estilo_desconocido_cae_en_access(): void
    {
        $this->assertStringContainsString('zygma-pass-access', $this->pass('holo'));
    }

    public function test_cada_estilo_nace_en_su_orientacion_y_se_puede_forzar(): void
    {
        foreach (self::STYLES as $style) {
            $expected = in_array($style, ['ledger', 'noir'], true) ? '1.586' : '0.6305';
            $this->assertStringContainsString("aspect-ratio: $expected", $this->pass($style), $style);
        }

        $this->assertStringContainsString('aspect-ratio: 1.586', $this->pass('access', 'orientation="landscape"'));
        $this->assertStringContainsString('aspect-ratio: 0.6305', $this->pass('ledger', 'orientation="portrait"'));
    }

    public function test_metal_y_cromo_montan_el_shader_y_el_resto_no(): void
    {
        foreach (['access' => 'metal', 'ledger' => 'metal', 'mirror' => 'chrome'] as $style => $material) {
            $this->assertStringContainsString("x-zygma-material data-material=\"$material\"", $this->pass($style), $style);
        }

        foreach (['specimen', 'aurora', 'forge', 'press', 'noir'] as $style) {
            $this->assertStringNotContainsString('data-material="', $this->pass($style), $style);
        }
    }

    public function test_texturas_y_shader_van_una_sola_vez_por_pagina(): void
    {
        $html = $this->render('<x-zygma-pass style="access" /><x-zygma-pass style="noir" />');

        $this->assertSame(1, substr_count($html, 'window.__zygmaCardMaterial = true'));
        $this->assertSame(1, substr_count($html, '<style>'));
    }

    public function test_specimen_lleva_banda_mrz_y_monograma_o_foto(): void
    {
        $sinFoto = $this->pass('specimen');
        $this->assertStringContainsString('P&lt;ZYGMA&lt;&lt;KESHAV&lt;', $sinFoto);
        $this->assertStringContainsString('39871634951&lt;DEVELOPE&lt;2026', $sinFoto);
        $this->assertStringContainsString('>KE<', $sinFoto);

        $conFoto = $this->pass('specimen', 'photo="/keshav.jpg"');
        $this->assertStringContainsString('<img src="/keshav.jpg"', $conFoto);
        $this->assertStringNotContainsString('>KE<', $conFoto);
    }

    public function test_press_estampa_el_monograma(): void
    {
        $this->assertStringContainsString('>KE</p>', $this->pass('press'));
        $this->assertStringContainsString('>AJ</p>', $this->render('<x-zygma-pass style="press" name="A. Jacome" />'));
    }

    public function test_el_rotulo_tiene_un_valor_por_estilo_y_se_puede_cambiar(): void
    {
        $this->assertStringContainsString('Access card', $this->pass('access'));
        $this->assertStringContainsString('Member pass', $this->pass('ledger'));
        $this->assertStringContainsString('VIP 2026', $this->pass('access', 'caption="VIP 2026"'));
        $this->assertStringNotContainsString('Access card', $this->pass('access', 'caption="VIP 2026"'));
        // Noir no tiene rótulo propio: arriba a la derecha va el nivel.
        $this->assertSame(1, substr_count($this->pass('noir'), 'Founding member'));
    }

    public function test_forge_y_mirror_muestran_el_emisor_o_la_marca(): void
    {
        $this->assertStringContainsString('zygma.app', $this->pass('forge', 'issuer="zygma.app"'));
        $this->assertStringContainsString('>Zygma<', $this->pass('mirror'));
    }

    public function test_sin_qr_no_hay_svg_de_qr(): void
    {
        $html = $this->render('<x-zygma-pass style="aurora" name="Keshav" />');

        $this->assertStringNotContainsString('fill="currentColor"', $html);
    }
}
