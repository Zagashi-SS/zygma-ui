<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Tests\TestCase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;

/**
 * Lo que un componente imprime con datos del consumidor (DUI-2). Una librería
 * no decide la autorización, pero sí cómo se pinta lo que le llega, y cada
 * fallo aquí lo hereda toda aplicación que la use. Por eso lo seguro es el
 * defecto: quien quiere HTML crudo lo pide con un `Htmlable`.
 */
class SuperficieDeSeguridadTest extends TestCase
{
    private const ATAQUE = '<img src=x onerror=alert(1)>';

    private const CSS_DE_MAS = 'red; background-image: url(https://fuera.test/rastro)';

    private function render(string $blade, array $data = []): string
    {
        return (string) preg_replace('/<(style|script)\b[^>]*>.*?<\/\1>/s', '', Blade::render($blade, $data));
    }

    /**
     * Un icono en texto se escapa, como `{{ }}`; uno `Htmlable` —lo que
     * devuelve `svg()`— pasa tal cual. Antes los dos pasaban, así que un
     * texto del usuario usado como icono era un XSS.
     */
    public function test_un_icono_en_texto_se_escapa_y_uno_htmlable_no(): void
    {
        foreach ([
            '<x-zygma-avatar label="A" :icon="$i" />',
            '<x-zygma-segmented name="v" :options="[[\'value\' => \'a\', \'label\' => \'A\', \'icon\' => $i]]" />',
        ] as $blade) {
            $html = $this->render($blade, ['i' => self::ATAQUE]);
            $this->assertStringNotContainsString('<img src=x', $html, $blade);
            $this->assertStringContainsString(e(self::ATAQUE), $html, $blade);

            $this->assertStringContainsString('<svg id="mio"></svg>', $this->render($blade, ['i' => new HtmlString('<svg id="mio"></svg>')]), $blade);
        }
    }

    /**
     * Un color se imprime dentro de un `style`, donde `{{ }}` escapa el HTML
     * pero no el CSS: un `;` añadía otra declaración y un `url()` pedía una
     * imagen a otro origen. Un color de verdad sigue llegando.
     */
    public function test_un_color_con_css_de_mas_se_descarta(): void
    {
        $vistas = [
            '<x-zygma-avatar label="A" :color="$c" />',
            '<x-zygma-card :color="$c" />',
            '<x-zygma-card.back :color="$c" />',
            '<x-zygma-pass name="A" :color="$c" />',
            '<x-zygma-pass.back :color="$c" />',
            '<x-zygma-orbit :items="[[\'label\' => \'A\', \'color\' => $c]]" />',
            // DUI-67: los dos que quedaban fuera.
            '<x-zygma-panel glow :tint="$c" />',
            '<x-zygma-sheet :color="$c" />',
        ];

        foreach ($vistas as $blade) {
            $this->assertStringNotContainsString('fuera.test', $this->render($blade, ['c' => self::CSS_DE_MAS]), $blade);
            $this->assertStringContainsString('#004481', $this->render($blade, ['c' => '#004481']), $blade);
        }

        $this->assertStringContainsString('var(--ui-primary-500)', $this->render($vistas[0], ['c' => 'var(--ui-primary-500)']));
    }

    /**
     * En el navegador, el color de una opción va como objeto: Alpine lo
     * asigna con `style.setProperty`, que descarta un valor que no es un
     * color. Concatenado en el atributo, `; …` añadía declaraciones.
     */
    public function test_el_color_de_una_opcion_no_se_concatena_en_el_style(): void
    {
        foreach (['<x-zygma-select :options="[]" />', '<x-zygma-combobox :options="[]" />'] as $blade) {
            $html = $this->render($blade);
            $this->assertStringNotContainsString("'background-color: ' +", $html, $blade);
            $this->assertStringContainsString('backgroundColor:', $html, $blade);
        }
    }

    /**
     * Un enlace con `javascript:` se ejecuta al pulsarlo, y escapar el HTML no
     * lo impide. Los navegadores ignoran tabuladores, saltos y mayúsculas en
     * el esquema, así que el filtro también.
     */
    public function test_un_enlace_javascript_no_llega_al_href(): void
    {
        $vistas = [
            '<x-zygma-btn :href="$h">Ir</x-zygma-btn>',
            '<x-zygma-nav><x-slot:bar><x-zygma-nav.link :href="$h">Ir</x-zygma-nav.link></x-slot:bar></x-zygma-nav>',
            '<x-zygma-segmented :options="[[\'value\' => \'a\', \'label\' => \'A\', \'href\' => $h]]" />',
            '<x-zygma-tree :items="[[\'label\' => \'A\', \'href\' => $h]]" label="Árbol" />',
        ];

        foreach ($vistas as $blade) {
            foreach (['javascript:alert(1)', " JaVa\tScRiPt:alert(1)", 'data:text/html,<b>x</b>', 'vbscript:msgbox(1)'] as $malo) {
                $html = $this->render($blade, ['h' => $malo]);
                $this->assertDoesNotMatchRegularExpression('/href="[^"]*(script|data):/i', $html, "$blade con $malo");
            }

            foreach (['/informe?r=mes', 'https://zygma.test/a', 'mailto:hola@zygma.test', '#arriba'] as $bueno) {
                $this->assertStringContainsString('href="'.e($bueno).'"', $this->render($blade, ['h' => $bueno]), "$blade con $bueno");
            }
        }
    }
}
