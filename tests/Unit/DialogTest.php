<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Tests\TestCase;
use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * `<x-zygma-dialog>` se comprueba por lo que renderiza: cuándo aparece, qué
 * distintivo elige a partir del tono, y qué hace con el slot del icono.
 */
class DialogTest extends TestCase
{
    /**
     * Renderiza y deja los búferes como estaban.
     *
     * `Blade::render()` sobre una cadena con slots nombrados abre un búfer por
     * slot y no siempre lo cierra, y PHPUnit marca la prueba como arriesgada
     * aunque el aserto haya pasado. El aviso es del andamio de la prueba, no
     * del componente: en una vista de verdad el slot lo cierra quien lo monta.
     */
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

    public function test_cerrado_no_pinta_nada(): void
    {
        $html = $this->render('<x-zygma-dialog title="Hola"><x-slot:footer>pie</x-slot:footer>cuerpo</x-zygma-dialog>');

        $this->assertSame('', trim($html));
    }

    public function test_abierto_pinta_titulo_cuerpo_y_pie(): void
    {
        $html = $this->render('<x-zygma-dialog :open="true" title="Eliminar cuenta"><x-slot:footer>el pie</x-slot:footer>el cuerpo</x-zygma-dialog>');

        $this->assertStringContainsString('Eliminar cuenta', $html);
        $this->assertStringContainsString('el cuerpo', $html);
        $this->assertStringContainsString('el pie', $html);
        $this->assertStringContainsString('role="dialog"', $html);
    }

    /**
     * El título se anuncia por `aria-labelledby`, y el `id` lleva el prefijo
     * del prop para que dos diálogos en la misma página no colisionen.
     */
    public function test_el_titulo_queda_anunciado(): void
    {
        $html = $this->render('<x-zygma-dialog :open="true" name="olvidar" title="Olvidar"><x-slot:footer>p</x-slot:footer>c</x-zygma-dialog>');

        $this->assertStringContainsString('aria-labelledby="olvidar-titulo"', $html);
        $this->assertStringContainsString('id="olvidar-titulo"', $html);
    }

    /** @return array<string, array{string, string}> */
    public static function tonos(): array
    {
        return [
            'peligro por defecto' => ['', 'text-danger'],
            'aviso' => ['tone="warning"', 'text-warning'],
            'informativo' => ['tone="info"', 'text-info'],
        ];
    }

    /**
     * El tono pinta el distintivo con cadenas completas.
     *
     * Escritas enteras y no compuestas: Tailwind arma el CSS leyendo el código
     * fuente, así que una clase formada en tiempo de render nunca llega al
     * bundle y el distintivo sale sin color.
     */
    #[DataProvider('tonos')]
    public function test_el_tono_elige_el_distintivo(string $prop, string $clase): void
    {
        $html = $this->render('<x-zygma-dialog :open="true" '.$prop.' title="T"><x-slot:footer>p</x-slot:footer>c</x-zygma-dialog>');

        $this->assertStringContainsString($clase, $html);
    }

    /**
     * Sin slot, el icono lo deduce el tono y va incrustado.
     *
     * El paquete no depende de un set de iconos, así que el SVG viaja dentro.
     * Y nunca queda un distintivo hueco: el círculo mide 36px y vacío se lee
     * como algo que no cargó.
     */
    public function test_sin_slot_el_icono_sale_del_tono(): void
    {
        $peligro = $this->render('<x-zygma-dialog :open="true" title="T"><x-slot:footer>p</x-slot:footer>c</x-zygma-dialog>');
        $aviso = $this->render('<x-zygma-dialog :open="true" tone="warning" title="T"><x-slot:footer>p</x-slot:footer>c</x-zygma-dialog>');

        $this->assertStringContainsString('<svg', $peligro);
        $this->assertStringContainsString('<svg', $aviso);
        $this->assertNotSame($peligro, $aviso);
    }

