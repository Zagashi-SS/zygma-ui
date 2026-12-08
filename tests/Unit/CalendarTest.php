<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Tests\TestCase;
use Illuminate\Support\Facades\Blade;

/**
 * `<x-zygma-calendar>` pinta el mes en el cliente; lo que se comprueba aquí es
 * lo que el servidor le entrega: el enlace con Livewire, el modo de rango, los
 * límites, el «hoy» que se marca y los textos del paquete.
 */
class CalendarTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        app()->setLocale('es');
    }

    public function test_se_enlaza_con_livewire(): void
    {
        $html = Blade::render('<x-zygma-calendar wire:model.live="dia" />');

        $this->assertStringContainsString('wire:model.live="dia"', $html);
        $this->assertStringContainsString('x-modelable="valor"', $html);
    }

    /** Sin `range` elige un día; con él, un rango. Es lo que decide la forma del modelo. */
    public function test_el_modo_de_rango_llega_al_cliente(): void
    {
        $this->assertStringContainsString('"range":false', Blade::render('<x-zygma-calendar />'));
        $this->assertStringContainsString('"range":true', Blade::render('<x-zygma-calendar range />'));
    }

    public function test_los_limites_y_hoy_llegan_al_cliente(): void
    {
        $html = Blade::render('<x-zygma-calendar min="2026-09-01" max="2026-10-06" today="2026-10-06" />');

        $this->assertStringContainsString('"min":"2026-09-01"', $html);
        $this->assertStringContainsString('"max":"2026-10-06"', $html);
        $this->assertStringContainsString('"today":"2026-10-06"', $html);
    }

    /** Sin `today`, el día marcado es el de la aplicación, no el del navegador. */
    public function test_sin_today_marca_el_dia_de_la_aplicacion(): void
    {
        $this->travelTo('2026-10-06 12:00:00');

        $this->assertStringContainsString('"today":"2026-10-06"', Blade::render('<x-zygma-calendar />'));
    }

    /** Dentro de un panel, el foco tiene que caer en un día: sin el prop no se mueve. */
    public function test_autofocus_llega_al_cliente(): void
    {
        $this->assertStringContainsString('"autofocus":false', Blade::render('<x-zygma-calendar />'));
        $this->assertStringContainsString('"autofocus":true', Blade::render('<x-zygma-calendar autofocus />'));
    }

    public function test_el_rango_de_partida_viaja_como_lista(): void
    {
        $html = Blade::render('<x-zygma-calendar range :value="[\'2026-10-06\', \'2026-10-09\']" />');

        $this->assertStringContainsString('"value":["2026-10-06","2026-10-09"]', $html);
    }

    /** Las secciones del campo se leen en el idioma: los lectores de pantalla anuncian cada una. */
    public function test_las_secciones_del_campo_llegan_en_el_idioma(): void
    {
        $html = Blade::render('<x-zygma-calendar />');

        $this->assertStringContainsString('"sections":{"day":"Día","month":"Mes","year":"Año"}', $html);
        $this->assertStringContainsString('aria-label="Formato de fecha"', $html);
    }

    /**
     * En la celda (DUI-38), el campo es el editor del contrato de la celda de
     * captura, como el del combobox: de borde a borde, sin borde propio, y se
     * enfoca al montarse. El mes sale al `body`, anclado al <td> y recto. Lo
     * que pone la celda llega al campo, salvo el enlace, que es del calendario.
     */
    public function test_en_la_celda_el_campo_es_el_editor_y_el_mes_se_pega_al_td(): void
    {
        $html = Blade::render('<x-zygma-calendar cell x-model="borrador" query="tecla" aria-label="Próximo pago" />');

        // Hasta el `>` en su propia línea: el `x-init` lleva un `=>` dentro.
        preg_match('/<input\s+type="text"\s+x-ref="celda".*?\n\s*>/s', $html, $campo);
        $this->assertNotEmpty($campo, 'falta el campo de la celda');
        $this->assertStringContainsString('absolute inset-0 z-10 size-full min-w-0 border-0 bg-panel px-4', $campo[0]);
        $this->assertStringContainsString('aria-label="Próximo pago"', $campo[0]);
        $this->assertStringContainsString('x-init="$el.focus()', $campo[0]);
        $this->assertStringNotContainsString('x-model="borrador"', $campo[0]);
        $this->assertMatchesRegularExpression('/x-modelable="valor"\s+x-model="borrador"/', $html);

        $this->assertStringContainsString('const consulta = tecla;', $html);
        $this->assertStringContainsString('<template x-teleport="body">', $html);
        $this->assertStringContainsString(e("closest('td')"), $html);
        $this->assertStringContainsString('zygma-cell-enter', $html);
        // Lo que no es una fecha se avisa a la celda con cómo escribirla, y el
        // campo vacío enseña el patrón (DUI-66).
        $this->assertStringContainsString('zygma-cell-invalid', $html);
        $this->assertStringContainsString('"aviso":"No es una fecha: escríbela como :patron."', $html);
        $this->assertStringContainsString('x-bind:placeholder="patronDe(formato)"', $html);
        $this->assertStringNotContainsString('shadow', $html);
        $this->assertStringNotContainsString('aria-label="Formato de fecha"', $html);

        $suelto = Blade::render('<x-zygma-calendar />');
        $this->assertStringNotContainsString('x-teleport', $suelto);
        $this->assertStringNotContainsString('x-ref="celda"', $suelto);
    }

    public function test_las_flechas_se_leen_en_el_idioma(): void
    {
        $html = Blade::render('<x-zygma-calendar />');

        $this->assertStringContainsString('aria-label="Mes anterior"', $html);
        $this->assertStringContainsString('aria-label="Mes siguiente"', $html);
    }
}
