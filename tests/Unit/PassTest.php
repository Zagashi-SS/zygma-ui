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
    private const STYLES = ['access', 'specimen', 'aurora', 'ledger', 'forge', 'mirror', 'press', 'noir', 'lanyard', 'club'];

    private function render(string $blade): string
    {
        return Blade::render($blade);
    }

    /** Lo pintado, sin el nombre accesible, que repite los datos. */
    private function pintado(string $html): string
    {
        return (string) preg_replace('/ aria-label="[^"]*"/', '', $html);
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
            $this->assertMatchesRegularExpression('/zygma-mat-(metal|chrome|glass|holo|carbon|paper|noir|linen)/', $html, $style);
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
            $expected = in_array($style, ['ledger', 'noir', 'club'], true) ? '1.586' : '0.6305';
            $this->assertStringContainsString("aspect-ratio: $expected", $this->pass($style), $style);
        }

        $this->assertStringContainsString('aspect-ratio: 1.586', $this->pass('access', 'orientation="landscape"'));
        $this->assertStringContainsString('aspect-ratio: 0.6305', $this->pass('ledger', 'orientation="portrait"'));
    }

    public function test_metal_y_cromo_montan_el_shader_y_el_resto_no(): void
    {
        foreach (['access' => 'metal', 'ledger' => 'metal', 'mirror' => 'chrome', 'club' => 'metal'] as $style => $material) {
            $this->assertStringContainsString("x-zygma-material data-material=\"$material\"", $this->pass($style), $style);
        }

        foreach (['specimen', 'aurora', 'forge', 'press', 'noir', 'lanyard'] as $style) {
            $this->assertStringNotContainsString('data-material="', $this->pass($style), $style);
        }
    }

    /**
     * Una cara sobre el material de otra: la marca al centro de mirror sobre
     * el metal de access. Un material que no existe deja el del estilo.
     */
    public function test_el_material_se_puede_cambiar_sin_cambiar_la_cara(): void
    {
        $html = Blade::render('<x-zygma-pass style="mirror" material="metal" name="Ana" />');
        $this->assertStringContainsString('zygma-pass-mirror zygma-mat-metal', $html);
        $this->assertStringContainsString('x-zygma-material data-material="metal"', $html);

        $this->assertStringContainsString('zygma-pass-mirror zygma-mat-chrome', Blade::render('<x-zygma-pass style="mirror" material="oro" name="Ana" />'));
    }

    /**
     * Mirror tiene un solo hueco arriba: el número, y sin él, desde cuándo es
     * miembro. Lo que sube no se repite al pie.
     */
    public function test_mirror_sin_numero_pone_arriba_desde_cuando_es_miembro(): void
    {
        $desde = __('zygma-ui::pass.member_since', ['year' => '2026']);

        $sinNumero = Blade::render('<x-zygma-pass style="mirror" name="Arturo" role="10 instituciones" since="2026" />');
        $this->assertStringContainsString('<span class="shrink-0 uppercase">'.$desde.'</span>', $sinNumero);
        $this->assertStringContainsString('>10 instituciones</p>', $sinNumero);

        $conNumero = Blade::render('<x-zygma-pass style="mirror" name="Arturo" role="Miembro" since="2026" id="DC-0421" />');
        $this->assertStringContainsString('<span class="shrink-0 uppercase">DC-0421</span>', $conNumero);
        $this->assertStringContainsString('>Miembro · 2026</p>', $conNumero);
        $this->assertStringNotContainsString($desde, $this->pintado($conNumero));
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
        $this->assertSame(1, substr_count($this->pintado($this->pass('noir')), 'Founding member'));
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

    /**
     * El gafete de evento (DUI-3): la ranura del cordón, el nombre de pila por
     * separado —es lo que se lee a dos metros— y la banda del rol al pie, con
     * el nivel. Va sobre lino, que es CSS sin imágenes.
     */
    public function test_el_gafete_separa_el_nombre_de_pila_y_lleva_la_banda_del_rol(): void
    {
        $html = $this->render('<x-zygma-pass style="lanyard" brand="Zygma" name="Ana Torres" role="Diseñadora" tier="Ponente" id="4821" />');

        $this->assertStringContainsString('zygma-pass-ranura', $html);
        $this->assertMatchesRegularExpression('/>\s*Ana\s*<\/p>/', $html);
        $this->assertMatchesRegularExpression('/>\s*Torres\s*<\/p>/', $html);
        $this->assertMatchesRegularExpression('/zygma-pass-banda[^>]*>.*Ponente/s', $html);
        $this->assertStringContainsString('zygma-mat-linen', $html);
    }

    /**
     * La tarjeta de socio (DUI-3): el nivel en grande y sesgado, como en las
     * tarjetas de museo, y «miembro desde» con el año.
     */
    public function test_el_socio_pone_el_nivel_en_grande_y_el_ano_de_alta(): void
    {
        $this->app->setLocale('es');
        $html = $this->render('<x-zygma-pass style="club" brand="Zygma" name="Ana Torres" tier="Oro" since="2026" id="4821" />');

        $this->assertMatchesRegularExpression('/zygma-pass-nivel[^>]*>\s*Oro/', $html);
        $this->assertStringContainsString('Miembro desde 2026', $html);
    }

    /** El lino también viste a otra cara y a la tarjeta bancaria. */
    public function test_el_lino_viste_cualquier_cara_y_la_tarjeta(): void
    {
        $this->assertStringContainsString('zygma-mat-linen', $this->pass('aurora', 'material="linen"'));
        $this->assertStringContainsString('zygma-mat-linen', Blade::render('<x-zygma-card finish="linen" />'));
    }

    /**
     * Con `role="img"` los hijos no se exponen: el nombre accesible lleva
     * todo lo que el pase pinta, también lo que dice el QR.
     */
    public function test_el_nombre_accesible_lleva_todo_lo_que_se_pinta(): void
    {
        preg_match('/role="img"\s+aria-label="([^"]*)"/', $this->pass('access'), $m);

        foreach (['Zygma', 'Keshav', 'Developer', 'Founding member', '2026', '3987 1634 951', 'https://example.test'] as $dato) {
            $this->assertStringContainsString($dato, $m[1] ?? '');
        }
    }

    public function test_el_reverso_sin_marca_no_es_una_imagen_sin_nombre(): void
    {
        $html = $this->render('<x-zygma-pass.back />');

        $this->assertStringNotContainsString('role="img"', $html);
        $this->assertStringNotContainsString('aria-label=""', $html);
    }
}
