<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Support\CodeExtension;
use Zygma\Ui\Tests\TestCase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Str;

/**
 * `<x-zygma-code>` es marcado y color puesto en el servidor, así que se vigila
 * lo que se rompe en silencio: que el fuente llegue escapado, que la cabecera
 * diga el lenguaje, que la hoja viaje una sola vez y que un markdown lo use.
 */
class CodeTest extends TestCase
{
    private function marcado(string $html): string
    {
        return (string) preg_replace('/<style>.*?<\/style>/s', '', $html);
    }

    public function test_la_cabecera_dice_el_lenguaje_y_el_fuente_sale_coloreado(): void
    {
        $html = $this->marcado(Blade::render('<x-zygma-code lang="php" :code="$code" />', ['code' => 'return $user;']));

        $this->assertStringContainsString('<span class="zygma-code-lang">PHP</span>', $html);
        $this->assertStringContainsString('<span class="zygma-code-t-keyword">return</span>', $html);
        $this->assertStringContainsString('<span class="zygma-code-t-variable">$user</span>', $html);
    }

    public function test_el_fuente_se_escapa_y_no_se_compila(): void
    {
        $html = $this->marcado(Blade::render('<x-zygma-code lang="blade" :code="$code" />', ['code' => '<script>alert(1)</script> {{ $x }}']));

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('{{ $x }}', html_entity_decode(strip_tags($html)));
    }

    public function test_la_hoja_viaja_una_sola_vez(): void
    {
        $html = Blade::render('<x-zygma-code :code="$a" /><x-zygma-code :code="$b" />', ['a' => 'uno', 'b' => 'dos']);

        $this->assertSame(1, substr_count($html, '.zygma-code-head'));
    }

    public function test_un_markdown_pinta_sus_bloques_con_el_componente(): void
    {
        $markdown = "Antes\n\n```bash\nphp artisan migrate\n```\n\n    sangrado\n";

        $html = (string) Str::of($markdown)->markdown(['html_input' => 'escape'], [new CodeExtension]);

        $this->assertSame(2, substr_count($html, 'class="zygma-code"'));
        $this->assertStringContainsString('<span class="zygma-code-lang">Bash</span>', $html);
        $this->assertStringContainsString('<span class="zygma-code-lang">Text</span>', $html);
    }
}
