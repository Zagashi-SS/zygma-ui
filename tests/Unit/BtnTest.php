<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Tests\TestCase;
use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * `<x-zygma-btn>` se comprueba por lo que renderiza: qué etiqueta elige, qué
 * variante pinta, y cuándo aparece Livewire, que es la regla del paquete.
 */
class BtnTest extends TestCase
{
    /** Ver la nota de `DialogTest`: los slots nombrados dejan búferes abiertos. */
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

    /**
     * El atributo `class` de la etiqueta, sin el resto del HTML.
     *
     * Buscar `zygma-btn-primary` en todo lo renderizado PASA SIEMPRE, porque el
     * componente inyecta su hoja y ahí la clase aparece como selector. El
     * aserto tiene que mirar la etiqueta, no la página.
     */
    private function clases(string $html): string
    {
        $this->assertSame(1, preg_match('/<(?:button|a)\b[^>]*\sclass="([^"]*)"/', $html, $m), 'No se encontró la etiqueta.');

        return $m[1];
    }

    public function test_por_defecto_es_un_boton_de_envio_primario(): void
    {
        $html = $this->render('<x-zygma-btn>Guardar</x-zygma-btn>');

        $this->assertStringContainsString('<button', $html);
        $this->assertStringContainsString('type="submit"', $html);
        $this->assertStringContainsString('zygma-btn-primary', $this->clases($html));
        $this->assertStringContainsString('Guardar', $html);
    }

    /** @return array<string, array{string, string}> */
    public static function variantes(): array
    {
        return [
            'primario' => ['primary', 'zygma-btn-primary'],
            'destructivo' => ['danger', 'zygma-btn-danger'],
            'éxito' => ['success', 'zygma-btn-success'],
            'información' => ['info', 'zygma-btn-info'],
            'aviso' => ['warning', 'zygma-btn-warning'],
        ];
    }

    /**
     * Las variantes de estado (DUI-83) llevan el relieve entero del primario:
     * su rampa en reposo, al pasar y al pulsar, el gris sin degradado cuando
     * están cerradas y el gesto quieto con movimiento reducido. Si una se
     * queda fuera de la regla de apagado, se lee pulsable aunque no lo sea.
     */
    /** El aviso va claro con tinta oscura: un ámbar con blanco encima se confunde con el primario. */
    public function test_el_aviso_lleva_tinta_oscura(): void
    {
        $clases = $this->clases($this->render('<x-zygma-btn variant="warning">X</x-zygma-btn>'));

        $this->assertStringContainsString('text-content ', $clases.' ');
        $this->assertStringNotContainsString('text-white', $clases);
    }

    public function test_las_variantes_de_estado_llevan_todo_el_relieve(): void
    {
        $css = (string) file_get_contents(__DIR__.'/../../resources/css/zygma-btn.css');

        foreach (['success', 'info', 'warning'] as $v) {
            foreach (['from', 'to', 'hover-from', 'hover-to', 'press-from', 'press-to', 'shade', 'glow'] as $token) {
                $this->assertStringContainsString("var(--ui-btn-$v-$token, #", $css, "falta --ui-btn-$v-$token con su respaldo");
            }
            $this->assertMatchesRegularExpression("/\\.zygma-btn-$v:hover \\{/", $css);
            $this->assertMatchesRegularExpression("/\\.zygma-btn-$v:active \\{/", $css);
            $this->assertMatchesRegularExpression("/\\.zygma-btn-$v:disabled:not\\(\\.zygma-btn-cargando\\)[^{]*\\{\\s*background-image: none;/", $css, "$v no se apaga");
            $this->assertMatchesRegularExpression("/@media \\(prefers-reduced-motion: reduce\\) \\{[^}]*\\.zygma-btn-$v:hover/", $css, "$v no se queda quieta");
        }
    }

    #[DataProvider('variantes')]
    public function test_la_variante_elige_el_relleno(string $variante, string $clase): void
    {
        $html = $this->render('<x-zygma-btn variant="'.$variante.'">X</x-zygma-btn>');

        $this->assertStringContainsString($clase, $this->clases($html));
    }

