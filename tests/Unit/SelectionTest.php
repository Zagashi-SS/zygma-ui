<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Tests\TestCase;
use Illuminate\Support\Facades\Blade;

/**
 * `<x-zygma-selection>` (DUI-14): la barra de lo seleccionado en una tabla.
 * Lo que añade sobre juntar botones en un grupo es lo que se prueba aquí: el
 * contador con su plural, que se esconda sin selección y la equis que la
 * vacía cuando se le pide.
 */
class SelectionTest extends TestCase
{
    private function render(string $blade): string
    {
        return (string) preg_replace('/<style>.*?<\/style>/s', '', Blade::render($blade));
    }

    public function test_cuenta_lo_seleccionado_con_su_plural_y_lo_anuncia(): void
    {
        $this->app->setLocale('es');

        $ocho = $this->render('<x-zygma-selection :count="8"><x-zygma-btn variant="ghost">Asignar</x-zygma-btn></x-zygma-selection>');
        $this->assertStringContainsString('role="toolbar"', $ocho);
        $this->assertMatchesRegularExpression('/aria-live="polite"[^>]*>\s*8 seleccionados/', $ocho);
        $this->assertMatchesRegularExpression('/class="zygma-group[^"]*"[^>]*>\s*<button[^>]*>\s*Asignar/s', $ocho);

        $this->assertStringContainsString('1 seleccionado<', $this->render('<x-zygma-selection :count="1" />'));
    }

    /**
     * Sin selección se esconde pero sigue en el DOM: una región `aria-live`
     * que aparece de golpe no se anuncia, así que tiene que estar ahí antes.
     */
    public function test_sin_seleccion_se_esconde_sin_salir_del_dom(): void
    {
        $html = $this->render('<x-zygma-selection :count="0" />');

        $this->assertMatchesRegularExpression('/<div[^>]*role="toolbar"[^>]*\shidden[\s>]/', $html);
        $this->assertStringContainsString('aria-live="polite"', $html);
        $this->assertDoesNotMatchRegularExpression('/role="toolbar"[^>]*\shidden[\s>]/', $this->render('<x-zygma-selection :count="3" />'));
    }

    /** La equis solo si se le dice qué hacer: el paquete no inventa acciones. */
    public function test_la_equis_vacia_la_seleccion_con_la_accion_que_se_le_da(): void
    {
        $this->assertStringNotContainsString('wire:click', $this->render('<x-zygma-selection :count="2" />'));

        $html = $this->render('<x-zygma-selection :count="2" clear="limpiarSeleccion" />');
        $this->assertStringContainsString('wire:click="limpiarSeleccion"', $html);
        $this->assertStringContainsString('aria-label="'.__('zygma-ui::selection.clear').'"', $html);
    }
}
