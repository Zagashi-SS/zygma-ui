<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Tests\TestCase;
use Illuminate\Support\Facades\Blade;

/**
 * `<x-zygma-palette>` y su disparador se comprueban por lo que renderizan. La
 * búsqueda, el teclado y la respuesta de la IA los mira la e2e del sandbox;
 * aquí, lo que decide el servidor y puede fallar sin que nada reviente: qué
 * le llega al navegador, cómo se nombra cada pieza y que el texto del modelo
 * nunca se pinte como HTML.
 */
class PaletteTest extends TestCase
{
    /** El marcado, sin la hoja ni el motor: sus clases y sus textos también están ahí. */
    private function render(string $blade): string
    {
        return (string) preg_replace('/<(style|script)>.*?<\/\1>/s', '', Blade::render($blade));
    }

    /** @return array<string, mixed> Lo que la vista deja para el JS. */
    private function config(string $html): array
    {
        preg_match('/<script type="application\/json" data-zygma-palette>(.*?)<\/script>/s', $html, $m);

        return json_decode($m[1] ?? 'null', true, flags: JSON_THROW_ON_ERROR);
    }

    /**
     * Un `dialog` nativo con nombre, y un campo que es un combobox cuya lista
     * es el listbox de la paleta: el foco no sale del campo.
     */
    public function test_es_un_dialogo_con_un_combobox_que_controla_la_lista(): void
    {
        $html = $this->render('<x-zygma-palette index="/buscar/indice" />');

        $this->assertMatchesRegularExpression('/<dialog[^>]*class="zygma-palette"[^>]*aria-label="'.preg_quote(__('zygma-ui::palette.title'), '/').'"/', $html);
        $this->assertStringContainsString('role="combobox"', $html);
        $this->assertStringContainsString('aria-controls="zygma-palette-list"', $html);
        $this->assertMatchesRegularExpression('/id="zygma-palette-list"\s+role="listbox"/', $html);
        $this->assertStringContainsString('closedby="any"', $html);
    }

    /** Las URL viajan en el JSON, con los rótulos que pinta el navegador. */
    public function test_las_urls_y_los_rotulos_viajan_en_el_json(): void
    {
        $config = $this->config($this->render('<x-zygma-palette index="/i" text="/t" ask="/a" :min="3" storage="docs" />'));

        $this->assertSame(['/i', '/t', '/a', 3, 'docs'], [$config['index'], $config['text'], $config['ask'], $config['min'], $config['storage']]);
        $this->assertSame(__('zygma-ui::palette.groups.recent'), $config['t']['group_recent']);
        $this->assertSame(__('zygma-ui::palette.announce.answer'), $config['t']['announce_answer']);
        $this->assertArrayHasKey('zygma:sparkles', $config['icons']);
    }

    /** Sin `ask` la paleta no sabe de IA: el JS no pinta la fila. */
    public function test_sin_ask_no_hay_ia(): void
    {
        $config = $this->config($this->render('<x-zygma-palette index="/i" />'));

        $this->assertNull($config['ask']);
        $this->assertNull($config['text']);
    }

    /**
     * Las insignias las pinta el distintivo del paquete, una plantilla por
     * clave, porque las filas nacen en el navegador.
     */
    public function test_cada_insignia_es_una_plantilla_con_el_distintivo(): void
    {
        $html = Blade::render('<x-zygma-palette index="/i" :badges="[\'manual\' => \'Manual\', \'probada\' => [\'label\' => \'Probada\', \'tone\' => \'info\']]" />');

        $this->assertMatchesRegularExpression('/<template data-zygma-palette-badge="manual"><span[^>]*border-line[^>]*>.*?>Manual<.*?<\/template>/s', $html);
        $this->assertMatchesRegularExpression('/<template data-zygma-palette-badge="probada"><span[^>]*text-info[^>]*>.*?>Probada<.*?<\/template>/s', $html);
    }

    /**
     * La respuesta de la IA se pinta como texto. Un `x-html` ahí dejaría al
     * modelo escribir marcado en la página.
     */
    public function test_el_texto_del_modelo_nunca_se_pinta_como_html(): void
    {
        $html = $this->render('<x-zygma-palette index="/i" ask="/a" />');

        preg_match('/<div class="zygma-palette-answer".*?<div class="zygma-palette-foot"/s', $html, $m);

        $this->assertNotEmpty($m);
        $this->assertStringNotContainsString('x-html="s.', $m[0]);
        $this->assertStringNotContainsString('x-html="answer', $m[0]);
        $this->assertStringContainsString('x-text="s.text"', $m[0]);
    }

    /** El disparador abre la paleta por evento y dice con qué teclas. */
    public function test_el_disparador_abre_por_evento_y_dice_sus_teclas(): void
    {
        $html = $this->render('<x-zygma-palette-trigger />');

        $this->assertStringContainsString('aria-haspopup="dialog"', $html);
        $this->assertStringContainsString('aria-keyshortcuts="Control+K Meta+K /"', $html);
        $this->assertStringContainsString("\$dispatch('zygma-palette-open')", $html);
        $this->assertStringNotContainsString('zygma-palette-trigger-lg', $html);
        $this->assertStringContainsString('zygma-palette-trigger-lg', $this->render('<x-zygma-palette-trigger size="lg" />'));
    }

    /** La hoja va una vez aunque haya disparador y paleta en la página. */
    public function test_la_hoja_va_una_sola_vez(): void
    {
        $html = Blade::render('<x-zygma-palette-trigger /><x-zygma-palette-trigger size="lg" /><x-zygma-palette index="/i" />');

        $this->assertSame(1, substr_count($html, '@keyframes zygma-palette-in'));
        $this->assertSame(1, substr_count($html, 'Alpine.data("zygmaPalette"'));
    }
}