    /** El fantasma no tiene relleno: es texto con una superficie al pasar. */
    public function test_el_fantasma_no_pinta_relleno(): void
    {
        $clases = $this->clases($this->render('<x-zygma-btn variant="ghost">X</x-zygma-btn>'));

        $this->assertStringNotContainsString('zygma-btn-primary', $clases);
        $this->assertStringNotContainsString('zygma-btn-danger', $clases);
    }

    /**
     * El secundario es la acción que acompaña en un pie (DUI-52): el cristal
     * del diálogo con borde, para que junto al primario no se lea como texto.
     * `bg-panel` queda debajo por si la app no importa zygma-dialog.css.
     */
    public function test_el_secundario_lleva_el_cristal_y_un_borde(): void
    {
        $clases = preg_split('/\s+/', $this->clases($this->render('<x-zygma-btn variant="secondary">X</x-zygma-btn>')));

        foreach (['zygma-dialog-chrome', 'border', 'border-line', 'bg-panel', 'text-content'] as $clase) {
            $this->assertContains($clase, $clases);
        }
        $this->assertNotContains('zygma-btn-primary', $clases);
        $this->assertNotContains('text-content-muted', $clases);
    }

    /** Una variante que no existe cae en el fantasma y no revienta. */
    public function test_una_variante_desconocida_cae_en_el_fantasma(): void
    {
        $html = $this->render('<x-zygma-btn variant="inventada">X</x-zygma-btn>');

        $this->assertStringNotContainsString('zygma-btn-primary', $this->clases($html));
        $this->assertStringContainsString('<button', $html);
    }

    public function test_con_href_es_un_enlace(): void
    {
        $html = $this->render('<x-zygma-btn href="/cuentas">Ver</x-zygma-btn>');

        $this->assertStringContainsString('<a', $html);
        $this->assertStringContainsString('href="/cuentas"', $html);
        $this->assertStringNotContainsString('type="submit"', $html);
    }

    /**
     * Livewire sólo aparece si alguien lo pide · es la regla del paquete.
     *
     * Un enlace no emite `wire:navigate` por su cuenta: quien lo quiera lo
     * escribe, igual que lo escribiría en un `<a>` cualquiera, y la bolsa de
     * atributos lo lleva. Así el paquete sirve también donde no hay Livewire.
     */
    public function test_un_enlace_no_asume_livewire(): void
    {
        $solo = $this->render('<x-zygma-btn href="/x">Ver</x-zygma-btn>');
        $pedido = $this->render('<x-zygma-btn href="/x" wire:navigate>Ver</x-zygma-btn>');

        $this->assertStringNotContainsString('wire:navigate', $solo);
        $this->assertStringContainsString('wire:navigate', $pedido);
    }

    public function test_sin_target_no_hay_estado_de_carga(): void
    {
        $html = $this->render('<x-zygma-btn>X</x-zygma-btn>');

        $this->assertStringNotContainsString('wire:loading', $html);
        $this->assertStringNotContainsString('wire:target', $html);
    }

    /**
     * Con `target`, el giro sale aunque no haya icono.
     *
     * El del giro lo decide `target`, que es un prop del componente, así que
     * va escrito dentro: el paquete no depende de ningún set de iconos. El del
     * botón es lo contrario y por eso va en un slot.
     */
    public function test_con_target_aparece_el_giro(): void
    {
        $html = $this->render('<x-zygma-btn target="guardar">X</x-zygma-btn>');

        $this->assertStringContainsString('wire:target="guardar"', $html);
        $this->assertStringContainsString('animate-spin', $html);
        $this->assertStringContainsString('wire:loading.attr="disabled"', $html);
    }

