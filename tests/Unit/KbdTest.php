<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Tests\TestCase;
use Illuminate\Support\Facades\Blade;

/**
 * `<x-zygma-kbd>`, la tecla de una pista de teclado. Lo que falla sin que nada
 * reviente: un salto de línea alrededor del `<kbd>`, que se pinta como espacio
 * («rueda ,»), y la mono que `<kbd>` trae del navegador.
 */
class KbdTest extends TestCase
{
    /** Pegada a lo de antes y a lo de después: ni un espacio de más. */
    public function test_no_deja_nada_alrededor_de_la_tecla(): void
    {
        $html = Blade::render('([<x-zygma-kbd text="rueda" />], trackpad)');

        $this->assertMatchesRegularExpression('/^\(\[<kbd [^>]*>rueda<\/kbd>\], trackpad\)$/', $html);
    }

    public function test_la_etiqueta_va_en_text_o_en_el_slot(): void
    {
        $this->assertStringContainsString('>Enter</kbd>', Blade::render('<x-zygma-kbd text="Enter" />'));
        $this->assertStringContainsString('>Ctrl</kbd>', Blade::render('<x-zygma-kbd>Ctrl</x-zygma-kbd>'));
    }

    /** La letra de la interfaz y los tokens del tema, no la mono ni un gris fijo. */
    public function test_lleva_la_letra_de_la_interfaz_y_el_tema(): void
    {
        $html = Blade::render('<x-zygma-kbd text="Esc" />');

        $this->assertStringContainsString('font-sans', $html);
        $this->assertStringNotContainsString('font-mono', $html);
        $this->assertStringContainsString('rounded-md border border-line-strong bg-panel-alt', $html);
        $this->assertStringContainsString('text-content-muted', $html);
    }

    /** `xs` es la de una línea de pistas; sin él, `sm`, como en TallStackUI. */
    public function test_xs_es_la_de_una_linea_de_pistas(): void
    {
        $this->assertStringContainsString('min-w-5 px-1 py-0.5 text-xs', Blade::render('<x-zygma-kbd size="xs" text="Enter" />'));
        $this->assertStringContainsString('min-w-6 px-1.5 py-0.5 text-sm', Blade::render('<x-zygma-kbd text="Enter" />'));
    }

    /** Lo demás llega a la tecla: un tooltip es un atributo más. */
    public function test_los_atributos_llegan_a_la_tecla(): void
    {
        $html = Blade::render('<x-zygma-kbd text="F2" data-tooltip="Editar la celda" class="ms-1" />');

        $this->assertStringContainsString('data-tooltip="Editar la celda"', $html);
        $this->assertMatchesRegularExpression('/<kbd class="[^"]*\bms-1\b/', $html);
    }
}
