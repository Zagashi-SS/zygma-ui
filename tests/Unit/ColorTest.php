<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Tests\TestCase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;

/**
 * `<x-zygma-color>`. Lo que puede fallar sin que nada reviente: que el enlace
 * llegue al campo de texto —y lo escrito a medias suba sin normalizar—, y que
 * un sugerido mal escrito acabe dentro de un `style`.
 */
class ColorTest extends TestCase
{
    private function render(string $blade, array $data = []): string
    {
        return (string) preg_replace('/<(style|script)>.*?<\/\1>/s', '', Blade::render($blade, $data));
    }

    public function test_el_enlace_va_al_elemento_modelable_y_lo_demas_al_campo(): void
    {
        $html = $this->render('<x-zygma-color id="c" label="Color de la tarjeta" wire:model="form.color" name="color" />');

        $this->assertMatchesRegularExpression('/x-modelable="model"\s+wire:model="form\.color"/', $html);
        $this->assertSame(1, substr_count($html, 'wire:model'));
        $this->assertMatchesRegularExpression('/<input\s+type="text"\s+id="c"[^>]*name="color"/s', $html);
        $this->assertStringContainsString('for="c"', $html);
    }

    public function test_los_sugeridos_son_radios_con_nombre_y_solo_hexadecimales(): void
    {
        $html = $this->render('<x-zygma-color label="Color" :colors="$c" />', ['c' => [
            ['value' => '#004481', 'label' => 'BBVA'],
            '#820AD1',
            'red; background-image: url(x)',
        ]]);

        $this->assertSame(2, substr_count($html, 'type="radio"'));
        $this->assertStringContainsString('aria-label="BBVA"', $html);
        $this->assertStringContainsString('background-color: #820ad1', $html);
        $this->assertStringNotContainsString('url(x)', $html);
        $this->assertStringContainsString('role="radiogroup"', $html);
    }

    /** Con `strict` solo quedan los sugeridos: ni campo, ni selector. */
    public function test_el_estricto_no_trae_campo_ni_selector(): void
    {
        $html = $this->render('<x-zygma-color strict :colors="[\'#004481\']" />');

        $this->assertStringNotContainsString('type="text"', $html);
        $this->assertStringNotContainsString('type="color"', $html);
        $this->assertStringContainsString('type="radio"', $html);
    }

    public function test_pinta_el_error_que_lleva_el_nombre_de_su_enlace(): void
    {
        $bolsa = new ViewErrorBag;
        $bolsa->put('default', new MessageBag(['form.color' => ['El color no es válido.']]));
        View::share('errors', $bolsa);

        try {
            $html = $this->render('<x-zygma-color wire:model="form.color" />');
        } finally {
            View::share('errors', new ViewErrorBag);
        }

        $this->assertStringContainsString('El color no es válido.', $html);
        $this->assertStringContainsString('zygma-campo-invalid', $html);
        $this->assertStringContainsString('aria-invalid="true"', $html);
    }

    public function test_la_hoja_del_campo_y_el_js_entran_una_vez(): void
    {
        $html = Blade::render('<x-zygma-input /><x-zygma-color /><x-zygma-color />');

        $this->assertSame(1, substr_count($html, '.zygma-campo-caja {'));
        $this->assertSame(1, substr_count($html, 'Alpine.data('));
    }

    /**
     * El id sale del dato: uno al azar cambiaba en cada render, el morph de
     * Livewire tomaba el campo por otro y lo reemplazaba, y con `.live` se
     * perdía el foco a media escritura.
     */
    public function test_el_id_es_el_mismo_en_cada_render(): void
    {
        $this->assertStringContainsString('id="zygma-color-formcolor"', Blade::render('<x-zygma-color wire:model="form.color" />'));
        $this->assertStringContainsString('id="zygma-color-formcolor"', Blade::render('<x-zygma-color wire:model="form.color" />'));
    }

    /**
     * `:disabled="false"` llega como atributo con valor falso: preguntar si
     * existe deshabilitaba el selector nativo igual. Y con `disabled` de
     * verdad, los sugeridos tampoco pueden cambiar el dato.
     */
    public function test_disabled_se_lee_por_su_valor_y_alcanza_a_los_sugeridos(): void
    {
        $habilitado = Blade::render('<x-zygma-color :disabled="false" />');
        $deshabilitado = Blade::render('<x-zygma-color disabled :colors="[\'#004481\', \'#820ad1\']" />');

        $this->assertSame(0, preg_match_all('/<input\s+type="color"[^>]*\bdisabled\b/', $habilitado));
        $this->assertSame(1, preg_match_all('/<input\s+type="color"[^>]*\bdisabled\b/', $deshabilitado));
        $this->assertSame(2, preg_match_all('/<input\s+type="radio"[^>]*\bdisabled\b/', $deshabilitado));
    }

    /** Un ancho en `class` gana al de siempre, como en el campo y el select. */
    public function test_un_ancho_en_class_gana_al_w_full(): void
    {
        $this->assertSame(1, preg_match('/<div\s+class="([^"]*)"\s+x-data="zygmaColor"/', Blade::render('<x-zygma-color class="w-56" />'), $m));
        $this->assertSame('w-56', trim($m[1]));
    }
}
