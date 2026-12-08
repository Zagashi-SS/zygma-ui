<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Tests\TestCase;
use Illuminate\Support\Facades\Blade;

/**
 * El tooltip (DUI-85). `data-tooltip` lo emiten varias piezas del paquete
 * —el motivo de un interruptor bloqueado, una opción del riel— y hasta ahora
 * lo pintaba la aplicación. `<x-zygma-tooltips>` lo trae el paquete, y
 * `<x-zygma-tooltip>` es el «?» junto a un rótulo.
 */
class TooltipTest extends TestCase
{
    /**
     * Una sola burbuja para toda la página, en la capa superior: un
     * `popover` no lo recorta ningún ancestro con `overflow`, que era por lo
     * que la app de origen lo montaba en el `body` a mano.
     */
    public function test_el_motor_monta_una_burbuja_en_la_capa_superior_con_su_script(): void
    {
        $html = Blade::render('<x-zygma-tooltips />');

        $this->assertMatchesRegularExpression('/<div[^>]*id="zygma-tooltip"[^>]*>/', $html);
        preg_match('/<div[^>]*id="zygma-tooltip"[^>]*>/', $html, $burbuja);
        $this->assertStringContainsString('popover="manual"', $burbuja[0]);
        $this->assertStringContainsString('role="tooltip"', $burbuja[0]);
        $this->assertStringContainsString('.zygma-tooltip', $html);
        $this->assertStringContainsString('[data-tooltip]', $html);
    }

    /**
     * El script cubre lo que al de la app de origen le faltaba: el foco con teclado,
     * Escape, la burbuja sobre la que se puede pasar el puntero (WCAG 1.4.13)
     * y el nombre o la descripción para el lector antes de cualquier gesto.
     */
    public function test_el_script_atiende_al_teclado_a_escape_y_al_lector(): void
    {
        $js = (string) file_get_contents(__DIR__.'/../../resources/js/zygma-tooltips.js');

        foreach (['focusin', 'focusout', '"Escape"', 'showPopover', 'hidePopover', 'aria-description', 'aria-label', 'data-tooltip-toggle', 'data-tooltip-position', 'MutationObserver'] as $pieza) {
            $this->assertStringContainsString($pieza, $js, "falta $pieza");
        }
    }

    /**
     * El «?» es un botón que no envía el formulario. Su nombre es el texto:
     * su único trabajo es decirlo, y así el lector lo dice sin abrir nada.
     * Al tocarlo se queda abierto, que es como se lee en un celular.
     */
    public function test_el_signo_de_ayuda_es_un_boton_que_dice_su_texto(): void
    {
        $html = Blade::render('<x-zygma-tooltip text="Visible en el detalle del producto" />');

        $this->assertStringContainsString('type="button"', $html);
        $this->assertStringContainsString('data-tooltip="Visible en el detalle del producto"', $html);
        $this->assertStringContainsString('aria-label="Visible en el detalle del producto"', $html);
        $this->assertStringContainsString('data-tooltip-toggle', $html);

        $conNombre = Blade::render('<x-zygma-tooltip text="Lo que se pinta si el valor es cero" label="Ayuda de la etiqueta en cero" position="left" class="ms-1" />');
        $this->assertStringContainsString('aria-label="Ayuda de la etiqueta en cero"', $conNombre);
        $this->assertStringContainsString('data-tooltip-position="left"', $conNombre);
        $this->assertMatchesRegularExpression('/<button[^>]*class="[^"]*\bms-1\b/', $conNombre);
    }

    /** El texto llega de una variable: se escapa como cualquier atributo. */
    public function test_el_texto_se_escapa(): void
    {
        $html = Blade::render('<x-zygma-tooltip :text="$t" />', ['t' => '"><script>alert(1)</script>']);

        $this->assertStringNotContainsString('<script>alert(1)', $html);
    }
}
