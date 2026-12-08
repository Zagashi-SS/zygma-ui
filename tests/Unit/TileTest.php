<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Tests\TestCase;
use Illuminate\Support\Facades\Blade;

/**
 * `<x-zygma-tile>` se comprueba por su contrato, que tiene tres mitades que
 * fallan en silencio: el icono que incrusta por tono, el que acepta por slot,
 * y lo que anuncia a un lector de pantalla.
 */
class TileTest extends TestCase
{
    private function render(string $blade): string
    {
        return Blade::render($blade);
    }

    /**
     * El marcado sin la hoja. `Blade::render` vacía el registro de `@once` al
     * terminar, así que cada render trae el `<style>` entero, y sus selectores
     * y comentarios harían pasar —o fallar— cualquier búsqueda de subcadena.
     */
    private function marcado(string $blade): string
    {
        return (string) preg_replace('/<style>.*?<\/style>/s', '', $this->render($blade));
    }

    /** Lo de dentro del azulejo, para comparar iconos sin arrastrar clases. */
    private function icono(string $html): string
    {
        preg_match('/<svg.*?<\/svg>/s', $html, $m);

        return $m[0] ?? '';
    }

    /**
     * Un distintivo que no distingue no distingue nada: los cuatro tonos y el
     * neutro incrustan cinco iconos distintos.
     */
    public function test_cada_tono_incrusta_un_icono_distinto(): void
    {
        $vistos = [];

        foreach (['danger', 'warning', 'info', 'success'] as $tono) {
            $vistos[] = $this->icono($this->render('<x-zygma-tile tone="'.$tono.'" />'));
        }
        $vistos[] = $this->icono($this->render('<x-zygma-tile />'));

        $this->assertCount(5, array_filter($vistos));
        $this->assertCount(5, array_unique($vistos), 'dos tonos pintan el mismo icono');
    }

    /**
     * El color va por clase de texto y todo lo demás —borde, tinte, halo— lo
     * deriva la hoja de `currentColor`. Si la clase falta, el azulejo sale
     * gris entero y ningún test que mire el icono se entera.
     */
    public function test_el_tono_es_una_clase_de_texto_escrita_entera(): void
    {
        $this->assertStringContainsString('text-warning', $this->marcado('<x-zygma-tile tone="warning" />'));
        $this->assertStringNotContainsString('text-danger', $this->marcado('<x-zygma-tile />'));
    }

    /**
     * Sin tono no se escribe ninguna utilidad de color: el neutro lo da la
     * hoja en la capa `components`, y así la clase que traiga el consumidor
     * —la marca en `text-(--ui-primary-500)`— no compite con nada.
     */
    public function test_sin_tono_la_clase_de_color_del_consumidor_no_compite(): void
    {
        $neutro = $this->marcado('<x-zygma-tile />');
        $this->assertStringNotContainsString('text-content-muted', $neutro);

        $marca = $this->marcado('<x-zygma-tile class="text-(--ui-primary-500)" />');
        $this->assertStringContainsString('text-(--ui-primary-500)', $marca);
        $this->assertStringNotContainsString('text-content', $marca);
    }

    public function test_el_slot_sustituye_al_icono_incrustado(): void
    {
        $html = $this->marcado('<x-zygma-tile tone="info"><svg id="mio"></svg></x-zygma-tile>');

        $this->assertStringContainsString('<svg id="mio"></svg>', $html);
        // El trazo del icono de `info`, que no tiene que estar.
        $this->assertStringNotContainsString('M12 16v-4', $html);
    }

    /**
     * Un slot con sólo espacio —lo que deja `@isset($icon){{ $icon }}@endisset`
     * cuando no hay icono— no cuenta como icono: sale el incrustado.
     */
    public function test_un_slot_en_blanco_no_deja_la_caja_vacia(): void
    {
        $html = $this->render("<x-zygma-tile tone=\"info\">\n    \n</x-zygma-tile>");

        $this->assertStringContainsString('M12 16v-4', $html);
    }

    public function test_halo_y_latido_van_apagados_y_se_encienden_por_prop(): void
    {
        $quieto = $this->marcado('<x-zygma-tile tone="danger" />');
        $this->assertStringNotContainsString('zygma-tile-halo', $quieto);
        $this->assertStringNotContainsString('zygma-tile-pulse', $quieto);

        $vivo = $this->marcado('<x-zygma-tile tone="danger" halo pulse />');
        $this->assertStringContainsString('zygma-tile-halo', $vivo);
        $this->assertStringContainsString('zygma-tile-pulse', $vivo);
    }

    /**
     * Sin rótulo es decoración: el texto de al lado ya dice lo que el azulejo
     * dice con color. Con rótulo es una imagen con nombre.
     */
    public function test_sin_rotulo_se_esconde_y_con_rotulo_se_anuncia(): void
    {
        $this->assertStringContainsString('aria-hidden="true"', $this->render('<x-zygma-tile tone="info" />'));

        $html = $this->render('<x-zygma-tile tone="info" label="Aviso" />');
        $this->assertStringContainsString('role="img"', $html);
        $this->assertStringContainsString('aria-label="Aviso"', $html);
    }

