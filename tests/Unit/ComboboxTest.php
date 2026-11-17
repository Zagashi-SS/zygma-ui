<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Tests\TestCase;
use Illuminate\Support\Facades\Blade;

/**
 * `<x-zygma-combobox>` se comprueba por lo que renderiza. El teclado lo mira la
 * e2e del sandbox; aquí, lo que puede fallar sin que nada reviente: a qué
 * elemento va el enlace, cómo viaja el catálogo y que en una celda el campo
 * sea el editor del contrato y no el de un formulario.
 */
class ComboboxTest extends TestCase
{
    private function render(string $blade): string
    {
        return (string) preg_replace('/<(style|script)>.*?<\/\1>/s', '', Blade::render($blade));
    }

    public function test_declara_el_combobox_y_su_lista(): void
    {
        $html = $this->render('<x-zygma-combobox label="Banco" id="banco" />');

        $this->assertStringContainsString('role="combobox"', $html);
        $this->assertStringContainsString('aria-controls="banco-list"', $html);
        $this->assertStringContainsString('id="banco-list"', $html);
        $this->assertStringContainsString('for="banco"', $html);
    }

    /**
     * Con el enlace en el `<input>`, el dato sería lo tecleado y no el
     * `value` de lo elegido.
     */
    public function test_el_enlace_va_al_elemento_modelable_y_lo_demas_al_campo(): void
    {
        $html = $this->render('<x-zygma-combobox x-model="borrador" name="banco" x-bind:aria-invalid="error" />');

        $this->assertMatchesRegularExpression('/x-modelable="model"\s+x-model="borrador"/', $html);
        $this->assertSame(1, substr_count($html, 'x-model="borrador"'));

        preg_match('/<input.*?<template x-teleport/s', $html, $campo);
        $this->assertStringContainsString('name="banco"', $campo[0]);
        $this->assertStringContainsString('x-bind:aria-invalid="error"', $campo[0]);
    }

    public function test_los_grupos_se_aplanan_y_el_catalogo_no_puede_cerrar_la_etiqueta(): void
    {
        $html = Blade::render('<x-zygma-combobox :options="$o" />', ['o' => [
            ['label' => '</script><b>', 'value' => 1],
            ['label' => 'Bancos', 'options' => [['label' => 'BBVA', 'value' => 12]]],
        ]]);

        $this->assertSame(1, preg_match('/data-zygma-combobox-options>(.*?)<\/script>/s', $html, $m));
        $this->assertSame(
            [
                ['label' => '</script><b>', 'value' => 1, 'group' => null],
                ['label' => 'BBVA', 'value' => 12, 'group' => 'Bancos'],
            ],
            json_decode($m[1], associative: true, flags: JSON_THROW_ON_ERROR),
        );
    }

    /**
     * En la celda, el campo es el editor del contrato de la celda de captura:
     * llena el <td> de borde a borde con el texto a 16 px, sin borde propio ni
     * nada posicionado en medio, y se enfoca y abre al montarse. Rótulo y pista son del
     * formulario: en una celda, el encabezado de la columna ya los dice.
     */
    public function test_en_la_celda_el_campo_es_el_editor_del_contrato(): void
    {
        $html = $this->render('<x-zygma-combobox cell label="Banco" hint="El de la cuenta" />');

        // Sin borde propio: el único rectángulo es el recuadro de la activa.
        $this->assertStringContainsString('absolute inset-0 z-10 size-full min-w-0 border-0 bg-panel px-4', $html);
        $this->assertStringNotContainsString('border-2', $html);
        $this->assertStringContainsString('aria-invalid:bg-', $html);
        // La lista se pega al <td>: recta, sin sombra ni brillo.
        $this->assertStringContainsString(e("closest('td')"), $html);
        $this->assertStringNotContainsString('rounded-lg', $html);
        $this->assertStringNotContainsString('shadow-lg', $html);
        $this->assertStringNotContainsString('zygma-select-option-chosen', $html);
        $this->assertStringContainsString('x-init="$el.focus(); openPanel()"', $html);
        $this->assertStringNotContainsString('zygma-campo ', $html);
        $this->assertStringNotContainsString('<label', $html);
        $this->assertStringNotContainsString('El de la cuenta', $html);
        $this->assertStringNotContainsString('class="relative', $html);

        $formulario = $this->render('<x-zygma-combobox />');
        $this->assertStringContainsString('zygma-campo ', $formulario);
        $this->assertStringContainsString('zygma-select-panel zygma-dialog-chrome rounded-lg', $formulario);
        $this->assertStringNotContainsString('x-init=', $formulario);
    }

    /**
     * Enter avisa con `zygma-cell-enter`, el aviso de todos los editores de
     * celda (DUI-38). El alias `zygma-combobox-enter` ya salió (DUI-41): quien
     * oyera los dos guardaba dos veces.
     */
    public function test_enter_avisa_solo_con_zygma_cell_enter(): void
    {
        // El JS que el componente pone inline: en el HTML entra una sola vez
        // por `@once`, así que se lee de donde lo sirve el paquete.
        $js = (string) app('zygma-ui.combobox');

        $this->assertStringContainsString('"zygma-cell-enter"', $js);
        $this->assertStringNotContainsString('zygma-combobox-enter', $js);
    }

    /**
     * Con `options-from` (DUI-40) las opciones salen de una expresión de JS
     * evaluada donde se monta —la celda, con las de su fila— y reemplazan a
     * las del molde. Un `null` cuenta como lista vacía. Sin él, la clave no
     * va y manda el `<script>` de siempre.
     */
    public function test_options_from_toma_las_opciones_de_una_expresion(): void
    {
        $html = $this->render('<x-zygma-combobox cell x-model="borrador" query="tecleado" options-from="opcionesDeFila" />');

        $this->assertStringContainsString('zygmaCombobox({ query: tecleado, options: (opcionesDeFila) ?? [] })', $html);
        $this->assertStringNotContainsString('options-from', $html);
        $this->assertStringContainsString('zygmaCombobox({ query: null })', $this->render('<x-zygma-combobox />'));
    }

    /**
     * La cara de la opción, con la forma del select: icono, imagen o color con
     * la inicial. Es decoración: el lector de pantalla lee el label.
     */
    public function test_cada_opcion_puede_traer_su_cara(): void
    {
        $html = $this->render('<x-zygma-combobox />');

        $this->assertStringContainsString('x-html="item.icon"', $html);
        $this->assertStringContainsString('<img :src="item.image" alt=""', $html);
        $this->assertStringContainsString('{ backgroundColor: item.color }', $html);
        // Sin rótulo, las dos caras son lo único oculto al lector de pantalla.
        $this->assertSame(2, substr_count($html, 'aria-hidden="true"'));
    }

    public function test_query_llega_como_expresion_al_componente_de_alpine(): void
    {
        $this->assertStringContainsString('zygmaCombobox({ query: null })', $this->render('<x-zygma-combobox />'));
        $this->assertStringContainsString('zygmaCombobox({ query: tecla })', $this->render('<x-zygma-combobox query="tecla" />'));
    }

    public function test_el_js_entra_una_sola_vez(): void
    {
        $html = Blade::render('<x-zygma-combobox /><x-zygma-combobox /><x-zygma-autocomplete />');

        $this->assertSame(1, substr_count($html, 'Alpine.data("zygmaCombobox"'));
        $this->assertSame(1, substr_count($html, ':where(.zygma-select-panel) {'));
    }
}