    /** Con icono y con target, el giro lo releva mientras dura la petición. */
    public function test_el_giro_releva_al_icono(): void
    {
        $html = $this->render(
            '<x-zygma-btn target="guardar"><x-slot:icon><svg id="mio"></svg></x-slot:icon>X</x-zygma-btn>'
        );

        $this->assertStringContainsString('id="mio"', $html);
        $this->assertStringContainsString('wire:loading.remove', $html);
        $this->assertStringContainsString('animate-spin', $html);
    }

    public function test_el_icono_del_slot_se_pinta(): void
    {
        $html = $this->render('<x-zygma-btn><x-slot:icon><svg id="mio"></svg></x-slot:icon>X</x-zygma-btn>');

        $this->assertStringContainsString('id="mio"', $html);
        $this->assertStringNotContainsString('animate-spin', $html);
    }

    /**
     * Cerrado y ocupado no se confunden. El cursor prohibido va siempre en el
     * apagado; el reloj de arena sólo cuando Livewire marca la carga, y eso
     * no depende de tener `target`: un formulario que siempre lo pasa
     * enseñaba espera en un «Guardar» cerrado por validación.
     */
    public function test_el_reloj_solo_sale_mientras_carga(): void
    {
        $conTarget = $this->render('<x-zygma-btn target="guardar">X</x-zygma-btn>');
        $sinTarget = $this->render('<x-zygma-btn>X</x-zygma-btn>');

        $this->assertStringContainsString('disabled:cursor-not-allowed', $this->clases($conTarget));
        $this->assertStringNotContainsString('cursor-wait', $this->clases($conTarget));
        $this->assertStringContainsString('wire:loading.class="zygma-btn-cargando"', $conTarget);

        $this->assertStringContainsString('disabled:cursor-not-allowed', $this->clases($sinTarget));
        $this->assertStringNotContainsString('zygma-btn-cargando', $sinTarget);
    }

    /**
     * Cerrado, un botón con relleno pierde el degradado: a media opacidad se
     * seguía viendo pulsable. La regla vive en la hoja, que se importa desde
     * la aplicación, así que se comprueba ahí; y excluye la carga, que
     * también es `disabled` pero conserva su relleno.
     */
    public function test_cerrado_pierde_el_relleno_pero_no_mientras_carga(): void
    {
        $hoja = (string) file_get_contents(__DIR__.'/../../resources/css/zygma-btn.css');

        $this->assertStringContainsString('.zygma-btn-primary:disabled:not(.zygma-btn-cargando)', $hoja);
        $this->assertStringContainsString('.zygma-btn-danger:disabled:not(.zygma-btn-cargando)', $hoja);
        $this->assertMatchesRegularExpression('/:disabled:not\(\.zygma-btn-cargando\)\s*\{[^}]*background-image:\s*none/', $hoja);

        // Ya no hay media opacidad sobre el relleno.
        $this->assertStringNotContainsString('disabled:opacity-70', $this->clases($this->render('<x-zygma-btn>X</x-zygma-btn>')));
    }

    public function test_el_tamano_md_es_mas_alto(): void
    {
        $sm = $this->render('<x-zygma-btn>X</x-zygma-btn>');
        $md = $this->render('<x-zygma-btn size="md">X</x-zygma-btn>');

        $this->assertStringContainsString('h-8', $this->clases($sm));
        $this->assertStringContainsString('h-[38px]', $this->clases($md));
    }

    /** `xs` es el de la piel densa de una tabla: 28 px, radio de 6, px-2 y 13 px (DUI-15). */
    public function test_el_tamano_xs_es_el_de_la_tabla_densa(): void
    {
        $clases = $this->clases($this->render('<x-zygma-btn size="xs">X</x-zygma-btn>'));

        $this->assertStringContainsString('h-7 rounded-md px-2', $clases);
        $this->assertStringContainsString('text-[13px]', $clases);
        $this->assertStringNotContainsString('text-sm', $clases);
    }