    public function test_los_tamanos_son_clases_escritas_enteras(): void
    {
        $this->assertStringContainsString('zygma-tile-sm size-8', $this->render('<x-zygma-tile size="sm" />'));
        $this->assertStringContainsString('zygma-tile-md size-9', $this->render('<x-zygma-tile />'));
        $this->assertStringContainsString('zygma-tile-lg size-14', $this->render('<x-zygma-tile size="lg" />'));
    }

    /**
     * La luz sale de la esquina superior izquierda salvo que se pida otra
     * cosa, y sólo entonces se escriben las variables: las de por defecto ya
     * las pone la hoja.
     */
    public function test_la_luz_se_mueve_por_prop(): void
    {
        $this->assertStringNotContainsString('--zygma-tile-x', $this->marcado('<x-zygma-tile tone="info" />'));
        $this->assertStringNotContainsString('--zygma-tile-x', $this->marcado('<x-zygma-tile tone="info" light="top-left" />'));
        $this->assertStringContainsString('--zygma-tile-x: 50%; --zygma-tile-y: 38%', $this->marcado('<x-zygma-tile tone="info" light="center" />'));
    }

    /**
     * El relieve: en claro el color va al espejo de la luz, empujado hacia el
     * borde, y el canto al lado de donde viene. Se comprueba con una esquina
     * que no es la de por defecto, para que un espejo que sólo invierta un eje
     * —o que no empuje— no pase.
     */
    public function test_cada_luz_trae_su_espejo_y_su_lado(): void
    {
        $html = $this->marcado('<x-zygma-tile tone="info" light="top-right" />');

        $this->assertStringContainsString('--zygma-tile-mx: 10.8%; --zygma-tile-my: 89.2%', $html);
        $this->assertStringContainsString('--zygma-tile-lx: 1; --zygma-tile-ly: -1', $html);
    }

    public function test_el_movimiento_es_uno_y_de_una_lista_cerrada(): void
    {
        $this->assertStringNotContainsString('zygma-tile-beam', $this->marcado('<x-zygma-tile tone="info" />'));
        $this->assertStringContainsString('zygma-tile-beam', $this->marcado('<x-zygma-tile tone="info" effect="beam" />'));
        $this->assertStringContainsString('zygma-tile-comet', $this->marcado('<x-zygma-tile tone="info" effect="comet" />'));
        $this->assertStringContainsString('zygma-tile-lava', $this->marcado('<x-zygma-tile tone="info" effect="lava" />'));

        // Un nombre que no está en la lista no inventa una clase.
        $this->assertStringNotContainsString('zygma-tile-fuego', $this->marcado('<x-zygma-tile tone="info" effect="fuego" />'));
    }

    public function test_la_hoja_va_una_sola_vez(): void
    {
        $html = $this->render('<x-zygma-tile tone="info" /><x-zygma-tile tone="danger" />');

        // `.zygma-tile-sm {` y no `.zygma-tile {`: este aparece dos veces, una en la capa.
        $this->assertSame(1, substr_count($html, '.zygma-tile-sm {'));
    }

    /**
     * Redondo es un círculo con su aro, y la luz arriba al centro: con la de la
     * esquina, en un círculo el tinte se leía torcido. Un `light` explícito
     * sigue mandando.
     */
    public function test_redondo_es_un_circulo_con_la_luz_arriba(): void
    {
        $redondo = $this->marcado('<x-zygma-tile round />');

        $this->assertStringContainsString('zygma-tile-round rounded-full', $redondo);
        $this->assertStringNotContainsString('rounded-xl', $redondo);
        $this->assertStringContainsString('--zygma-tile-x: 50%; --zygma-tile-y: 18%;', $redondo);

        $this->assertStringContainsString('--zygma-tile-x: 82%', $this->marcado('<x-zygma-tile round light="right" />'));
        $this->assertStringNotContainsString('--zygma-tile-x', $this->marcado('<x-zygma-tile />'));
        $this->assertStringNotContainsString('zygma-tile-round', $this->marcado('<x-zygma-tile />'));
    }

    /**
     * Sin `tone` ni `effect` no hay clase de color ni de movimiento, y no
     * deben ir como clave de un arreglo: PHP 8.5 depreca la clave null, y en
     * un flujo con 36 nodos sin tipo salía 72 veces (DUI-73).
     */
    public function test_sin_tono_ni_efecto_no_avisa_de_deprecacion(): void
    {
        set_error_handler(function (int $nivel, string $mensaje): never {
            throw new \ErrorException($mensaje, 0, $nivel);
        }, E_DEPRECATED | E_USER_DEPRECATED);

        // El dato sin tono y el avatar sin fondo usaban el mismo patrón.
        try {
            $html = Blade::render('<x-zygma-tile>x</x-zygma-tile>');
            Blade::render('<x-zygma-stat label="Saldo" value="1,250.00" />');
            Blade::render('<x-zygma-avatar name="Ana Torres" />');
        } finally {
            restore_error_handler();
        }

        $this->assertStringContainsString('zygma-tile', $html);
        $conTodo = Blade::render('<x-zygma-tile tone="success" effect="beam">x</x-zygma-tile>');
        $this->assertMatchesRegularExpression('/class="[^"]*\btext-success\b/', $conTodo);
        $this->assertMatchesRegularExpression('/class="[^"]*zygma-tile-beam/', $conTodo);
    }
}
