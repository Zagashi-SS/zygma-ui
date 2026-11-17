<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Tests\TestCase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;

/**
 * `<x-zygma-checkbox>` y su grupo. Lo que falla sin que nada reviente: que el
 * rótulo no quede atado al control, que el error salga una vez por casilla
 * en una lista, y que el «algunos» se pierda al volver a pintar.
 */
class CheckboxTest extends TestCase
{
    private function conError(string $campo, string $blade): string
    {
        $bolsa = new ViewErrorBag;
        $bolsa->put('default', new MessageBag([$campo => ['Elige al menos uno.']]));
        View::share('errors', $bolsa);

        try {
            return Blade::render($blade);
        } finally {
            View::share('errors', new ViewErrorBag);
        }
    }

    public function test_es_un_checkbox_nativo_atado_a_su_rotulo(): void
    {
        $html = Blade::render('<x-zygma-checkbox id="activa" label="Activa" wire:model="form.is_active" />');

        $this->assertMatchesRegularExpression('/<input\s+type="checkbox"\s+id="activa"/', $html);
        $this->assertStringContainsString('for="activa"', $html);
        $this->assertStringContainsString('wire:model="form.is_active"', $html);
        $this->assertStringContainsString('Activa', $html);
    }

    public function test_el_slot_gana_al_label_y_lleva_sus_enlaces(): void
    {
        $html = Blade::render('<x-zygma-checkbox label="Texto">Acepto los <a href="/terminos">términos</a></x-zygma-checkbox>');

        $this->assertStringContainsString('<a href="/terminos">términos</a>', $html);
        $this->assertStringNotContainsString('Texto', $html);
    }

    public function test_la_descripcion_describe_al_control(): void
    {
        $html = Blade::render('<x-zygma-checkbox id="t" label="Préstamo de tercero" description="No cuenta en tu deuda." />');

        $this->assertStringContainsString('aria-describedby="t-description"', $html);
        $this->assertStringContainsString('id="t-description"', $html);
    }

    public function test_una_casilla_suelta_pinta_su_error(): void
    {
        $html = $this->conError('accept_terms', '<x-zygma-checkbox id="a" wire:model="accept_terms" label="Acepto" />');

        $this->assertSame(1, substr_count($html, 'Elige al menos uno.'));
        $this->assertStringContainsString('aria-invalid="true"', $html);
        $this->assertStringContainsString('aria-describedby="a-error"', $html);
    }

    /**
     * En una lista cada casilla se marca inválida, pero el mensaje lo dice el
     * grupo una vez: tres casillas no son tres errores.
     */
    public function test_en_un_grupo_el_error_sale_una_vez(): void
    {
        $html = $this->conError('permisos', <<<'BLADE'
            <x-zygma-checkbox.group label="Permisos" field="permisos">
                <x-zygma-checkbox wire:model="permisos" value="ver" label="Ver" />
                <x-zygma-checkbox wire:model="permisos" value="crear" label="Crear" />
                <x-zygma-checkbox wire:model="permisos" value="borrar" label="Borrar" />
            </x-zygma-checkbox.group>
            BLADE);

        $this->assertSame(1, substr_count($html, 'Elige al menos uno.'));
        $this->assertSame(3, substr_count($html, 'aria-invalid="true"'));
        $this->assertStringContainsString('<legend', $html);
        $this->assertStringContainsString('Permisos', $html);
    }

    /**
     * El «algunos» viaja como `data-mixed` y no como propiedad: es lo único
     * que el morph de Livewire puede poner y quitar. El sincronizador va
     * aunque empiece en `false`, o la cabecera nunca llegaría a «algunos».
     */
    public function test_el_indeterminado_viaja_en_un_atributo_que_lee_alpine(): void
    {
        $mixto = Blade::render('<x-zygma-checkbox :indeterminate="true" />');
        $apagado = Blade::render('<x-zygma-checkbox :indeterminate="false" />');
        $sinEl = Blade::render('<x-zygma-checkbox />');

        $this->assertStringContainsString('data-mixed', $mixto);
        $this->assertStringContainsString('$el.indeterminate', $mixto);

        $this->assertStringNotContainsString('data-mixed>', $apagado);
        $this->assertStringContainsString('$el.indeterminate', $apagado);

        $this->assertStringNotContainsString('x-init', $sinEl);
    }

    public function test_el_obligatorio_marca_el_rotulo_y_el_control(): void
    {
        $html = Blade::render('<x-zygma-checkbox label="Acepto" required />');

        $this->assertMatchesRegularExpression('/<input[^>]*\srequired/', $html);
        $this->assertStringContainsString(__('zygma-ui::checkbox.required'), $html);
    }

    public function test_el_chico_es_la_caja_de_una_tabla(): void
    {
        $this->assertStringContainsString('size-4 rounded', Blade::render('<x-zygma-checkbox size="sm" />'));
        $this->assertStringContainsString('size-[18px] rounded-[5px]', Blade::render('<x-zygma-checkbox />'));
    }

    /**
     * En la celda (DUI-37), la casilla no tiene rótulo ni anillo: el foco es
     * de la celda y su recuadro es el único. Fuera del recorrido de Tab, y al
     * pulsarla el foco va a la celda, para que las flechas sigan moviéndola.
     * Lo que pone la celda —`x-model`, `aria-label`— llega al input.
     */
    public function test_en_la_celda_no_toma_el_foco_ni_lleva_anillo(): void
    {
        $html = Blade::render('<x-zygma-checkbox cell label="Frecuente" x-model="borrador" aria-label="Frecuente" />');

        $this->assertMatchesRegularExpression('/<input\s+type="checkbox"\s+tabindex="-1"/', $html);
        $this->assertStringContainsString('x-model="borrador"', $html);
        $this->assertStringContainsString('aria-label="Frecuente"', $html);
        $this->assertStringContainsString('x-on:mousedown.prevent="$el.parentElement.closest(\'[tabindex]\')?.focus()"', $html);
        $this->assertStringContainsString('flex size-4 items-center justify-center rounded border', $html);
        $this->assertStringNotContainsString('<label', $html);
        $this->assertStringNotContainsString('ring-', $html);
        $this->assertStringNotContainsString('sr-only', $html);
        $this->assertStringNotContainsString('id="', $html);
    }

    /**
     * El id sale del dato y del `value`: uno al azar cambiaba en cada render
     * y el morph de Livewire reemplazaba la casilla. Dos de un mismo array no
     * pueden compartirlo.
     */
    public function test_el_id_es_estable_y_distinto_en_un_array(): void
    {
        $html = Blade::render('<x-zygma-checkbox wire:model="permisos" value="ver" /><x-zygma-checkbox wire:model="permisos" value="crear" />');

        $this->assertStringContainsString('id="zygma-checkbox-permisos-ver"', $html);
        $this->assertStringContainsString('id="zygma-checkbox-permisos-crear"', $html);
        $this->assertStringContainsString('id="zygma-checkbox-permisos-ver"', Blade::render('<x-zygma-checkbox wire:model="permisos" value="ver" />'));
    }
}