    /** `sm` casa con los campos `sm` y los controles de una tabla: radio de 8 y px-2.5. */
    public function test_el_tamano_sm_lleva_el_radio_de_los_controles_de_la_tabla(): void
    {
        $clases = $this->clases($this->render('<x-zygma-btn>X</x-zygma-btn>'));

        $this->assertStringContainsString('rounded-lg', $clases);
        $this->assertStringContainsString('px-2.5', $clases);
        $this->assertStringNotContainsString('rounded-md', $clases);
    }

    /**
     * Este componente NO inyecta su hoja, al revés que el resto del paquete.
     *
     * El botón puede ser el primer nodo de un componente Livewire, y entonces
     * un `<style>` delante lo convierte en un segundo elemento raíz: «Livewire
     * only supports one HTML element per component». Se importa desde el CSS
     * de la aplicación, y el singleton queda para quien sepa que su botón
     * nunca abre un componente.
     */
    public function test_la_hoja_no_viaja_dentro(): void
    {
        $html = $this->render('<x-zygma-btn>A</x-zygma-btn>');

        $this->assertStringNotContainsString('<style', $html);
        $this->assertStringStartsWith('<button', trim($html));
    }

    /**
     * Un icono de slot que llegue sin clase de tamaño se pinta igual.
     *
     * `@svg('lucide-save')` sin segundo argumento renderiza un SVG sin medida:
     * sale de 0×0 y no se ve. Como es exactamente lo que escribe quien lee la
     * documentación del slot, el patrón documentado producía un icono
     * invisible. Lo destapó la página de la vitrina, no un test.
     */
    public function test_da_tamano_a_un_icono_de_slot_que_llegue_sin_el(): void
    {
        $css = (string) file_get_contents(__DIR__.'/../../resources/css/zygma-btn.css');

        $this->assertStringContainsString('.zygma-btn svg:not([class*="size-"])', $css);

        // El gancho tiene que estar en el botón, y en las tres variantes: la
        // fantasma no lleva clase de variante y se quedaría fuera.
        foreach (['primary', 'danger', 'success', 'info', 'warning', 'ghost'] as $variante) {
            $this->assertStringContainsString(
                'zygma-btn ',
                Blade::render('<x-zygma-btn variant="'.$variante.'">Hola</x-zygma-btn>'),
                "la variante {$variante} no lleva la clase base"
            );
        }
    }

    /**
     * La píldora (DUI-14): radio completo y un punto más de relleno, porque el
     * radio se come las esquinas; el alto no cambia, para que casen en una
     * barra. El fantasma lleva filete: sin relleno, un borde redondo sin
     * línea no se lee como botón.
     */
    public function test_la_pildora_redondea_del_todo_sin_cambiar_el_alto(): void
    {
        $sm = $this->clases($this->render('<x-zygma-btn pill>Exportar</x-zygma-btn>'));
        $this->assertStringContainsString('h-8 rounded-full px-3.5', $sm);
        $this->assertStringNotContainsString('rounded-lg', $sm);

        $this->assertStringContainsString('h-7 rounded-full px-3', $this->clases($this->render('<x-zygma-btn pill size="xs">A</x-zygma-btn>')));
        $this->assertStringContainsString('h-[38px] rounded-full px-5', $this->clases($this->render('<x-zygma-btn pill size="md">A</x-zygma-btn>')));

        $this->assertStringContainsString('border-line', $this->clases($this->render('<x-zygma-btn pill variant="ghost">A</x-zygma-btn>')));
        $this->assertStringNotContainsString('border-line', $this->clases($this->render('<x-zygma-btn variant="ghost">A</x-zygma-btn>')));
    }

    /**
     * Dentro de una frase, pegado al signo que le sigue (DUI-75): el salto de
     * línea final de la vista se pintaba como espacio, «Pulsa [Guardar] .».
     */
    public function test_no_deja_un_espacio_antes_del_punto(): void
    {
        $this->assertStringEndsWith('</button>.', Blade::render('Pulsa <x-zygma-btn>Guardar</x-zygma-btn>.'));
        $this->assertStringEndsWith('</a>.', Blade::render('Ve a <x-zygma-btn href="/ajustes">Ajustes</x-zygma-btn>.'));
    }
}
