<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Tests\TestCase;
use Illuminate\Support\Facades\Blade;

/**
 * `<x-zygma-delete>` se comprueba por lo que renderiza: el tono que sale del
 * desenlace, la forma del registro, la palabra con el botón cerrado y los
 * enganches de Livewire. Las hojas se quitan antes de afirmar sobre clases:
 * sus selectores también están en la página.
 */
class DeleteTest extends TestCase
{
    /**
     * Renderiza, deja los búferes como estaban y quita las hojas inyectadas.
     */
    private function render(string $blade): string
    {
        $nivel = ob_get_level();

        try {
            $html = Blade::render($blade);
        } finally {
            while (ob_get_level() > $nivel) {
                ob_end_clean();
            }
        }

        return (string) preg_replace('/<style[^>]*>.*?<\/style>/s', '', $html);
    }

    public function test_cerrado_no_pinta_nada(): void
    {
        $this->assertSame('', trim($this->render('<x-zygma-delete label="producto" />')));
    }

    public function test_para_siempre_es_rojo_con_su_titulo_sus_vinetas_y_la_vuelta_de_luz(): void
    {
        $html = $this->render(<<<'BLADE'
            <x-zygma-delete :open="true" label="producto" outcome="forever" title="Se borra para siempre"
                record="Producto de prueba" :points="['Nadie lo usa.', 'Esta acción no se puede deshacer.']" />
            BLADE);

        $this->assertStringContainsString('Se borra para siempre', $html);
        $this->assertStringContainsString('Producto de prueba', $html);
        $this->assertSame(2, substr_count($html, 'zygma-dialog-blink'));
        $this->assertStringContainsString('zygma-btn-danger', $html);
        $this->assertStringContainsString('class="zygma-dialog-sweep"', $html);
        $this->assertStringContainsString(e(__('zygma-ui::delete.confirm', ['label' => 'producto'])), $html);
    }

    public function test_a_la_papelera_es_ambar(): void
    {
        $html = $this->render('<x-zygma-delete :open="true" label="tienda" outcome="trash" record="Amazon" />');

        $this->assertStringContainsString('zygma-btn-warning', $html);
        $this->assertStringNotContainsString('zygma-btn-danger', $html);
    }

    /**
     * Lo que tiene marca va en cuadrado y una persona en círculo: la cápsula
     * sigue a la forma del avatar.
     */
    public function test_la_forma_del_registro_decide_la_capsula(): void
    {
        $cuadrado = $this->render('<x-zygma-delete :open="true" label="institución" record="Banorte" />');
        $redondo = $this->render('<x-zygma-delete :open="true" label="contacto" record="César Gómez" shape="round" />');

        $this->assertMatchesRegularExpression('/<span class="inline-flex[^"]*rounded-lg/', $cuadrado);
        $this->assertMatchesRegularExpression('/<span class="inline-flex[^"]*rounded-full/', $redondo);
    }

    /**
     * Sin desenlace ni título, el título es «Eliminar contacto»: la tabla que
     * solo archiva sigue funcionando.
     */
    public function test_sin_desenlace_el_titulo_es_eliminar_y_el_tono_rojo(): void
    {
        $html = $this->render('<x-zygma-delete :open="true" label="contacto" record="César Gómez" shape="round" />');

        $this->assertStringContainsString(e(__('zygma-ui::delete.title', ['label' => 'contacto'])), $html);
        $this->assertStringContainsString('zygma-btn-danger', $html);
        $this->assertStringNotContainsString('zygma-dialog-blink', $html);
    }

    /**
     * El botón nace deshabilitado y lo habilita la palabra, que se compara
     * en mayúsculas.
     */
    public function test_confirmar_nace_cerrado_hasta_la_palabra(): void
    {
        $html = $this->render('<x-zygma-delete :open="true" label="producto" word="borrar" />');

        $this->assertMatchesRegularExpression('/<button[^>]*\bdisabled\b[^>]*x-bind:disabled="! coincide\(\)"/', $html);
        $this->assertStringContainsString("objetivo: 'BORRAR'", $html);
        $this->assertStringContainsString("palabra: ''", $html);
    }

    public function test_los_enganches_de_livewire(): void
    {
        $html = $this->render(<<<'BLADE'
            <x-zygma-delete :open="true" label="producto" wire:model="deleteConfirmation" dismiss="cancelDelete" action="softDelete('7')" />
            BLADE);

        $this->assertStringContainsString("\$wire.entangle('deleteConfirmation')", $html);
        $this->assertStringContainsString('wire:click="cancelDelete"', $html);
        $this->assertStringContainsString('wire:click="softDelete(&#039;7&#039;)"', $html);
        $this->assertStringContainsString('x-on:keydown.escape.window="document.querySelector(\'dialog:modal\') || $wire.cancelDelete()"', $html);
    }
}
