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
     * El id del marcador sale del grafo: el mismo flujo da el mismo id en
     * cada render, que es lo que Livewire compara, y dos flujos distintos en
     * la misma página no comparten marcador, que el navegador resolvería
     * contra el primero.
     */
    public function test_el_id_del_marcador_es_estable_y_distinto_por_flujo(): void
    {
        $id = fn (string $html): string => preg_match('/id="(zygma-punta-[a-z0-9]+)"/', $html, $m) ? $m[1] : '';

        $uno = $id($this->render($this->flujo()));

        $this->assertNotSame('', $uno);
        $this->assertSame($uno, $id($this->render($this->flujo())));
        $this->assertNotSame($uno, $id($this->render($this->flujo(arista: "['desde' => 'b', 'hasta' => 'a']"))));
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

    /**
     * Los ids de los nodos se comparan como cadena: con enteros en `nodos` y
     * cadenas en `aristas`, el nodo que decide se quedaba sin sus botones.
     */
    public function test_los_botones_de_rama_salen_aunque_los_ids_sean_numeros(): void
    {
        $html = $this->marcado(<<<'BLADE'
        <x-zygma-flow
            :nodos="[['id' => 1, 'titulo' => 'Decide'], ['id' => 2, 'titulo' => 'Sigue'], ['id' => 3, 'titulo' => 'Para']]"
            :aristas="[['desde' => '1', 'hasta' => '2', 'rama' => 'si'], ['desde' => '1', 'hasta' => '3', 'rama' => 'no']]"
            :ramas="['si' => ['rotulo' => 'Sigue', 'tono' => 'success'], 'no' => ['rotulo' => 'Para', 'tono' => 'danger']]"
        />
        BLADE);

        $this->assertSame(2, substr_count($html, ':aria-pressed='));
    }

    /**
     * Un id con apóstrofo no rompe las expresiones de Alpine: todos viajan
     * con `Js::from`, que lo escapa para JavaScript y no para HTML.
     */
    public function test_un_id_con_apostrofo_no_rompe_las_expresiones(): void
    {
        $html = $this->marcado(<<<'BLADE'
        <x-zygma-flow :nodos="[['id' => 'o\'hara', 'titulo' => 'Uno'], ['id' => 'b', 'titulo' => 'Dos']]" :aristas="[['desde' => 'o\'hara', 'hasta' => 'b']]" />
        BLADE);

        $this->assertStringContainsString("cajas['o\\u0027hara']", $html);
        $this->assertStringNotContainsString("cajas['o&#039;hara']", $html);
    }

    /**
     * El dibujo va oculto al lector: las conexiones se dicen en una lista, y
     * la raíz es un grupo con nombre. Las etiquetas flotantes de las aristas
     * no se leen sueltas, antes que los nodos.
     */
    public function test_dice_en_texto_quien_conecta_con_quien(): void
    {
        $html = $this->marcado($this->flujo(arista: "['desde' => 'a', 'hasta' => 'b', 'etiqueta' => 'Sí']"));

        $this->assertMatchesRegularExpression('/<div[^>]*x-data="zygmaFlow[^>]*role="group"[^>]*aria-label="'.preg_quote(e(__('zygma-ui::flow.label')), '/').'"/', $html);
        $this->assertStringContainsString('<li>'.e(__('zygma-ui::flow.conexion', ['desde' => 'Empieza', 'hasta' => 'Acaba'])).' (Sí)</li>', $html);
        $this->assertMatchesRegularExpression('/<span[^>]*aria-hidden="true"[^>]*>Sí<\/span>/u', $html);
    }

    /**
     * El nombre del grupo se puede cambiar, y gana el de quien lo usa.
     */
    public function test_el_nombre_del_grupo_lo_puede_poner_quien_lo_usa(): void
    {
        $html = $this->marcado($this->flujo('aria-label="Alta de un cliente"'));

        $this->assertSame(1, substr_count($html, 'aria-label="Alta de un cliente"'));
        $this->assertStringNotContainsString('aria-label="'.e(__('zygma-ui::flow.label')).'"', $html);
    }

    /**
     * `overflow: clip` y no `hidden`: con `hidden`, enfocar un nodo fuera de
     * la vista desplaza la raíz y deja la barra fuera del marco.
     */
    public function test_la_raiz_recorta_sin_ser_desplazable(): void
    {
        $html = $this->marcado($this->flujo());

        $this->assertMatchesRegularExpression('/<div[^>]*x-data="zygmaFlow[^>]*class="[^"]*\boverflow-clip\b/', $html);
        $this->assertStringNotContainsString('zygma-lienzo relative overflow-hidden', $html);
    }

    /**
     * Al aprobar, el botón desaparece: la insignia que lo sustituye recibe el
     * foco, para que no caiga en `body`.
     */
    public function test_la_insignia_de_aprobado_puede_recibir_el_foco(): void
    {
        $html = $this->marcado($this->flujo('vista="compacta"', extra: ", 'accion' => 'Aprobar'"));

        $this->assertMatchesRegularExpression('/<span[^>]*data-aprobado[^>]*tabindex="-1"/', $html);
    }

    /**
     * El diagrama no se queda con la página (DUI-74): la rueda sola es de la
     * página y saca la pista de cómo acercar, y un dedo en vertical también
     * desplaza la página. Con `touch-none` y un `preventDefault` sin
     * condición, pasar el puntero o el dedo por encima la dejaba quieta.
     */
    public function test_el_diagrama_suelta_la_rueda_y_el_dedo(): void
    {
        $html = $this->marcado($this->flujo());

        $this->assertStringContainsString('touch-pan-y', $html);
        $this->assertStringNotContainsString('touch-none', $html);
        $this->assertStringContainsString('x-show="pista"', $html);
        $this->assertStringContainsString(e(str_replace(':tecla', '', __('zygma-ui::flow.wheel_hint'))), e($html));

        $js = (string) file_get_contents(__DIR__.'/../../resources/js/zygma-flow.js');
        $rueda = substr($js, strpos($js, 'rueda(e) {'), 400);
        $this->assertMatchesRegularExpression('/if \(!e\.ctrlKey && !e\.metaKey\)[\s\S]*return;[\s\S]*e\.preventDefault\(\)/', $rueda);
    }
}
