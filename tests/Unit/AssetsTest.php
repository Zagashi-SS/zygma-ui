<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Assets;
use Zygma\Ui\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * `Assets::withoutComments()` quita los comentarios de lo que se inyecta.
 *
 * Lo que vigila esta prueba no es el ahorro —eso se mide una vez— sino lo que
 * pasa cuando una barra no abre un comentario: dentro de `url()`, dentro de
 * una cadena, dentro de una expresión regular. Cortar ahí parte el archivo, y
 * un archivo partido no falla en el servidor: falla en el navegador de quien
 * lo reciba.
 */
class AssetsTest extends TestCase
{
    public function test_quita_los_comentarios_de_bloque_del_css(): void
    {
        $css = ".a { color: red; }\n/* una explicación larga */\n.b { color: blue; }";

        $limpio = Assets::withoutComments($css, 'css');

        $this->assertStringNotContainsString('explicación', $limpio);
        $this->assertStringContainsString('.a { color: red; }', $limpio);
        $this->assertStringContainsString('.b { color: blue; }', $limpio);
    }

    public function test_quita_las_dos_formas_de_comentario_del_js(): void
    {
        $js = "// una nota\nconst a = 1;\n/* otra nota */\nconst b = 2;";

        $limpio = Assets::withoutComments($js, 'js');

        $this->assertStringNotContainsString('nota', $limpio);
        $this->assertStringContainsString('const a = 1;', $limpio);
        $this->assertStringContainsString('const b = 2;', $limpio);
    }

    /**
     * En CSS `//` no abre nada. Tratarlo como comentario se comería media
     * declaración cada vez que aparece una URL.
     *
     * @return array<string, array{string, string}>
     */
    public static function cssQueNoSeToca(): array
    {
        return [
            'una url con dos barras' => ['.a { background: url(https://ejemplo.test/f.png); }', 'https://ejemplo.test/f.png'],
            'un data uri con un asterisco' => ['.a { background: url("data:image/svg+xml,%3Csvg/*%3E"); }', '/*%3E'],
            'una comilla con barras' => ['.a::after { content: "// no es un comentario"; }', '// no es un comentario'],
            'un content con un cierre' => ['.a::after { content: "*/"; }', '"*/"'],
        ];
    }

    #[DataProvider('cssQueNoSeToca')]
    public function test_el_css_que_parece_comentario_y_no_lo_es_se_queda(string $css, string $esperado): void
    {
        $this->assertStringContainsString($esperado, Assets::withoutComments($css, 'css'));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function jsQueNoSeToca(): array
    {
        return [
            'una url en una cadena' => ["const u = 'https://ejemplo.test/x';", 'https://ejemplo.test/x'],
            'una plantilla con barras' => ['const u = `https://ejemplo.test/${id}`;', 'https://ejemplo.test/'],
            'una expresion regular con un asterisco' => ['const r = /\\/\\*/g; const b = 2;', 'const b = 2;'],
            'una clase de caracteres con una barra' => ['const r = /[/*]/; const b = 2;', 'const b = 2;'],
            'una cadena con un cierre de bloque' => ["const s = '*/';", "'*/'"],
            'una division no es una expresion regular' => ['const x = a / b; const c = 3;', 'const c = 3;'],
        ];
    }

    #[DataProvider('jsQueNoSeToca')]
    public function test_el_js_que_parece_comentario_y_no_lo_es_se_queda(string $js, string $esperado): void
    {
        $this->assertStringContainsString($esperado, Assets::withoutComments($js, 'js'));
    }

    /**
     * El cinturón: si el recorrido se comiera código, el resultado queda
     * desbalanceado y se devuelve el original. Pesa más y enseña los
     * comentarios, que es infinitamente mejor que servir un archivo partido.
     *
     * No lo atrapa todo —lo que se coma podría estar balanceado por dentro—,
     * pero sí los casos en los que se pierde código de verdad, que son los que
     * dejan la página sin estilos o sin JavaScript.
     */
    public function test_ante_la_duda_devuelve_el_original(): void
    {
        // Un bloque sin cerrar se lleva por delante el cierre de la llave.
        $js = "const a = { x: 1,\n/* se olvidaron de cerrar\ny: 2 };\nconst b = 3;";

        $this->assertSame($js, Assets::withoutComments($js, 'js'));
    }

    /**
     * Y lo que de verdad importa: los archivos del paquete, todos, siguen
     * balanceados después de pasar por aquí.
     *
     * @return array<string, array{string}>
     */
    public static function assetsDelPaquete(): array
    {
        $casos = [];

        foreach (glob(__DIR__.'/../../resources/{css,js}/*.{css,js}', GLOB_BRACE) ?: [] as $ruta) {
            if (str_contains($ruta, 'dagre')) {
                continue;
            }

            $casos[basename($ruta)] = [$ruta];
        }

        return $casos;
    }

    #[DataProvider('assetsDelPaquete')]
    public function test_cada_asset_del_paquete_sobrevive_al_recorte(string $ruta): void
    {
        $source = (string) file_get_contents($ruta);
        $limpio = Assets::withoutComments($source, str_ends_with($ruta, '.js') ? 'js' : 'css');

        $this->assertNotSame(
            $source,
            $limpio,
            basename($ruta).' no perdió nada: o no tiene comentarios, o saltó la salvaguarda'
        );

        foreach ([['{', '}'], ['(', ')'], ['[', ']']] as [$abre, $cierra]) {
            $this->assertSame(
                substr_count($limpio, $abre),
                substr_count($limpio, $cierra),
                basename($ruta)." quedó con $abre y $cierra desparejados"
            );
        }

        $this->assertStringNotContainsString('/*', $limpio, basename($ruta).' conserva un comentario de bloque');
    }
}
