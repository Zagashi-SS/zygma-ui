<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit\Support;

use Zygma\Ui\Support\Highlighter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * El resaltador nunca pierde texto: quitar las etiquetas debe devolver el
 * fuente tal cual, sea cual sea el lenguaje. Y cada lenguaje reconoce lo que
 * más se lee en una lección.
 */
class HighlighterTest extends TestCase
{
    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function fuentes(): array
    {
        return [
            'php' => ['php', "<?php\nfinal class A { public function b(): int { return strlen('x') + 1; } } // fin"],
            'fragmento php' => ['php', '$user = User::query()->find($id);'],
            'javascript' => ['js', 'const x = `a ${b}`; // c'."\nfetch('/api').then(r => r.json());"],
            'bash' => ['bash', "# instala\ncomposer require --dev phpunit/phpunit && echo ".'"$HOME"'],
            'sql' => ['sql', "SELECT id, name FROM users WHERE email = 'a''b' -- nota"],
            'css' => ['css', '.a:hover { color: var(--ui-content); margin: 1.5rem; } /* x */'],
            'json' => ['json', '{"name": "x", "n": 1.5e3, "ok": true}'],
            'yaml' => ['yaml', "name: ci\non: [push] # disparo"],
            'marcado' => ['blade', '<x-card :title="$t">{{ $body }} @if($x) <!-- c --> @endif</x-card>'],
            'desconocido' => ['cobol', 'MOVE A TO B.'],
        ];
    }

    #[DataProvider('fuentes')]
    public function test_quitar_las_etiquetas_devuelve_el_fuente_intacto(string $lenguaje, string $fuente): void
    {
        $this->assertSame($fuente, html_entity_decode(strip_tags(Highlighter::highlight($fuente, $lenguaje)), ENT_QUOTES));
    }

    public function test_php_sin_etiqueta_no_la_inventa(): void
    {
        $this->assertStringNotContainsString('&lt;?php', Highlighter::highlight('echo 1;', 'php'));
    }

    public function test_cada_lenguaje_reconoce_sus_piezas(): void
    {
        $this->assertStringContainsString('<span class="zygma-code-t-function">strlen</span>', Highlighter::highlight("<?php strlen('x');", 'php'));
        $this->assertStringContainsString('<span class="zygma-code-t-type">User</span>', Highlighter::highlight('User::find(1);', 'php'));
        $this->assertStringContainsString('<span class="zygma-code-t-comment"># instala</span>', Highlighter::highlight('# instala', 'sh'));
        $this->assertStringContainsString('<span class="zygma-code-t-keyword">SELECT</span>', Highlighter::highlight('SELECT 1', 'sql'));
        $this->assertStringContainsString('<span class="zygma-code-t-type">&quot;name&quot;</span>', Highlighter::highlight('{"name": 1}', 'json'));
        $this->assertStringContainsString('<span class="zygma-code-t-string">`a`</span>', Highlighter::highlight('const x = `a`;', 'ts'));
    }

    public function test_una_palabra_reservada_dentro_de_una_cadena_sigue_siendo_cadena(): void
    {
        $this->assertStringContainsString('<span class="zygma-code-t-string">&#039;return me&#039;</span>', Highlighter::highlight("const a = 'return me';", 'js'));
    }

    public function test_el_rotulo_conserva_el_alias_escrito(): void
    {
        $this->assertSame('TypeScript', Highlighter::label('ts'));
        $this->assertSame('Astro', Highlighter::label('astro'));
        $this->assertSame('Text', Highlighter::label(null));
    }
}
