<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Tests\TestCase;
use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * `<x-zygma-switch>` (DUI-70): el estado sale de `aria-checked`, el nombre no
 * cambia con el estado, bloqueado dice por qué y no deja pasar el clic, y en
 * una celda deja el foco y las teclas a la celda.
 */
class SwitchTest extends TestCase
{
    private function render(string $blade): string
    {
        return Blade::render($blade);
    }

    public function test_es_un_interruptor_con_el_estado_que_le_dan(): void
    {
        $encendido = $this->render('<x-zygma-switch checked on="Activo" off="Fuera de circulación" />');
        $apagado = $this->render('<x-zygma-switch on="Activo" off="Fuera de circulación" />');

        $this->assertStringContainsString('role="switch"', $encendido);
        $this->assertStringContainsString('type="button"', $encendido);
        $this->assertStringContainsString('aria-checked="true"', $encendido);
        $this->assertStringContainsString('aria-checked="false"', $apagado);
    }

    /** El nombre es `on` en los dos estados: el que cambia es el rótulo, que el lector no lee. */
    public function test_el_nombre_no_cambia_con_el_estado(): void
    {
        $html = $this->render('<x-zygma-switch on="Activo" off="Fuera de circulación" />');

        $this->assertStringContainsString('aria-label="Activo"', $html);
        $this->assertStringContainsString('<span aria-hidden="true" class="min-w-0 truncate', $html);
        $this->assertStringContainsString('Fuera de circulación', $html);

        $this->assertStringContainsString(
            'aria-label="Estado de Lucía Herrera"',
            $this->render('<x-zygma-switch label="Estado de Lucía Herrera" on="Activo" />'),
        );
    }

    public function test_deja_pasar_el_clic_y_los_atributos(): void
    {
        $html = $this->render('<x-zygma-switch on="Activo" wire:click="alternar(7)" wire:key="estado-7" class="ms-2" />');

        $this->assertStringContainsString('wire:click="alternar(7)"', $html);
        $this->assertStringContainsString('wire:key="estado-7"', $html);
        $this->assertStringContainsString('ms-2', $html);
        $this->assertStringNotContainsString('aria-disabled', $html);
    }

    /**
     * Bloqueado sigue en Tab, que es como el lector llega al motivo; el clic
     * no llega ni al servidor ni a Alpine. El resto de atributos sí.
     */
    public function test_bloqueado_dice_por_que_y_no_deja_pasar_el_clic(): void
    {
        $html = $this->render('<x-zygma-switch on="Activo" locked="Primero activa a Lucía Herrera" wire:click="alternar(7)" x-on:click="abierto = true" @click="otro()" wire:key="estado-7" />');

        $this->assertStringContainsString('aria-disabled="true"', $html);
        $this->assertStringContainsString('data-tooltip="Primero activa a Lucía Herrera"', $html);
        $this->assertStringContainsString('aria-description="Primero activa a Lucía Herrera"', $html);
        $this->assertStringNotContainsString('wire:click', $html);
        $this->assertStringNotContainsString('x-on:click', $html);
        $this->assertStringNotContainsString('@click', $html);
        $this->assertStringContainsString('wire:key="estado-7"', $html);
        $this->assertStringNotContainsString(' disabled', $html);
    }

    public function test_el_motivo_se_escapa(): void
    {
        $html = $this->render('<x-zygma-switch on="Activo" locked=\'"><script>alert(1)</script>\' />');

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
    }

    /**
     * En la celda, el foco es de la celda: fuera de Tab, sin anillo, y
     * Espacio o Enter de la celda lo pulsan. Y la celda entera es el
     * control: el `::before` del botón la cubre.
     */
    public function test_en_una_celda_deja_el_foco_y_las_teclas_a_la_celda(): void
    {
        $celda = $this->render('<x-zygma-switch cell on="Activo" />');
        $suelto = $this->render('<x-zygma-switch on="Activo" />');

        $this->assertStringContainsString('tabindex="-1"', $celda);
        $this->assertStringContainsString('closest(&#039;[data-celda]&#039;)', $celda);
        $this->assertStringContainsString('x-on:mousedown.prevent', $celda);
        $this->assertStringNotContainsString('group-focus-visible/switch:ring-2', $celda);
        $this->assertStringContainsString('before:absolute before:inset-0', $celda);

        $this->assertStringNotContainsString('tabindex', $suelto);
        $this->assertStringNotContainsString('data-celda', $suelto);
        $this->assertStringContainsString('group-focus-visible/switch:ring-2', $suelto);
        $this->assertStringNotContainsString('before:inset-0', $suelto);
    }

    /** @return array<string, array{string, list<string>}> */
    public static function colores(): array
    {
        return [
            'sin color, success' => ['', ['group-aria-checked/switch:to-success', 'aria-checked:before:from-success/11']],
            'ámbar' => ['color="amber"', ['group-aria-checked/switch:to-amber-500', 'aria-checked:before:from-amber-500/11']],
            'morado' => ['color="purple"', ['group-aria-checked/switch:to-purple-500', 'aria-checked:before:from-purple-500/11']],
            'cyan' => ['color="cyan"', ['group-aria-checked/switch:to-cyan-500', 'aria-checked:before:from-cyan-500/11']],
            'uno que no existe cae en success' => ['color="fucsia"', ['group-aria-checked/switch:to-success', 'aria-checked:before:from-success/11']],
        ];
    }

