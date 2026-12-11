<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Tests\TestCase;
use Illuminate\Support\Facades\Blade;

/**
 * `<x-zygma-choice>` se comprueba por lo que renderiza: el input nativo que
 * lleva, a dónde va `wire:model`, el tono de lo encendido y el bloqueo con
 * su motivo. Las clases del tono viven en la tarjeta; no hay hoja que
 * quitar.
 */
class ChoiceTest extends TestCase
{
    public function test_sin_value_es_un_checkbox_y_el_wire_model_va_al_input(): void
    {
        $html = Blade::render('<x-zygma-choice title="Desechable" hint="Para un solo pago" wire:model="form.is_disposable" />');

        $this->assertMatchesRegularExpression('/<input type="checkbox" class="sr-only"[^>]*wire:model="form.is_disposable"/s', $html);
        $this->assertStringContainsString('title="Para un solo pago"', $html);
        $this->assertStringContainsString('Desechable', $html);
    }

    public function test_con_value_es_una_opcion_de_un_grupo(): void
    {
        $html = Blade::render('<x-zygma-choice title="Banco" value="bank" name="tipo" tone="primary" checked />');

        $this->assertMatchesRegularExpression('/<input type="radio" class="sr-only"\s+name="tipo"\s+value="bank"\s+checked/', $html);
        $this->assertStringContainsString('has-checked:border-primary-500/50', $html);
    }

    public function test_el_tono_pinta_lo_encendido(): void
    {
        $html = Blade::render('<x-zygma-choice title="Desechable" tone="warning" />');

        $this->assertStringContainsString('has-checked:from-warning/8', $html);
        $this->assertStringContainsString('group-has-checked:bg-warning', $html);
        $this->assertStringNotContainsString('has-checked:from-success/8', $html);
    }

    public function test_bloqueada_no_se_cambia_y_dice_por_que(): void
    {
        $html = Blade::render('<x-zygma-choice title="Activa" locked="Primero activa la cuenta" />');

        $this->assertMatchesRegularExpression('/<input[^>]*aria-disabled="true"\s+aria-description="Primero activa la cuenta"\s+onclick="return false"/s', $html);
        $this->assertStringContainsString('data-tooltip="Primero activa la cuenta"', $html);
        $this->assertStringContainsString('cursor-not-allowed', $html);
    }

    /** Sin icono (o sin `svg()`), el azulejo lleva la inicial del título. */
    public function test_sin_icono_el_azulejo_lleva_la_inicial(): void
    {
        $html = Blade::render('<x-zygma-choice title="desechable" />');

        $this->assertMatchesRegularExpression('/aria-hidden="true">\s*D\s*<\/span>/', $html);
    }
}