    /** Con slot manda el consumidor, que es quien sabe si su caso pide otro. */
    public function test_el_slot_del_icono_reemplaza_al_del_tono(): void
    {
        $html = $this->render(
            '<x-zygma-dialog :open="true" title="T">'
            .'<x-slot:icon><svg id="mio"></svg></x-slot:icon>'
            .'<x-slot:footer>p</x-slot:footer>c</x-zygma-dialog>'
        );

        $this->assertStringContainsString('id="mio"', $html);
        $this->assertStringNotContainsString('<circle', $html);
    }

    /**
     * Un icono de slot sin tamaño no deja el distintivo vacío.
     *
     * `@svg('lucide-key-round')` sin segundo argumento renderiza un SVG sin
     * medida: en el HTML está entero y en pantalla ocupa 0×0. Es lo que
     * escribe quien lee la documentación del slot, así que el patrón
     * documentado producía un círculo de 36px con nada dentro.
     *
     * La hoja del azulejo le da una medida de respaldo por su clase.
     * Un test de HTML no ve el tamaño, así que lo que se fija aquí es que el
     * gancho exista: sin la clase, la regla no alcanza a nadie.
     */
    public function test_el_distintivo_tiene_donde_colgar_la_medida(): void
    {
        $html = $this->render('<x-zygma-dialog :open="true" title="T"><x-slot:footer>p</x-slot:footer>c</x-zygma-dialog>');

        $this->assertStringContainsString('zygma-tile', $html);
    }

    /** Las acciones van a la derecha salvo que sean una sola. */
    public function test_el_pie_se_centra_cuando_se_le_pide(): void
    {
        $derecha = $this->render('<x-zygma-dialog :open="true" title="T"><x-slot:footer>p</x-slot:footer>c</x-zygma-dialog>');
        $centro = $this->render('<x-zygma-dialog :open="true" align="center" title="T"><x-slot:footer>p</x-slot:footer>c</x-zygma-dialog>');

        // Se mira el div del PIE y no el HTML entero: el contenedor que centra
        // el diálogo en la pantalla ya lleva su propio `justify-center`, así
        // que buscarlo suelto pasa siempre y no comprueba nada.
        $this->assertMatchesRegularExpression('/border-t[^"]*justify-end/', $derecha);
        $this->assertMatchesRegularExpression('/border-t[^"]*justify-center/', $centro);
        $this->assertDoesNotMatchRegularExpression('/border-t[^"]*justify-end/', $centro);
    }

    /**
     * Centrado, el reflejo de esquina cede al amanecer teñido de su tono; a la
     * izquierda se queda el reflejo.
     */
    public function test_centrado_lleva_el_amanecer_de_su_tono(): void
    {
        $centro = $this->render('<x-zygma-dialog :open="true" tone="warning" align="center" title="T"><x-slot:footer>p</x-slot:footer>c</x-zygma-dialog>');
        $izquierda = $this->render('<x-zygma-dialog :open="true" tone="warning" title="T"><x-slot:footer>p</x-slot:footer>c</x-zygma-dialog>');

        $this->assertMatchesRegularExpression('/class="zygma-dialog-chrome zygma-panel-glow zygma-dialog-dawn/', $centro);
        $this->assertStringContainsString('--zygma-panel-tinta: var(--ui-warning)', $centro);
        $this->assertDoesNotMatchRegularExpression('/class="zygma-dialog-chrome[^"]*zygma-dialog-dawn/', $izquierda);
    }

    public function test_el_movimiento_pasa_al_distintivo(): void
    {
        $html = $this->render('<x-zygma-dialog :open="true" effect="comet" title="T"><x-slot:footer>p</x-slot:footer>c</x-zygma-dialog>');

        $this->assertMatchesRegularExpression('/class="zygma-tile[^"]*zygma-tile-comet/', $html);
    }

