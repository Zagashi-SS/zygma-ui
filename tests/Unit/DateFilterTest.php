<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Tests\TestCase;
use Illuminate\Support\Facades\Blade;

/**
 * `<x-zygma-date-filter>` es un chip cuya lógica vive en Alpine; lo que se
 * comprueba aquí es lo que el servidor le entrega: el enlace con Livewire, los
 * textos del paquete, los atajos y el «hoy» desde el que cuentan. Si cualquiera
 * de los cuatro se pierde, el chip sigue pintándose y miente.
 */
class DateFilterTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        app()->setLocale('es');
    }

    /** El valor viaja por `wire:model` a la propiedad que expone `x-modelable`. */
    public function test_se_enlaza_con_livewire(): void
    {
        $html = Blade::render('<x-zygma-date-filter wire:model.live="fecha" />');

        $this->assertStringContainsString('wire:model.live="fecha"', $html);
        $this->assertStringContainsString('x-modelable="valor"', $html);
    }

    public function test_los_textos_son_del_paquete(): void
    {
        $html = Blade::render('<x-zygma-date-filter />');

        $this->assertStringContainsString('Fecha', $html);
        $this->assertStringContainsString(e(json_encode('es el', JSON_UNESCAPED_UNICODE)), $html);
        $this->assertStringContainsString('Quitar el filtro de fecha', $html);
        $this->assertStringNotContainsString('zygma-ui::date-filter', $html, 'una clave de traducción sin resolver');
    }

    /**
     * Una pantalla que siempre filtra por un rango no deja quitarlo: sin la ×
     * no hay forma de vaciar el valor, que es lo que dejaba «+ Fecha» con la
     * lista filtrando igual.
     */
    public function test_sin_removable_no_lleva_la_equis(): void
    {
        $this->assertStringContainsString('x-on:click="quitar()"', Blade::render('<x-zygma-date-filter />'));

        $fijo = Blade::render('<x-zygma-date-filter :removable="false" />');
        $this->assertStringNotContainsString('x-on:click="quitar()"', $fijo);
        $this->assertStringNotContainsString('Quitar el filtro de fecha', $fijo);
    }

    /** Sin `shortcuts` miran al pasado; con ellos, salen solo los pedidos. */
    public function test_los_atajos_van_por_prop(): void
    {
        $porDefecto = Blade::render('<x-zygma-date-filter />');
        $adelante = Blade::render('<x-zygma-date-filter :shortcuts="[\'tomorrow\', \'in_2_weeks\']" />');

        $this->assertStringContainsString('El mes pasado', $porDefecto);
        $this->assertStringNotContainsString('Mañana', $porDefecto);

        $this->assertStringContainsString('Mañana', $adelante);
        $this->assertStringContainsString('En 2 semanas', $adelante);
        $this->assertStringNotContainsString('El mes pasado', $adelante);
    }

    /** Los atajos cuentan desde `today`; sin él, desde el hoy de la aplicación. */
    public function test_hoy_se_puede_fijar(): void
    {
        $fijo = Blade::render('<x-zygma-date-filter today="2026-08-18" />');
        $porDefecto = Blade::render('<x-zygma-date-filter />');

        $this->assertStringContainsString(e('"today":"2026-08-18"'), $fijo);
        $this->assertStringContainsString(e('"today":"'.now()->toDateString().'"'), $porDefecto);
    }

    public function test_el_rotulo_se_puede_cambiar(): void
    {
        $html = Blade::render('<x-zygma-date-filter label="Vence" />');

        $this->assertStringContainsString('Vence', $html);
    }

    /**
     * Los iconos van incrustados: el paquete no obliga a instalar un set. Se
     * lee el fuente y no el HTML, porque otras pruebas cargan un `svg()` falso
     * y en la suite entera la función existiría igual.
     */
    public function test_no_depende_de_un_set_de_iconos(): void
    {
        $fuente = file_get_contents(__DIR__.'/../../resources/views/components/zygma-date-filter.blade.php');

        $this->assertStringNotContainsString('@svg', $fuente);
        $this->assertStringNotContainsString('svg(', $fuente);
        $this->assertStringContainsString('<svg', Blade::render('<x-zygma-date-filter />'));
    }

    /**
     * El menú sale al `body` y se ancla al segmento: dentro de una card con
     * `overflow-hidden` salía cortado. Y como ya no está dentro del chip, el
     * clic fuera tiene que excluirlo a mano o se cerraría al pulsarlo.
     */
    public function test_el_menu_sale_al_body_y_el_clic_dentro_no_lo_cierra(): void
    {
        $html = Blade::render('<x-zygma-date-filter />');

        $this->assertStringContainsString('<template x-teleport="body">', $html);
        $this->assertStringContainsString("x-anchor.fixed.bottom-start.offset.6=\"menu && ancla(menu === 'op'", $html);
        $this->assertStringContainsString('! $refs.panel?.contains($event.target)', $html);
    }

    /** El ancho se anima, salvo con «reducir movimiento». */
    public function test_el_ancho_se_anima_salvo_con_movimiento_reducido(): void
    {
        $html = Blade::render('<x-zygma-date-filter />');

        $this->assertStringContainsString('transition-[width]', $html);
        $this->assertStringContainsString('motion-reduce:transition-none', $html);
        $this->assertStringContainsString('ResizeObserver', $html);
    }

    /** Cada operador y cada atajo por defecto llevan su icono, incrustado. */
    /** `xs` baja el chip a 28 px con radio de 6, como el resto de la barra densa (DUI-15). */
    public function test_el_tamano_xs_baja_el_chip_a_28_px(): void
    {
        $chico = Blade::render('<x-zygma-date-filter size="xs" />');
        $normal = Blade::render('<x-zygma-date-filter />');

        $this->assertStringContainsString('inline-flex h-7 items-stretch divide-x divide-line overflow-hidden rounded-md', $chico);
        $this->assertStringContainsString('text-[13px]', $chico);
        $this->assertStringContainsString('inline-flex h-8 items-stretch divide-x divide-line overflow-hidden rounded-lg', $normal);
    }

    public function test_cada_opcion_lleva_su_icono(): void
    {
        $html = html_entity_decode(Blade::render('<x-zygma-date-filter />'), ENT_QUOTES);

        preg_match('/"icons":(\{.*?\}),"value"/s', $html, $m);
        $iconos = json_decode($m[1] ?? '{}', true);

        foreach (['on', 'after', 'before', 'between', 'last', 'today', 'yesterday', 'this_week', 'this_month', 'last_month', 'last_30_days', 'custom', 'days'] as $clave) {
            $this->assertArrayHasKey($clave, $iconos, "falta el icono de $clave");
        }
    }
}
