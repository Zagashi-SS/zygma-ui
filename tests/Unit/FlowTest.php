<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Tests\TestCase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;

/**
 * `<x-zygma-flow>` se comprueba por dos cosas que no se ven leyéndolo.
 *
 * La primera es el icono: es el único punto donde el componente acepta marcado
 * de quien lo usa, y el contrato —un `Htmlable` pasa sin escapar, un texto se
 * escapa (DUI-2)— se rompe en silencio, porque un icono escapado sale como
 * texto plano dentro de una caja que por lo demás está bien.
 *
 * La segunda es el orden de los scripts. Este componente empaqueta dagre, y el
 * cerebro lo usa en cuanto Alpine arranca: si alguien invierte las dos líneas
 * del bloque, el visor muere con `dagre is not defined` y ningún test que mire
 * el HTML renderizado se entera.
 */
class FlowTest extends TestCase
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

    /** El marcado sin hojas ni scripts: ver la nota de `TileTest::marcado`. */
    private function marcado(string $blade): string
    {
        return (string) preg_replace('/<(style|script)>.*?<\/\1>/s', '', $this->render($blade));
    }

    /**
     * Un flujo mínimo: dos nodos y la arista que los une.
     */
    private function flujo(
        string $atributos = '',
        ?string $icono = null,
        string $extra = '',
        string $arista = "['desde' => 'a', 'hasta' => 'b']",
    ): string {
        $iconoPhp = $icono ?? 'null';

        return <<<BLADE
        <x-zygma-flow
            :nodos="[
                ['id' => 'a', 'titulo' => 'Empieza', 'icono' => {$iconoPhp}, 'tipo' => 'evento'{$extra}],
                ['id' => 'b', 'titulo' => 'Acaba'],
            ]"
            :aristas="[{$arista}]"
            {$atributos}
        />
        BLADE;
    }

    public function test_dibuja_una_arista_por_enlace_con_su_propio_marcador(): void
    {
        $html = $this->render($this->flujo());

        $this->assertSame(1, substr_count($html, 'marker-end="url(#zygma-punta-'));
    }

    /**
     * Dos lienzos en la misma página no pueden compartir el id del marcador:
     * el navegador resolvería los dos `url(#…)` contra el primero, y el color
     * de la punta dejaría de seguir a su línea.
     */
    public function test_cada_lienzo_tiene_su_propio_id_de_marcador(): void
    {
        $html = $this->render($this->flujo().$this->flujo());

        preg_match_all('/id="(zygma-punta-[a-z0-9.]+)"/', $html, $encontrados);

        $this->assertCount(2, $encontrados[1]);
        $this->assertCount(2, array_unique($encontrados[1]));
    }

    /**
     * El icono lo aporta quien escribe el flujo, así que llega como marcado y
     * se pinta tal cual. `svg()` de blade-icons devuelve un `Htmlable`, que es
     * el caso normal; un `HtmlString` es la misma clase de objeto sin arrastrar
     * el paquete de iconos a las pruebas de este.
     */
    public function test_pinta_el_icono_del_nodo_sin_escaparlo(): void
    {
        app()->instance('icono.prueba', new HtmlString('<svg data-mio="1"></svg>'));

        $html = $this->render($this->flujo(icono: "app('icono.prueba')"));

        $this->assertStringContainsString('<svg data-mio="1"></svg>', $html);
        $this->assertStringNotContainsString('&lt;svg data-mio', $html);
    }

    /**
     * Un icono en texto se escapa, como `{{ }}`: si pasara tal cual, un texto
     * del usuario usado como icono sería un XSS (DUI-2). El marcado en texto
     * se pide con `new HtmlString(...)`.
     */
    public function test_un_icono_en_texto_se_escapa(): void
    {
        $html = $this->marcado($this->flujo(icono: "'<img src=x onerror=alert(1)>'"));

        $this->assertStringNotContainsString('<img src=x', $html);
        $this->assertStringContainsString('&lt;img src=x onerror=alert(1)&gt;', $html);
    }

    /**
     * Sin icono no queda hueco: el componente incrusta su propio disco, que es
     * la mitad de la regla —lo que el consumidor no elige, lo pone el paquete—.
     */
    public function test_un_nodo_sin_icono_sale_con_el_disco_incrustado(): void
    {
        $html = $this->render($this->flujo());

        $this->assertStringContainsString('<circle cx="12" cy="12" r="10"/>', $html);
    }

    /**
     * Dagre tiene que estar definido antes de que el cerebro se registre.
     */
    public function test_inyecta_dagre_antes_que_el_cerebro(): void
    {
        $html = $this->render($this->flujo());

        $dagre = strpos($html, 'var dagre=');
        $cerebro = strpos($html, "Alpine.data('zygmaFlow'");

        $this->assertIsInt($dagre, 'dagre no se inyecta en la página.');
        $this->assertIsInt($cerebro, 'el cerebro del flujo no se inyecta en la página.');
        $this->assertLessThan($cerebro, $dagre);
    }

    /**
     * Son 17 KB: dos flujos en la misma página que los paguen dos veces es la
     * forma en que esta decisión se estropea sin que nadie lo note.
     */
    public function test_los_assets_van_una_sola_vez_por_muchos_flujos_que_haya(): void
    {
        $html = $this->render($this->flujo().$this->flujo().$this->flujo());

        $this->assertSame(1, substr_count($html, 'var dagre='));
        $this->assertSame(1, substr_count($html, "Alpine.data('zygmaFlow'"));
        $this->assertSame(1, substr_count($html, '.zygma-lienzo {'));
    }

    /**
     * El icono del nodo va en un azulejo teñido por el tipo del paso: un
     * evento es `info`, y un nodo sin tipo va neutro.
     */
    public function test_el_icono_del_nodo_va_en_un_azulejo_tenido_por_el_tipo(): void
    {
        $html = $this->render($this->flujo());

        $this->assertStringContainsString('zygma-tile zygma-tile-sm', $html);
        $this->assertStringContainsString('text-info', $html);
    }

    /**
     * Una arista viva lleva dos trazos: el guion de base y el haz que la
     * recorre. El haz va con `pathLength` normalizado, que es lo que hace que
     * la misma animación valga para cualquier longitud.
     */
    public function test_toda_arista_lleva_su_haz_y_solo_la_viva_lo_ensena(): void
    {
        $viva = $this->marcado($this->flujo(arista: "['desde' => 'a', 'hasta' => 'b', 'trazo' => 'vivo']"));
        $this->assertSame(1, substr_count($viva, 'class="zygma-haz"'));
        $this->assertStringContainsString('pathLength="100"', $viva);
        $this->assertStringContainsString('x-show="true || encendida(0)"', $viva);

        // La quieta también lo lleva —una aprobación puede encenderla— pero
        // nace oculto.
        $quieta = $this->marcado($this->flujo());
        $this->assertSame(1, substr_count($quieta, 'class="zygma-haz"'));
        $this->assertStringContainsString('x-show="false || encendida(0)"', $quieta);
    }

    /**
     * El botón de un nodo es una compuerta: pulsarlo abre el paso en el propio
     * lienzo y emite el evento con el id, para quien quiera persistirlo.
     *
     * Los dos estados del nodo se renderizan —el de ahora y el de cuando la
     * señal le llega— y Alpine enseña uno. Aquí se comprueba que los dos
     * están y que el botón llama a `aprobar` con su id.
     */
    public function test_el_boton_de_un_nodo_abre_la_compuerta_y_emite_el_evento(): void
    {
        $html = $this->render($this->flujo('vista="compacta"', extra: ", 'accion' => 'Aprobar', 'estado' => 'espera'"));

        // `Js::from` es `Htmlable`, así que `e()` lo deja pasar entero: las
        // comillas llegan al atributo tal cual, que es lo que Alpine evalúa.
        $this->assertStringContainsString("x-on:click=\"aprobar('a')\"", $html);
        $this->assertStringContainsString("x-show=\"encendido('a')\"", $html);
        $this->assertStringContainsString('Aprobar', $html);
        // El evento sigue saliendo, desde el cerebro.
        $this->assertStringContainsString("this.\$dispatch('zygma-flow-accion'", $html);
        // Y el nodo de abajo, que esperaba, pasa a «en curso» cuando le llega.
        $this->assertStringContainsString('zygma-nodo-corriendo', $this->render($this->flujo('vista="compacta"', extra: ", 'accion' => 'Aprobar'")));
    }
}
