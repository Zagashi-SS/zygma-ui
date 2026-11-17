<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Tests\TestCase;
use Illuminate\Support\Facades\Blade;

/**
 * `<x-zygma-day-picker>` mueve un día en el cliente; lo que se comprueba aquí
 * es lo que el servidor le entrega: el enlace con Livewire, los límites, el
 * «hoy» desde el que cuentan Hoy y Ayer, los textos del paquete y el panel
 * fuera del árbol.
 */
class DayPickerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        app()->setLocale('es');
    }

    public function test_se_enlaza_con_livewire(): void
    {
        $html = Blade::render('<x-zygma-day-picker wire:model.live="dia" />');

        $this->assertStringContainsString('wire:model.live="dia"', $html);
        $this->assertStringContainsString('x-modelable="valor"', $html);
    }

    /** `min`, `max` y `today` llegan al chip tal cual: de ellos depende qué día se puede elegir. */
    public function test_los_limites_y_hoy_llegan_al_cliente(): void
    {
        $html = Blade::render('<x-zygma-day-picker min="2026-09-01" max="2026-10-02" today="2026-10-02" />');

        $this->assertStringContainsString(e('"min":"2026-09-01"'), $html);
        $this->assertStringContainsString(e('"max":"2026-10-02"'), $html);
        $this->assertStringContainsString(e('"today":"2026-10-02"'), $html);
    }

    public function test_los_textos_son_del_paquete(): void
    {
        $html = Blade::render('<x-zygma-day-picker />');

        $this->assertStringContainsString('aria-label="Día anterior"', $html);
        $this->assertStringContainsString('aria-label="Día siguiente"', $html);
        $this->assertStringContainsString('Otro día', $html);
        $this->assertStringNotContainsString('zygma-ui::day-picker', $html, 'una clave de traducción sin resolver');
    }

    /** El panel sale al `body`, anclado al día, y un clic dentro no lo cierra. */
    public function test_el_panel_sale_al_body(): void
    {
        $html = Blade::render('<x-zygma-day-picker />');

        $this->assertStringContainsString('<template x-teleport="body">', $html);
        $this->assertStringContainsString('x-anchor.fixed.bottom-start.offset.6="menu && ancla($refs.boton)"', $html);
        $this->assertStringContainsString('! $refs.panel?.contains($event.target)', $html);
    }

    /** El formato llega al cliente, y uno que no existe cae en el corto. */
    public function test_el_formato_es_corto_o_largo(): void
    {
        $this->assertStringContainsString(e('"format":"short"'), Blade::render('<x-zygma-day-picker />'));
        $this->assertStringContainsString(e('"format":"long"'), Blade::render('<x-zygma-day-picker format="long" />'));
        $this->assertStringContainsString(e('"format":"short"'), Blade::render('<x-zygma-day-picker format="enorme" />'));
    }

    /**
     * El ancho no cambia al moverse de día: las etiquetas más largas se apilan
     * invisibles en la misma celda que el día.
     */
    public function test_el_boton_reserva_el_ancho_de_la_etiqueta_mas_larga(): void
    {
        $html = Blade::render('<x-zygma-day-picker />');

        $this->assertStringContainsString('x-for="r in reserva"', $html);
        $this->assertStringContainsString('class="invisible col-start-1 row-start-1" aria-hidden="true"', $html);
    }
}
