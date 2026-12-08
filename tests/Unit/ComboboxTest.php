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

        $this->assertSame(1, preg_match('/data-zygma-cfg>(.*?)<\/script>/s', $html, $m));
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
        // Sin rótulo, lo único oculto al lector de pantalla son las dos caras
        // y la fila de «sin resultados», que anuncia la región viva.
        $this->assertSame(3, substr_count($html, 'aria-hidden="true"'));
    }

    /**
     * Con `search-using` busca el servidor (DUI-64), como en el desplegable: el
     * nombre del método llega al componente de Alpine, y el tope de filas
     * también. Sin él, ninguno de los dos: lo de siempre no cambia.
     */
    public function test_search_using_y_el_tope_llegan_al_componente(): void
    {
        $html = $this->render('<x-zygma-combobox search-using="buscarBancos" :limit="20" />');

        $this->assertStringContainsString(e("zygmaCombobox({ query: null, searchUsing: 'buscarBancos', limit: 20 })"), $html);
        $this->assertStringNotContainsString('search-using', $html);
        $this->assertStringContainsString('zygmaCombobox({ query: null })', $this->render('<x-zygma-combobox />'));
    }

    /**
     * La lista pinta hasta el tope, y solo abierta: 2 000 opciones eran 12 000
     * nodos en cada campo, también con la lista cerrada. Lo que no cabe se
     * cuenta debajo.
     */
    public function test_la_lista_se_pinta_abierta_y_hasta_el_tope(): void
    {
        $html = $this->render('<x-zygma-combobox />');

        $this->assertStringContainsString('x-for="(item, i) in (open ? visible.slice(0, limit) : [])"', $html);
        $this->assertMatchesRegularExpression("/x-show=\"open && visible\\.length > limit\"[^>]*>\\s*<span x-text=\"'[^']+'\\.replace\\(':count', visible\\.length - limit\\)\"/", $html);
    }

    /**
     * Una opción `disabled` se ve y se anuncia apagada (DUI-64); la de
     * `description` trae su segunda línea, como en el autocompletado.
     */
    public function test_cada_opcion_puede_ir_apagada_y_traer_su_descripcion(): void
    {
        $html = $this->render('<x-zygma-combobox />');

        $this->assertStringContainsString(':aria-disabled="item.disabled ? \'true\' : null"', $html);
        $this->assertStringContainsString('x-on:mouseenter="item.disabled || (active = i)"', $html);
        $this->assertStringContainsString('<span x-show="item.description" class="block truncate text-xs font-normal text-content-muted" x-text="item.description"></span>', $html);
    }

    /**
     * El hueco `empty` va fuera de la lista, que solo admite opciones, y se ve
     * cuando lo tecleado no casa con nada. Sin hueco, la fila de siempre.
     */
    public function test_el_hueco_del_vacio_va_fuera_de_la_lista(): void
    {
        $html = $this->render('<x-zygma-combobox><x-slot:empty><button type="button">Crear</button></x-slot:empty></x-zygma-combobox>');

        $this->assertMatchesRegularExpression('/<\/ul>\s*<div x-ref="vacio"[^>]*>\s*<button type="button">Crear<\/button>/', $html);
        $this->assertStringNotContainsString('x-ref="vacio"', $this->render('<x-zygma-combobox />'));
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

    /**
     * La lista se llama como el campo, y si no tiene rótulo —la celda—,
     * «Opciones»: un `listbox` sin nombre no se anuncia (DUI-59).
     */
    public function test_la_lista_tiene_nombre(): void
    {
        $nombre = fn (string $blade): string => preg_match('/role="listbox"\s+aria-label="([^"]*)"/', $this->render($blade), $m) ? $m[1] : '';

        $this->assertSame('Banco', $nombre('<x-zygma-combobox label="Banco" />'));
        $this->assertSame('Producto', $nombre('<x-zygma-combobox cell aria-label="Producto" />'));
        $this->assertSame(__('zygma-ui::autocomplete.options'), $nombre('<x-zygma-combobox cell />'));
    }

    /**
     * «No está en la lista» lo anuncia una región viva fuera de la lista; la
     * fila que lo enseña no es una opción y no se lee dos veces.
     */
    public function test_sin_resultados_se_anuncia_en_una_region_viva(): void
    {
        $html = $this->render('<x-zygma-combobox label="Banco" />');

        $this->assertMatchesRegularExpression('/<p[^>]*role="status"[^>]*x-text="[^"]*visible\.length[^"]*"/', $html);
        $this->assertMatchesRegularExpression('/<li aria-hidden="true" x-bind:hidden="visible\.length > 0"/', $html);
    }
}
