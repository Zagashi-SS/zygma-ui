<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Tests\TestCase;
use Illuminate\Support\Facades\Blade;

/**
 * `<x-zygma-reveal>`: la onda que descubre una forma al pasar.
 *
 * Como en la trama, lo que se comprueba del script no es su salida —una
 * prueba de PHP no ve luz— sino las decisiones que se pierden con un
 * descuido y dejan el panel apagado sin que falle nada.
 */
class RevealTest extends TestCase
{
    private function render(string $blade): string
    {
        $nivel = ob_get_level();

        try {
            return Blade::render($blade);
        } finally {
            while (ob_get_level() > $nivel) {
                ob_end_clean();
            }
        }
    }

    private function js(): string
    {
        return (string) app('zygma-ui.reveal');
    }

    public function test_pinta_un_canvas_con_su_forma_y_sus_ajustes(): void
    {
        $html = $this->render('<x-zygma-reveal shape="/img/logo.svg" scale="0.6" fade="0.3" cycle="5000" />');

        $this->assertStringContainsString('data-zygma-reveal', $html);
        $this->assertStringContainsString('data-forma="/img/logo.svg"', $html);
        $this->assertStringContainsString('data-escala="0.6"', $html);
        $this->assertStringContainsString('data-cede="0.3"', $html);
        $this->assertStringContainsString('data-ciclo="5000"', $html);
    }

    /** Sin forma queda la onda sola, que sigue siendo fondo. */
    public function test_sin_forma_no_declara_ninguna(): void
    {
        $html = $this->render('<x-zygma-reveal />');

        $this->assertStringContainsString('data-zygma-reveal', $html);
        $this->assertStringNotContainsString('data-forma', $html);
        $this->assertStringContainsString('aria-hidden="true"', $html);
    }

    /**
     * El revelado va en tres tonos por tema, y no es un capricho: el oro no es
     * un color, es el salto de un cuerpo oscuro a un filo pálido. Medido sobre
     * el render, un dorado plano sobre papel claro da 1.1:1 —invisible— y ese
     * mismo dorado como filo sobre la brasa da 5.4:1.
     */
    public function test_el_revelado_va_en_tres_tonos_por_tema(): void
    {
        $html = $this->render('<x-zygma-reveal shape="/a.svg" />');

        foreach (['borde', 'revelado', 'nucleo'] as $capa) {
            $this->assertStringContainsString("data-$capa=", $html, "falta el tono $capa");
            $this->assertStringContainsString("data-$capa-claro=", $html, "falta el tono $capa en claro");
        }

        // El filo pálido existe en los dos temas: es lo que hace el oro.
        $this->assertStringContainsString('data-nucleo="255,245,238"', $html);
        $this->assertStringContainsString('data-nucleo-claro="255,213,131"', $html);
    }

    /**
     * El bucle no tiene costura, y no por salir de la pantalla: el degradado
     * empieza y acaba en el tono base, así que en los dos extremos del
     * recorrido la marca se ve exactamente igual.
     *
     * Antes la banda tenía que irse del panel entero para cerrar, y eso valía
     * dos tercios del viaje con el panel vacío.
     */
    public function test_el_bucle_se_cierra_sin_salto(): void
    {
        $js = $this->js();

        $this->assertStringContainsString('luz.addColorStop(0, `rgba(${borde},${base})`)', $js, 'el degradado dejó de arrancar en el tono base');
        $this->assertStringContainsString('luz.addColorStop(1, `rgba(${borde},${base})`)', $js, 'el degradado dejó de terminar en el tono base');
        $this->assertStringContainsString('(ahora - inicio) % ciclo', $js, 'la fase volvió a contar desde la navegación');
    }

    /**
     * El recorrido sale de la caja de la MARCA y no del panel: es lo que
     * mantiene la luz cerca de lo que tiene que enseñar.
     *
     * Atado al panel, el brillo se pasaba la mayor parte del ciclo lejos del
     * logotipo, y como el panel es mucho más ancho que la marca, cuanto más
     * grande la pantalla peor se veía.
     */
    public function test_el_recorrido_sale_de_la_caja_de_la_marca(): void
    {
        $js = $this->js();

        $this->assertStringContainsString('x0 = formaX + wr - ((1 - BASE_HASTA) * D)', $js, 'el recorrido volvió a atarse al panel');
        $this->assertStringContainsString('x1 = formaX + lado + wr + (lado * dy - BASE_HASTA * D)', $js);

        // Y el mismo número gobierna los topes del degradado. Con dos
        // constantes distintas el bucle salta un filo de luz al reiniciar, o
        // el brillo se va más lejos de la marca de lo que hace falta.
        $this->assertStringContainsString('luz.addColorStop(BASE_HASTA,', $js, 'el degradado y el recorrido se desataron');
        $this->assertStringContainsString('luz.addColorStop(1 - BASE_HASTA,', $js);
        $this->assertStringContainsString('wr = lado * ANCHO_BRILLO', $js, 'el brillo volvió a medirse contra el panel');
        $this->assertStringNotContainsString('ancho * ANCHO', $js, 'volvió una medida relativa al panel');
    }

    /**
     * El brillo existe SOLO dentro de la marca. Nada se pinta fuera del
     * recorte: el panel de detrás tiene que verse tal cual, o la pieza vuelve
     * a leerse como un bloque pegado al lado del formulario.
     */
    public function test_nada_se_pinta_fuera_de_la_marca(): void
    {
        $js = $this->js();

        $this->assertStringContainsString("globalCompositeOperation = 'destination-in'", $js);

        // El único fillRect que va directo al lienzo visible es ninguno: todo
        // se compone en la capa auxiliar y llega recortado.
        $this->assertStringNotContainsString('ctx.fillRect', str_replace('cctx.fillRect', '', $js), 'algo volvió a pintarse fuera del recorte');

        // Y el pie cede borrando la marca, no tapándola con una banda de papel
        // que sobre un panel sin fondo propio se vería como un parche.
        $this->assertStringContainsString("globalCompositeOperation = 'destination-out'", $js);
    }

    /**
     * Detenido por preferencia del sistema, el brillo no desaparece: se queda
     * en el centro de la marca, que es donde más dice.
     */
    public function test_con_movimiento_reducido_la_onda_se_para_sobre_la_forma(): void
    {
        $js = $this->js();

        $this->assertStringContainsString("addEventListener('change'", $js);
        $this->assertStringNotContainsString('const quieto', $js);

        // Y se para donde la marca se ve ENTERA, que se calcula. Fijarlo en la
        // mitad del ciclo parecía lo mismo y no lo era: con el degradado
        // inclinado, el centro de la caja cae a media intensidad.
        $this->assertStringContainsString('xReposo = formaX + lado / 2 + wr', $js);
        $this->assertStringContainsString('? xReposo', $js);
        $this->assertStringNotContainsString('quieto ? 0.5', $js, 'la pose de reposo volvió a fijarse a ojo');
    }
}
