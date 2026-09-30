<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Tests\TestCase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;

/**
 * `<x-zygma-segmented>` tiene tres mitades que fallan en silencio: cómo aplana
 * el catálogo, a qué elemento va cada atributo —`wire:model` a los radios y
 * la clase al contenedor— y qué pasa cuando una opción es un enlace.
 */
class SegmentedTest extends TestCase
{
    private function render(string $blade, array $data = []): string
    {
        return (string) preg_replace('/<style>.*?<\/style>/s', '', Blade::render($blade, $data));
    }

    /** El catálogo llega de dos formas y las dos tienen que dar lo mismo. */
    public function test_aplana_el_mapa_corto_y_la_lista_de_pares(): void
    {
        $corto = $this->render('<x-zygma-segmented name="v" :options="[\'grid\' => \'Grid\', \'list\' => \'List\']" />');
        $pares = $this->render('<x-zygma-segmented name="v" :options="$o" />', ['o' => [
            ['value' => 'grid', 'label' => 'Grid'],
            ['value' => 'list', 'label' => 'List'],
        ]]);

        foreach ([$corto, $pares] as $html) {
            $this->assertSame(2, substr_count($html, '<input'));
            $this->assertStringContainsString('value="grid"', $html);
            $this->assertStringContainsString('Grid', $html);
        }
    }

    public function test_el_elegido_es_el_unico_marcado(): void
    {
        $html = $this->render('<x-zygma-segmented name="v" value="list" :options="[\'grid\' => \'Grid\', \'list\' => \'List\']" />');

        $this->assertSame(1, substr_count($html, 'checked'));
        $this->assertMatchesRegularExpression('/value="list"[^>]*checked/', $html);
    }

    /**
     * `wire:model` va a los radios, que es donde Livewire lo entiende, y la
     * clase al contenedor. Si se cruzan, el enlace deja de funcionar sin que
     * nada falle: es exactamente el fallo que este caso existe para atrapar.
     */
    public function test_los_atributos_de_livewire_van_a_los_radios_y_el_resto_al_contenedor(): void
    {
        $html = $this->render('<x-zygma-segmented name="v" wire:model.live="vista" class="mia" :options="[\'grid\' => \'Grid\']" />');

        $this->assertMatchesRegularExpression('/<input[^>]*wire:model\.live="vista"/', $html);
        $this->assertMatchesRegularExpression('/<div[^>]*class="[^"]*mia/', $html);
        $this->assertDoesNotMatchRegularExpression('/<div[^>]*wire:model/', $html);
    }

    /**
     * Sin `name` cada segmentado inventa el suyo: con uno compartido, dos
     * grupos en la misma pantalla se roban la selección.
     */
    public function test_dos_segmentados_sin_nombre_no_comparten_la_seleccion(): void
    {
        $html = $this->render('<x-zygma-segmented :options="[1 => \'a\']" /><x-zygma-segmented :options="[1 => \'a\']" />');

        preg_match_all('/name="([^"]+)"/', $html, $nombres);
        $this->assertCount(2, $nombres[1]);
        $this->assertCount(2, array_unique($nombres[1]));
    }

    /** Una opción con destino es un enlace, y se marca con `aria-current`. */
    public function test_una_opcion_con_destino_sale_como_enlace(): void
    {
        $html = $this->render('<x-zygma-segmented value="mes" :options="$o" />', ['o' => [
            ['value' => 'dia', 'label' => 'Día', 'href' => '/informe?r=dia'],
            ['value' => 'mes', 'label' => 'Mes', 'href' => '/informe?r=mes'],
        ]]);

        $this->assertSame(2, substr_count($html, '<a'));
        $this->assertStringNotContainsString('<input', $html);
        $this->assertSame(1, substr_count($html, 'aria-current="page"'));
        $this->assertMatchesRegularExpression('/href="\/informe\?r=mes"[^>]*aria-current/', $html);
    }

    public function test_el_icono_de_una_opcion_no_se_escapa(): void
    {
        $html = $this->render('<x-zygma-segmented name="v" :options="$o" />', ['o' => [
            ['value' => 'grid', 'label' => 'Grid', 'icon' => new HtmlString('<svg data-mio="1"></svg>')],
        ]]);

        $this->assertStringContainsString('<svg data-mio="1"></svg>', $html);
        $this->assertStringNotContainsString('&lt;svg', $html);
    }

    /**
     * Las píldoras NO llevan `zygma-group`. Son piezas sueltas, no una pieza
     * única: con la clase del grupo heredarían su marco y su redondeo de
     * extremos, y habría que deshacerlos regla por regla.
     */
    public function test_las_pildoras_no_heredan_el_marco_del_grupo(): void
    {
        $pildoras = $this->render('<x-zygma-segmented variant="pills" name="v" :options="[1 => \'a\']" />');
        $this->assertStringContainsString('zygma-pildoras', $pildoras);
        // `zygma-group-sm` es el tamaño y lo comparten las dos variantes. El
        // guion cuenta como frontera de palabra, así que `\b` no basta: hay
        // que pedir que no venga nada detrás.
        $this->assertDoesNotMatchRegularExpression('/zygma-group(?![-\w])/', $pildoras);

        $segmentado = $this->render('<x-zygma-segmented name="v" :options="[1 => \'a\']" />');
        $this->assertStringContainsString('zygma-group zygma-segmented', $segmentado);
        $this->assertStringNotContainsString('zygma-pildoras', $segmentado);
    }

    /** El tamaño sigue valiendo en las dos variantes. */
    public function test_el_tamano_vale_para_las_dos_variantes(): void
    {
        $this->assertStringContainsString('zygma-group-md', $this->render('<x-zygma-segmented variant="pills" size="md" name="v" :options="[1 => \'a\']" />'));
        $this->assertStringContainsString('zygma-group-md', $this->render('<x-zygma-segmented size="md" name="v" :options="[1 => \'a\']" />'));
    }

    /**
     * Con `iconsOnly` el rótulo se esconde pero NO desaparece: es lo único que
     * nombra la opción para un lector de pantalla, y una píldora con solo un
     * icono dentro no tiene nombre accesible.
     */
    public function test_solo_iconos_esconde_el_rotulo_sin_quitarlo(): void
    {
        $html = $this->render('<x-zygma-segmented variant="pills" icons-only name="v" :options="$o" />', ['o' => [
            ['value' => 'zap', 'label' => 'Rayo', 'icon' => new HtmlString('<svg data-mio="1"></svg>')],
        ]]);

        $this->assertStringContainsString('zygma-pildoras-iconos', $html);
        $this->assertStringContainsString('<span class="sr-only">Rayo</span>', $html);
        $this->assertStringContainsString('<svg data-mio="1"></svg>', $html);
    }

    /** Sin `iconsOnly` el rótulo se ve, y no lleva la clase que lo esconde. */
    public function test_el_rotulo_se_ve_por_defecto(): void
    {
        $html = $this->render('<x-zygma-segmented name="v" :options="[\'grid\' => \'Rejilla\']" />');

        $this->assertMatchesRegularExpression('/>\s*Rejilla\s*</', $html);
        // `sr-only` va siempre en el radio escondido; lo que no debe estar es
        // el rótulo metido dentro de uno.
        $this->assertStringNotContainsString('<span class="sr-only">Rejilla', $html);
    }

    public function test_se_anuncia_como_grupo_de_radios(): void
    {
        $html = $this->render('<x-zygma-segmented name="v" label="Vista" :options="[1 => \'a\']" />');

        $this->assertStringContainsString('role="radiogroup"', $html);
        $this->assertStringContainsString('aria-label="Vista"', $html);
    }
}
