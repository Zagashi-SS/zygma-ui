<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Tests\TestCase;
use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * El marcado de los componentes de fecha que un lector de pantalla necesita
 * (DUI-57): roles que cumplen lo que prometen y nombres que llegan a un
 * elemento que puede llevarlos.
 */
class FechasAccesiblesTest extends TestCase
{
    private function xpath(string $blade): DOMXPath
    {
        $dom = new DOMDocument;
        @$dom->loadHTML('<?xml encoding="utf-8"?>'.Blade::render($blade));

        return new DOMXPath($dom);
    }

    /**
     * `role="menu"` promete flechas, Escape y el foco al abrir, y el menú de
     * formato no tiene nada de eso: son tres botones que se marcan.
     */
    public function test_el_menu_de_formato_son_botones_que_se_marcan(): void
    {
        $html = Blade::render('<x-zygma-calendar />');

        $this->assertStringNotContainsString('role="menu"', $html);
        $this->assertStringNotContainsString('menuitemradio', $html);
        $this->assertStringContainsString('x-bind:aria-pressed="formato === f"', $html);
    }

    /** @return array<string, array{string}> */
    public static function conLista(): array
    {
        return [
            'selector de día' => ['<x-zygma-day-picker wire:model="dia" aria-label="Día" />'],
            'chip de fecha' => ['<x-zygma-date-filter wire:model="fecha" aria-label="Fecha" />'],
        ];
    }

    /**
     * Un `aria-label` en un `div` sin rol no lo anuncia nadie: la raíz es un
     * grupo. Y la lista tiene nombre y su disparador dice cuál controla.
     */
    #[DataProvider('conLista')]
    public function test_la_raiz_es_un_grupo_y_la_lista_tiene_nombre(string $blade): void
    {
        $xpath = $this->xpath($blade);

        $this->assertSame(1, $xpath->query("//*[@x-modelable='valor'][@role='group'][@aria-label]")->length, 'la raíz no es un grupo con nombre');

        $listas = $xpath->query("//*[@role='listbox']");
        $this->assertGreaterThan(0, $listas->length);
        foreach ($listas as $lista) {
            $this->assertNotSame('', $lista->getAttribute('aria-label'), 'una lista sin nombre');
            $id = $lista->getAttribute('id');
            $this->assertNotSame('', $id, 'una lista sin id');
            // El chip abre la misma lista desde sus dos botones.
            $this->assertGreaterThanOrEqual(1, $xpath->query("//*[@aria-controls='$id']")->length, "nadie dice que controla #$id");
        }
    }

    /**
     * El mes es una rejilla, con el patrón de calendario de las guías de ARIA
     * (DUI-63): el lector anuncia la columna con el nombre del día, y si la
     * celda está elegida, es hoy o no se puede elegir. La celda toma el foco:
     * dentro no hay un botón, que anunciaba «pulsado» en vez de «elegido».
     */
    public function test_el_mes_es_una_rejilla(): void
    {
        $xpath = $this->xpath('<x-zygma-calendar />');
        $atributo = fn (string $nombre): string => "@*[name()='$nombre']";

        $rejilla = $xpath->query("//*[@role='grid']");
        $this->assertSame(1, $rejilla->length, 'el mes no es una rejilla');
        $this->assertNotSame('', $rejilla->item(0)->getAttribute('x-bind:aria-labelledby'), 'la rejilla no la nombra el título del mes');
        $this->assertFalse($rejilla->item(0)->hasAttribute('aria-multiselectable'));
        $this->assertSame(0, $xpath->query("//*[@role='grid']/ancestor-or-self::*[@aria-hidden='true']")->length);

        // Las cabeceras dicen el día entero: «L» sola no se entiende al oído.
        $this->assertSame(1, $xpath->query("//*[@role='grid']//*[@role='row']//*[@role='columnheader'][{$atributo('x-bind:aria-label')}]")->length);

        $celdas = $xpath->query("//*[@role='grid']//*[@role='row']//*[@role='gridcell']");
        $this->assertSame(1, $celdas->length);
        foreach (['x-bind:data-dia', 'x-bind:tabindex', 'x-bind:aria-selected', 'x-bind:aria-current', 'x-bind:aria-disabled', 'x-bind:aria-label'] as $nombre) {
            $this->assertTrue($celdas->item(0)->hasAttribute($nombre), "la celda no lleva $nombre");
        }
        $this->assertSame(0, $xpath->query("//*[@role='gridcell']//button")->length, 'la celda esconde un botón');

        $rango = $this->xpath('<x-zygma-calendar range />');
        $this->assertSame('true', $rango->query("//*[@role='grid']")->item(0)?->getAttribute('aria-multiselectable'));
    }

    /**
     * «es el» y «18 ago» sueltos no dicen de qué son: cada botón del chip se
     * nombra con el campo delante, «Vence es el 18 ago» (DUI-63).
     */
    public function test_el_chip_nombra_sus_botones_con_el_campo(): void
    {
        $xpath = $this->xpath('<x-zygma-date-filter wire:model="fecha" label="Vence" />');

        $op = $xpath->query("//button[@x-ref='botonOp']")->item(0);
        $valor = $xpath->query("//button[@x-ref='botonValor']")->item(0);
        $ids = explode(' ', (string) $valor?->getAttribute('aria-labelledby'));

        $this->assertCount(3, $ids, 'el valor no se nombra con el campo y el operador');
        $this->assertSame('Vence', trim((string) $xpath->query("//*[@id='{$ids[0]}']")->item(0)?->textContent));
        $this->assertSame([$op->getAttribute('id'), $valor->getAttribute('id')], [$ids[1], $ids[2]]);
        $this->assertSame("{$ids[0]} {$ids[1]}", $op->getAttribute('aria-labelledby'));
    }

    /** «Días» es un entero con tope: 1e9 armaba un desde de `NaN-NaN-NaN`. */
    public function test_el_campo_de_los_dias_es_un_entero_con_tope(): void
    {
        $html = Blade::render('<x-zygma-date-filter />');

        $this->assertMatchesRegularExpression('/<input type="number" min="1" max="\d+" step="1"[^>]*x-model\.number="borrador\.days"/', $html);
    }
}
