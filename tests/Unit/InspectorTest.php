<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Tests\TestCase;
use Illuminate\Support\Facades\Blade;

/**
 * `<x-zygma-inspector>` y sus piezas. Lo que se vigila es lo que se rompe sin
 * verse: que cerrar llegue a la equis, al telón y a Escape a la vez, que cada
 * dato se pinte según el `layout` de su sección —lo lee con `@aware`— y que un
 * valor largo se pueda partir.
 */
class InspectorTest extends TestCase
{
    private function marcado(string $blade): string
    {
        return (string) preg_replace('/<style>.*?<\/style>/s', '', Blade::render($blade));
    }

    public function test_la_cabecera_cuenta_que_paso(): void
    {
        $html = $this->marcado(<<<'BLADE'
            <x-zygma-inspector title="Negación de reactivación" time="Hoy a las 01:31:52" datetime="2026-10-08T01:31:52" summary="Ana García negó la reactivación.">
                <x-slot:icon><svg data-icono></svg></x-slot:icon>
            </x-zygma-inspector>
            BLADE);

        $this->assertStringContainsString('aria-label="Negación de reactivación"', $html);
        $this->assertMatchesRegularExpression('/<time class="tabular-nums"\s+datetime="2026-10-08T01:31:52"\s*>Hoy a las 01:31:52<\/time>/', $html);
        $this->assertStringContainsString('Ana García negó la reactivación.', $html);
        // El distintivo es redondo y, sin tono, del color de la marca.
        $this->assertMatchesRegularExpression('/class="[^"]*zygma-tile-round[^"]*text-\(--ui-primary-500\)[^"]*"[^>]*>\s*<svg data-icono>/', $html);
    }

    /**
     * El contenido entra desde 0.5rem a la derecha: si el panel no lo recortara,
     * durante la entrada la página mediría 8px de más y aparecería la barra de
     * scroll horizontal.
     */
    public function test_el_panel_recorta_lo_que_entra_de_lado(): void
    {
        $this->assertMatchesRegularExpression('/<aside[^>]*class="[^"]*overflow-x-clip/', $this->marcado('<x-zygma-inspector title="X" close="x = null" />'));
    }

    /** Con `close`, la equis, el telón del móvil y Escape llaman a lo mismo; sin él, nada de eso. */
    public function test_cerrar_llega_a_la_equis_al_telon_y_a_escape(): void
    {
        $abierto = $this->marcado('<x-zygma-inspector title="X" close="elegida = null" />');

        // La equis y el telón, tal cual; Escape, detrás de la guarda del dialog modal (DUI-93).
        $this->assertSame(2, substr_count($abierto, '="elegida = null"'));
        $this->assertStringContainsString('x-on:keydown.escape.window="if (! document.querySelector(\'dialog:modal\')) { elegida = null }"', $abierto);

        $fijo = $this->marcado('<x-zygma-inspector title="X" />');
        $this->assertStringNotContainsString('x-on:click', $fijo);
        $this->assertStringNotContainsString('lg:hidden', $fijo);
        $this->assertStringNotContainsString('max-lg:fixed', $fijo);
    }

    /**
     * La manija escribe el ancho en una variable de <html> y la columna la lee
     * desde su `style`: si los dos nombres no coinciden, arrastrar no mueve
     * nada y nada avisa. Sin `resizable`, ni manija ni variable.
     */
    public function test_resizable_pone_la_manija_a_la_izquierda_y_lee_su_variable(): void
    {
        $html = $this->marcado('<x-zygma-inspector title="X" close="x = null" resizable persist="registros" />');

        $this->assertStringContainsString('style="--zygma-w: var(--zygma-w-inspector-registros, 23rem)"', $html);
        $this->assertStringContainsString("'--zygma-w-inspector-registros'", $html);
        $this->assertStringContainsString("'zygma-ui:inspector:registros'", $html);
        $this->assertMatchesRegularExpression('/<span\s+role="separator"[^>]*aria-valuemin="288"\s+aria-valuemax="640"/', $html);
        $this->assertMatchesRegularExpression('/role="separator".*class="[^"]*left-0/s', $html);
        $this->assertStringContainsString('lg:w-[min(var(--zygma-w),50vw)]', $html);

        $fijo = $this->marcado('<x-zygma-inspector title="X" close="x = null" />');
        $this->assertStringNotContainsString('role="separator"', $fijo);
        $this->assertStringNotContainsString('--zygma-w', $fijo);
        $this->assertStringContainsString('lg:w-[23rem]', $fijo);
    }

