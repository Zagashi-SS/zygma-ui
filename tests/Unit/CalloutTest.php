<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Support\CalloutExtension;
use Zygma\Ui\Tests\TestCase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Str;

/**
 * `<x-zygma-callout>` es marcado, una hoja y una extensión de markdown, así que
 * se vigila lo que se rompe en silencio: el tono, el título por defecto, que
 * la marca no se repita en el cuerpo y que una cita normal siga siéndolo.
 */
class CalloutTest extends TestCase
{
    private function markdown(string $texto): string
    {
        return (string) Str::of($texto)->markdown(['html_input' => 'escape'], [new CalloutExtension]);
    }

    public function test_el_tono_pone_su_clase_y_su_titulo_por_defecto(): void
    {
        $html = Blade::render('<x-zygma-callout tone="warning">Ojo con did.</x-zygma-callout>');

        $this->assertStringContainsString('zygma-callout zygma-callout-warning', $html);
        $this->assertStringContainsString('<p class="zygma-callout-titulo">Warning</p>', $html);
        $this->assertStringContainsString('Ojo con did.', $html);
    }

    public function test_un_tono_desconocido_cae_en_nota(): void
    {
        $this->assertStringContainsString('zygma-callout-note', Blade::render('<x-zygma-callout tone="otro">x</x-zygma-callout>'));
    }

    public function test_un_markdown_convierte_la_cita_marcada_con_su_titulo(): void
    {
        $html = $this->markdown("> [!TIP] Cuándo usar cada una\n> Una frase con **énfasis**.");

        $this->assertStringContainsString('zygma-callout-tip', $html);
        $this->assertStringContainsString('<p class="zygma-callout-titulo">Cuándo usar cada una</p>', $html);
        $this->assertStringContainsString('Una frase con <strong>énfasis</strong>.', $html);
        $this->assertStringNotContainsString('[!TIP]', $html);
    }

    public function test_la_marca_sola_en_su_linea_deja_el_titulo_del_tono(): void
    {
        $html = $this->markdown("> [!IMPORTANT]\n> La regla del tema.");

        $this->assertStringContainsString('<p class="zygma-callout-titulo">Important</p>', $html);
        $this->assertStringContainsString('La regla del tema.', $html);
    }

    public function test_una_cita_sin_marca_sigue_siendo_cita(): void
    {
        $html = $this->markdown('> Una cita normal.');

        $this->assertStringContainsString('<blockquote>', $html);
        $this->assertStringNotContainsString('zygma-callout', $html);
    }

    public function test_la_hoja_viaja_una_sola_vez(): void
    {
        $html = Blade::render('<x-zygma-callout>a</x-zygma-callout><x-zygma-callout>b</x-zygma-callout>');

        $this->assertSame(1, substr_count($html, '.zygma-callout-titulo'));
    }
}