    /**
     * El color (DUI-84) es la identidad de la opción en su pantalla, como el
     * ámbar de «Con intereses» en un diferido: pinta el riel con su degradado
     * y, en una celda, el aro y el tinte que se desvanece. Las clases van
     * enteras, o Tailwind no las compila.
     *
     * @param  list<string>  $clases
     */
    #[DataProvider('colores')]
    public function test_el_color_pinta_el_riel_y_el_tinte(string $color, array $clases): void
    {
        $suelto = $this->render('<x-zygma-switch on="Con intereses" '.$color.' />');
        $celda = $this->render('<x-zygma-switch cell on="Con intereses" '.$color.' />');

        $this->assertStringContainsString('group-aria-checked/switch:bg-linear-to-b', $suelto);
        $this->assertStringContainsString($clases[0], $suelto);
        $this->assertStringContainsString($clases[1], $celda);
    }

    /**
     * Con `wire:model` o `x-model` es el interruptor de un formulario
     * (DUI-84): Alpine lleva el estado con `x-modelable`, así que el clic lo
     * cambia y el servidor lo recibe como cualquier campo. Bloqueado, el clic
     * no lo mueve.
     */
    public function test_con_wire_model_lleva_el_estado_alpine(): void
    {
        $html = $this->render('<x-zygma-switch on="Con intereses" wire:model.live="form.has_interest" />');

        $this->assertStringContainsString('x-modelable="on"', $html);
        $this->assertStringContainsString('wire:model.live="form.has_interest"', $html);
        // El estado es de Alpine: el morph no pisa el botón con el del servidor.
        $this->assertStringContainsString('wire:ignore.self', $html);
        $this->assertStringContainsString("x-bind:aria-checked=\"on ? 'true' : 'false'\"", $html);
        $this->assertStringContainsString('x-on:click="on = ! on"', $html);

        $this->assertStringContainsString('x-modelable="on"', $this->render('<x-zygma-switch on="Diario" x-model="diario" />'));

        $bloqueado = $this->render('<x-zygma-switch on="Con intereses" wire:model="form.has_interest" locked="Primero elige la tarjeta" />');
        $this->assertStringContainsString('x-modelable="on"', $bloqueado);
        $this->assertStringNotContainsString('x-on:click="on = ! on"', $bloqueado);

        $suelto = $this->render('<x-zygma-switch on="Activo" wire:click="alternar" />');
        $this->assertStringNotContainsString('x-modelable', $suelto);
        $this->assertStringNotContainsString('x-bind:aria-checked', $suelto);
        $this->assertStringNotContainsString('wire:ignore.self', $suelto);
    }

    /** En una celda enlazada, el estado de Alpine convive con el oyente de teclas. */
    public function test_en_una_celda_enlazada_conserva_las_teclas(): void
    {
        $html = $this->render('<x-zygma-switch cell on="Activo" x-model="borrador" />');

        $this->assertStringContainsString('x-modelable="on"', $html);
        $this->assertStringContainsString('closest(&#039;[data-celda]&#039;)', $html);
        $this->assertSame(1, substr_count($html, 'x-data='));
    }

    /**
     * La opción de un formulario (DUI-84), como las de un diferido en
     * la app de origen: título, pista, icono y el interruptor a la derecha, y la fila
     * se tiñe de su color con un degradado que se desvanece. Lo que va en el
     * slot sale al encenderla. El enlace va a la fila, que es quien sabe si
     * está encendida, y el interruptor lo sigue con `x-model`.
     */
    public function test_la_opcion_pinta_su_fila_y_enlaza_el_interruptor(): void
    {
        $html = $this->render('<x-zygma-switch.option title="Con intereses" hint="Meses con interés + IVA" color="amber" wire:model.live="form.has_interest"><p>Campos</p></x-zygma-switch.option>');

        $this->assertMatchesRegularExpression('/<div[^>]*x-modelable="abierta"[^>]*wire:model\.live="form\.has_interest"|<div[^>]*wire:model\.live="form\.has_interest"[^>]*x-modelable="abierta"/', $html);
        $this->assertStringContainsString('bg-linear-to-r from-amber-500/6 to-transparent', $html);
        $this->assertMatchesRegularExpression('/<div\s+wire:ignore\.self\s+x-data="\{ abierta:/', $html);
        $this->assertStringContainsString('Con intereses', $html);
        $this->assertStringContainsString('Meses con interés + IVA', $html);

        // El interruptor sigue a la fila, con el título de nombre y el color de la opción.
        $this->assertMatchesRegularExpression('/<button[^>]*role="switch"[^>]*>/s', $html);
        preg_match('/<button[^>]*role="switch"[^>]*>/s', $html, $boton);
        $this->assertStringContainsString('aria-label="Con intereses"', $boton[0]);
        $this->assertStringContainsString('x-modelable="on"', $boton[0]);
        $this->assertStringContainsString('x-model="abierta"', $html);
        $this->assertStringContainsString('group-aria-checked/switch:to-amber-500', $html);
        $this->assertSame(1, substr_count($html, 'wire:model'), 'el enlace va solo a la fila');

        $this->assertMatchesRegularExpression('/x-show="abierta"[^>]*>\s*<p>Campos<\/p>/', $html);
        $this->assertStringNotContainsString('x-show="abierta"', $this->render('<x-zygma-switch.option title="Diario" wire:model="diario" />'));
    }
}