    /**
     * El dato no sabe dónde está: lo lee de su sección. En filas, nombre y
     * valor lado a lado; en celdas, el nombre encima y `wide` ocupa la fila.
     */
    public function test_cada_dato_se_pinta_segun_su_seccion(): void
    {
        $filas = $this->marcado('<x-zygma-inspector.section title="Petición"><x-zygma-inspector.item label="IP" mono>172.18.0.15</x-zygma-inspector.item></x-zygma-inspector.section>');
        $celdas = $this->marcado('<x-zygma-inspector.section title="Persona" layout="cells"><x-zygma-inspector.item label="Correo" wide>ana@despacho.mx</x-zygma-inspector.item></x-zygma-inspector.section>');

        $this->assertStringContainsString('grid-cols-[calc(var(--zygma-inspector-label,5rem)_+_var(--zygma-gutter,0.75rem)_+_0.75rem)_minmax(0,1fr)]', $filas);
        $this->assertMatchesRegularExpression('/<dd class="[^"]*font-mono[^"]*">172\.18\.0\.15<\/dd>/', $filas);
        $this->assertStringNotContainsString('col-span-2', $filas);

        $this->assertStringContainsString('<dl class="grid grid-cols-2', $celdas);
        $this->assertStringContainsString('col-span-2', $celdas);
        $this->assertStringNotContainsString('grid-cols-[calc(var(--zygma-inspector-label,5rem)_+_var(--zygma-gutter,0.75rem)_+_0.75rem)_minmax(0,1fr)]', $celdas);
    }

    /**
     * Un user agent no tiene espacios donde partirse: sin `overflow-wrap`
     * desbordaba el panel. Y va en un `<dl>`, no en una tabla, porque
     * zygmatables no deja partir las dos primeras columnas de las ajenas.
     */
    public function test_un_valor_largo_se_parte_y_no_va_en_una_tabla(): void
    {
        $html = $this->marcado('<x-zygma-inspector.section title="Petición"><x-zygma-inspector.item label="User agent">Mozilla/5.0</x-zygma-inspector.item></x-zygma-inspector.section>');

        $this->assertStringContainsString('[overflow-wrap:anywhere]', $html);
        $this->assertStringContainsString('<dl', $html);
        $this->assertStringNotContainsString('<table', $html);
    }

    /**
     * La columna de los nombres mide lo que pida la sección más la sangría, y
     * la sangría la pone quien la contiene: dentro de un slide a sangre, la de
     * su cabecera. Una medida que no lo es no llega al `style`.
     */
    public function test_los_nombres_y_la_sangria_salen_de_la_seccion_y_su_contenedor(): void
    {
        $html = $this->marcado(<<<'BLADE'
            <x-zygma-inspector.section title="Datos" label-width="6.5rem">
                <x-zygma-inspector.item label="Código CLABE">072</x-zygma-inspector.item>
            </x-zygma-inspector.section>
            BLADE);

        $this->assertMatchesRegularExpression('/<section[^>]*style="--zygma-inspector-label: 6.5rem"/', $html);
        $this->assertStringContainsString('grid-cols-[calc(var(--zygma-inspector-label,5rem)_+_var(--zygma-gutter,0.75rem)_+_0.75rem)_minmax(0,1fr)]', $html);
        $this->assertMatchesRegularExpression('/<header[^>]*px-\(--zygma-gutter,0.75rem\)/', $html);
        $this->assertMatchesRegularExpression('/<dt[^>]*pl-\(--zygma-gutter,0.75rem\)/', $html);

        $this->assertDoesNotMatchRegularExpression('/<section[^>]*style=/', $this->marcado('<x-zygma-inspector.section title="X" label-width="6rem;color:red" />'));
    }
}
