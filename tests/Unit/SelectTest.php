<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Tests\TestCase;
use Illuminate\Support\Facades\Blade;

/**
 * `<x-zygma-select>` se comprueba por lo que renderiza: cómo aplana el
 * catálogo, qué papel ARIA declara y qué no deja escapar sin escapar.
 */
class SelectTest extends TestCase
{
    private function render(string $blade, array $data = []): string
    {
        return Blade::render($blade, $data);
    }

    /**
     * El catálogo ya aplanado, tal como lo recibe Alpine. Se lee decodificando
     * y no buscando una subcadena: `@js()` decide cómo escapa —hoy
     * `JSON.parse('…')` con las comillas en `"`— y eso es suyo, no del
     * componente. Lo que aquí se prueba es la forma de la lista.
     *
     * @return array<int, array{value: string, label: string, group: string|null}>
     */
    private function optionsOf(string $html): array
    {
        $this->assertSame(1, preg_match("/options: JSON\.parse\('(.*?)'\),/s", $html, $m));

        // Dos pasadas: la primera deshace el escapado del literal de JS
        // (`"` y compañía), la segunda lee el JSON que queda debajo.
        $json = json_decode('"'.$m[1].'"', flags: JSON_THROW_ON_ERROR);

        return json_decode($json, associative: true, flags: JSON_THROW_ON_ERROR);
    }

    public function test_declara_el_combobox_y_su_lista(): void
    {
        $html = $this->render('<x-zygma-select label="Banco" />');

        $this->assertStringContainsString('role="combobox"', $html);
        $this->assertStringContainsString('role="listbox"', $html);
        $this->assertStringContainsString('aria-haspopup="listbox"', $html);
        $this->assertStringContainsString('Banco', $html);
    }

    /**
     * El `for` de la etiqueta y el `id` del botón tienen que ser el mismo, o
     * pulsar la etiqueta no abre nada. Dos selects en la misma página no
     * pueden compartirlo.
     */
    public function test_cada_campo_recibe_un_identificador_propio(): void
    {
        preg_match_all('/id="([^"]+)-btn"/', $this->render('<x-zygma-select label="A" /><x-zygma-select label="B" />'), $m);

        $this->assertCount(2, $m[1]);
        $this->assertNotSame($m[1][0], $m[1][1]);

        $html = $this->render('<x-zygma-select id="banco" label="Banco" />');
        $this->assertStringContainsString('for="banco-btn"', $html);
        $this->assertStringContainsString('id="banco-btn"', $html);
        $this->assertStringContainsString('aria-controls="banco-list"', $html);
    }

    /**
     * Las opciones se aplanan en PHP y cada hija se queda con el rótulo de su
     * grupo: la lista plana es la que recorre el teclado.
     */
    public function test_aplana_los_grupos_y_guarda_a_que_grupo_pertenece_cada_opcion(): void
    {
        $html = $this->render('<x-zygma-select :options="$options" />', [
            'options' => [
                ['label' => 'América', 'options' => [
                    ['value' => 'mx', 'label' => 'México'],
                    ['value' => 'ar', 'label' => 'Argentina'],
                ]],
                ['value' => 'es', 'label' => 'España'],
            ],
        ]);

        $this->assertSame([
            ['value' => 'mx', 'label' => 'México', 'group' => 'América'],
            ['value' => 'ar', 'label' => 'Argentina', 'group' => 'América'],
            // La suelta conserva su sitio en la misma lista, sin grupo.
            ['value' => 'es', 'label' => 'España', 'group' => null],
        ], $this->optionsOf($html));
    }

    /**
     * Un rótulo es texto de la aplicación y llega al DOM: si se imprimiera sin
     * escapar, cada consumidor del paquete heredaría el XSS (DUI-2).
     */
    public function test_escapa_lo_que_le_pasan(): void
    {
        $html = $this->render('<x-zygma-select :label="$label" :options="$options" />', [
            'label' => '<script>alert(1)</script>',
            'options' => [['value' => 'x', 'label' => '"><img onerror=alert(1)>']],
        ]);

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringNotContainsString('<img onerror', $html);
    }

    public function test_el_asterisco_de_obligatorio_no_se_lee_dos_veces(): void
    {
        $html = $this->render('<x-zygma-select label="Banco" required />');

        // El asterisco es decorativo; quien informa es el rótulo de al lado,
        // que además se traduce —un lector que anuncia «asterisco» no informa.
        $this->assertStringContainsString('aria-hidden="true">*', $html);
        $this->assertStringContainsString('sr-only">(required)', $html);

        $this->app->setLocale('es');
        $this->assertStringContainsString('sr-only">(obligatorio)', $this->render('<x-zygma-select label="Banco" required />'));
    }

    public function test_el_multiple_llega_al_componente_de_alpine(): void
    {
        $this->assertStringContainsString('multiple: true', $this->render('<x-zygma-select multiple />'));
        $this->assertStringContainsString('searchable: true', $this->render('<x-zygma-select searchable />'));
        $this->assertStringContainsString('x-ref="search"', $this->render('<x-zygma-select searchable />'));
        $this->assertStringNotContainsString('x-ref="search"', $this->render('<x-zygma-select />'));
    }

    /**
     * El CSS y el JS viajan con el componente, inyectados una sola vez por
     * página: ninguna aplicación que instale el paquete toca su Vite.
     */
    public function test_inyecta_su_css_y_su_js_una_sola_vez(): void
    {
        $html = $this->render('<x-zygma-select /><x-zygma-select />');

        $this->assertSame(1, substr_count($html, '.zygma-select-field'));
        $this->assertSame(1, substr_count($html, 'Alpine.data('));
        $this->assertSame(2, substr_count($html, 'role="combobox"'));
    }

    /**
     * El paquete no trae paleta: sus clases se apoyan en los tokens `--ui-*`
     * de la aplicación. Si alguna vuelve a llevar un color escrito a mano, la
     * extracción deja de ser portable (DUI-1).
     */
    public function test_su_css_toma_el_color_de_los_tokens_de_la_aplicacion(): void
    {
        $css = app('zygma-ui.select-styles');

        foreach (['--ui-panel-grad-amber', '--ui-option-active', '--ui-primary-500', '--ui-danger'] as $token) {
            $this->assertStringContainsString($token, $css);
        }
    }
}