    /**
     * Sin `dismiss` no se cuelga ningún gancho de Livewire.
     *
     * El componente no exige Livewire: un diálogo que sólo informa puede
     * cerrarse desde fuera, y entonces no debe emitir `wire:click` ni escuchar
     * la tecla de escape contra un `$wire` que no existe.
     */
    public function test_sin_dismiss_no_hay_ganchos_de_livewire(): void
    {
        $html = $this->render('<x-zygma-dialog :open="true" title="T"><x-slot:footer>p</x-slot:footer>c</x-zygma-dialog>');

        $this->assertStringNotContainsString('wire:click', $html);
        $this->assertStringNotContainsString('keydown.escape', $html);
    }

    public function test_con_dismiss_el_telon_y_la_tecla_cierran(): void
    {
        $html = $this->render('<x-zygma-dialog :open="true" dismiss="cancelar" title="T"><x-slot:footer>p</x-slot:footer>c</x-zygma-dialog>');

        $this->assertStringContainsString('wire:click="cancelar"', $html);
        $this->assertStringContainsString('$wire.cancelar()', $html);
    }

    /**
     * Un solo elemento raíz, con la hoja DENTRO.
     *
     * Fuera serían dos raíces, y un componente Livewire cuya vista sea solo
     * este diálogo reventaría con MultipleRootElementsDetectedException. Se
     * descubre tarde y lejos: como 83 tests rojos en la aplicación que lo
     * consume, no aquí.
     */
    public function test_abierto_renderiza_un_solo_elemento_raiz(): void
    {
        $doc = new \DOMDocument;
        $doc->loadHTML(
            '<?xml encoding="UTF-8">'.Blade::render(
                '<x-zygma-dialog :open="true" title="Hola"><p>Cuerpo</p><x-slot:footer><button>Vale</button></x-slot:footer></x-zygma-dialog>'
            ),
            LIBXML_NOERROR | LIBXML_NOWARNING
        );

        $raices = [];

        foreach ($doc->getElementsByTagName('body')->item(0)->childNodes as $nodo) {
            if ($nodo->nodeType === XML_ELEMENT_NODE) {
                $raices[] = $nodo->nodeName;
            }
        }

        $this->assertSame(['div'], $raices);
    }

    /** Sin CSS inyectado, que mete sus propios selectores en el HTML. */
    private function soloMarcado(string $html): string
    {
        return (string) preg_replace('/<style>.*?<\/style>/s', '', $html);
    }

    private function caja(string $extra = ''): string
    {
        return $this->soloMarcado(Blade::render(
            '<x-zygma-dialog :open="true" title="Hola" '.$extra.'><p>Cuerpo</p>'
            .'<x-slot:footer><button>Vale</button></x-slot:footer></x-zygma-dialog>'
        ));
    }

    /**
     * Con `inline` se pinta la caja sola, en el flujo.
     *
     * Un diálogo modal atrapa la atención: tapa la pantalla, roba el foco y se
     * anuncia con `aria-modal`. Uno que vive dentro de una página no hace nada
     * de eso y no debe fingir que sí, así que se van las tres cosas —y con
     * ellas el telón, que no tiene nada que tapar.
     */
    public function test_inline_pinta_la_caja_sola_sin_telon_ni_foco(): void
    {
        $inline = $this->caja('inline');

        $this->assertStringNotContainsString('class="zygma-dialog-backdrop', $inline);
        $this->assertStringNotContainsString('fixed inset-0', $inline);
        $this->assertStringNotContainsString('aria-modal', $inline);
        $this->assertStringNotContainsString('x-show', $inline);

        // Sigue siendo una caja con su título y sus acciones.
        $this->assertStringContainsString('role="dialog"', $inline);
        $this->assertStringContainsString('zygma-dialog-chrome', $inline);
    }

    public function test_el_modal_conserva_su_telon_y_su_foco(): void
    {
        $modal = $this->caja();

        $this->assertStringContainsString('class="zygma-dialog-backdrop', $modal);
        $this->assertStringContainsString('fixed inset-0', $modal);
        $this->assertStringContainsString('aria-modal="true"', $modal);
        $this->assertStringContainsString('x-ref="caja"', $modal);
    }

    /**
     * Cada tono trae su color y su icono, y los cuatro son distintos: un
     * distintivo que no distingue no distingue nada.
     */
    public function test_los_cuatro_tonos_traen_color_e_icono_propios(): void
    {
        $vistos = [];

        foreach (['danger', 'warning', 'info', 'success'] as $tono) {
            $html = $this->caja('tone="'.$tono.'"');

            // El azulejo lleva el tono como clase de texto y deriva lo demás
            // —borde, tinte, halo— de `currentColor` en su hoja.
            $this->assertStringContainsString("text-{$tono}", $html);

            preg_match('/<span[^>]*class="zygma-tile.*?<\/span>/s', $html, $m);
            $vistos[$tono] = $m[0];
        }

        $this->assertCount(4, array_unique($vistos), 'dos tonos pintan el mismo distintivo');
    }

    /**
     * La cabecera centra el título contra el azulejo en vez de empujarlo con
     * un padding fijo.
     *
     * El bloque de texto mide menos que el azulejo con una línea y más con
     * dos, así que un número fijo se pasa en un caso y se queda corto en el
     * otro: medido en el navegador, 5px por encima del centro con una línea y
     * 5 por debajo con dos. `items-center` da 0 en los dos.
     *
     * Esto se afirma sobre la forma porque un test de PHP no mide píxeles: lo
     * que fija es que no vuelvan ni `items-start` ni el padding de
     * compensación, que es como se escribió la primera vez.
     */
    public function test_la_cabecera_centra_el_titulo_en_vez_de_empujarlo(): void
    {
        $html = $this->sinHojas($this->render(
            '<x-zygma-dialog :open="true" title="Un título que ocupa dos líneas enteras de la cabecera"><x-slot:footer>p</x-slot:footer>c</x-zygma-dialog>'
        ));

        $this->assertStringContainsString('items-center', $html);
        $this->assertStringNotContainsString('items-start', $html, 'volvió la alineación por el borde superior');
        $this->assertStringNotContainsString('pt-1.5', $html, 'volvió el padding que compensaba a ojo');
    }

    /**
     * Y la variante centrada no se toca: apila en columna, que nunca tuvo el
     * problema.
     */
    public function test_la_variante_centrada_sigue_apilando(): void
    {
        $html = $this->sinHojas($this->render(
            '<x-zygma-dialog :open="true" align="center" title="Confirmar"><x-slot:footer>p</x-slot:footer>c</x-zygma-dialog>'
        ));

        $this->assertStringContainsString('flex-col', $html);
        $this->assertStringContainsString('text-center', $html);
    }

    /**
     * Cada componente inyecta su CSS con `@once`, así que sus clases están en
     * la página también como selectores: sin quitar las hojas, un
     * `assertStringNotContainsString` sobre una clase pasa por encima de ellas
     * y no comprueba nada.
     */
    private function sinHojas(string $html): string
    {
        return (string) preg_replace('/<style[^>]*>.*?<\/style>/s', '', $html);
    }

    /**
     * La vuelta de luz es opcional: sin `sweep` no hay ni filete ni halo, y
     * con él los dos llevan el tono del diálogo.
     */
    public function test_la_vuelta_de_luz_solo_con_sweep(): void
    {
        $sin = (string) preg_replace('/<style[^>]*>.*?<\/style>/s', '', $this->render('<x-zygma-dialog :open="true" title="Hola"><x-slot:footer>pie</x-slot:footer>cuerpo</x-zygma-dialog>'));
        $con = (string) preg_replace('/<style[^>]*>.*?<\/style>/s', '', $this->render('<x-zygma-dialog :open="true" sweep tone="warning" title="Hola"><x-slot:footer>pie</x-slot:footer>cuerpo</x-zygma-dialog>'));

        $this->assertStringNotContainsString('zygma-dialog-sweep', $sin);
        $this->assertStringContainsString('class="zygma-dialog-sweep"', $con);
        $this->assertSame(2, substr_count($con, '--zygma-dialog-tono: var(--ui-warning)'));
    }
}
