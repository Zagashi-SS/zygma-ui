<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Tests\TestCase;
use Illuminate\Support\Facades\Blade;

/**
 * `<x-zygma-rail>`: la columna de la izquierda. Lo que se vigila es que el
 * ancho de partida llegue a la variable que lee la columna y que, con
 * `resizable`, la manija escriba esa misma variable desde el borde derecho.
 */
class RailTest extends TestCase
{
    public function test_es_una_columna_con_su_nombre_y_su_contenido(): void
    {
        $html = Blade::render('<x-zygma-rail label="Filtrar registros" width="13.5rem"><section>Nivel</section></x-zygma-rail>');

        $this->assertMatchesRegularExpression('/<nav[^>]*aria-label="Filtrar registros"/', $html);
        $this->assertStringContainsString('style="--zygma-w: var(--zygma-w-rail, 13.5rem)"', $html);
        $this->assertStringContainsString('<section>Nivel</section>', $html);
        $this->assertStringNotContainsString('role="separator"', $html);
    }

    public function test_resizable_pone_la_manija_a_la_derecha_y_escribe_su_variable(): void
    {
        $html = Blade::render('<x-zygma-rail resizable persist="registros" :min="200" :max="400">x</x-zygma-rail>');

        $this->assertStringContainsString('style="--zygma-w: var(--zygma-w-rail-registros, 15rem)"', $html);
        $this->assertStringContainsString("'--zygma-w-rail-registros'", $html);
        $this->assertStringContainsString("'zygma-ui:rail:registros'", $html);
        $this->assertMatchesRegularExpression('/<span\s+role="separator"[^>]*aria-valuemin="200"\s+aria-valuemax="400"/', $html);
        $this->assertMatchesRegularExpression('/role="separator".*class="[^"]*right-0/s', $html);
    }

    /**
     * Una manija invisible en reposo no la encuentra nadie: los tres puntos se
     * pintan siempre, y el borde y los puntos se encienden también mientras se
     * arrastra, no sólo bajo el cursor.
     */
    public function test_la_manija_se_ve_en_reposo_y_se_enciende_al_arrastrar(): void
    {
        $html = Blade::render('<x-zygma-rail resizable>x</x-zygma-rail>');

        $this->assertSame(3, substr_count($html, 'size-[3px] rounded-full bg-content-subtle/70'));
        $this->assertStringContainsString('x-bind:data-dragging="arrastrando"', $html);
        $this->assertSame(4, substr_count($html, 'group-data-dragging:bg-primary-500'));
        // La franja es suya: el rail le reserva su ancho y el contenido no queda debajo.
        $this->assertMatchesRegularExpression('/<nav[^>]*class="[^"]*lg:pr-2/', $html);
        $this->assertMatchesRegularExpression('/role="separator".*class="[^"]*w-2 [^"]*border-l/s', $html);
        $this->assertDoesNotMatchRegularExpression('/<nav[^>]*class="[^"]*lg:pr-2/', Blade::render('<x-zygma-rail>x</x-zygma-rail>'));
    }

    /** La sección trae su hoja: el riel se ve igual en una app que no instala zygmatables. */
    public function test_la_seccion_trae_su_encabezado_su_lista_y_su_hoja(): void
    {
        $html = Blade::render(<<<'BLADE'
            <x-zygma-rail.section title="Nivel" class="mt-2">
                <x-slot:icon><svg data-icono></svg></x-slot:icon>
                <x-zygma-rail.option>Todos</x-zygma-rail.option>
            </x-zygma-rail.section>
            <x-zygma-rail.section title="Canal" />
            BLADE);

        $this->assertMatchesRegularExpression('/<section class="zygma-rail-seccion mt-2">/', $html);
        $this->assertMatchesRegularExpression('/<div class="zygma-rail-titulo">\s*<svg data-icono><\/svg>\s*<span class="zygma-rail-rotulo">Nivel<\/span>/', $html);
        $this->assertStringContainsString('<ul class="zygma-rail-lista">', $html);
        // Una sola hoja aunque haya dos secciones, y con la regla del filete entre ellas.
        $this->assertSame(1, substr_count($html, '<style>'));
        $this->assertStringContainsString('.zygma-rail-seccion+.zygma-rail-seccion', preg_replace('/\s+/', '', $html));
    }

    /** Lo puesto se anuncia y se pinta; lo vacío se apaga, salvo que esté puesto. */
    public function test_la_opcion_marca_lo_puesto_y_apaga_lo_vacio(): void
    {
        $puesta = Blade::render('<x-zygma-rail.option active empty :count="14" wire:click="$set(\'tipo\', \'todos\')" wire:key="tipo-todos">Todos</x-zygma-rail.option>');
        $vacia = Blade::render('<x-zygma-rail.option empty :count="0">Manuales</x-zygma-rail.option>');
        $sinCuenta = Blade::render('<x-zygma-rail.option>Todos</x-zygma-rail.option>');

        $this->assertMatchesRegularExpression('/<li\s+wire:key="tipo-todos"\s*>\s*<button type="button" aria-current="true"/', $puesta);
        $this->assertMatchesRegularExpression('/class="zygma-rail-opcion zygma-rail-opcion-puesta"\s+wire:click=/', $puesta);
        $this->assertStringNotContainsString('zygma-rail-opcion-vacia', $puesta);
        $this->assertStringContainsString('<span class="zygma-rail-cuenta">14</span>', $puesta);

        $this->assertStringContainsString('aria-current="false"', $vacia);
        $this->assertStringContainsString('zygma-rail-opcion zygma-rail-opcion-vacia', $vacia);
        $this->assertStringContainsString('<span class="zygma-rail-cuenta">0</span>', $vacia);

        $this->assertStringNotContainsString('zygma-rail-cuenta', $sinCuenta);
        $this->assertStringNotContainsString('wire:key', $sinCuenta);
    }

    /**
     * La clave del ejemplo de la skill. Dentro de una etiqueta de componente
     * Blade no compila directivas: un `@js()` llega tal cual al navegador.
     */
    public function test_la_clave_del_ejemplo_llega_al_clic_como_js(): void
    {
        $html = Blade::render(
            '<x-zygma-rail.option wire:click="$set(\'tipo\', {{ \Illuminate\Support\Js::from($clave) }})">Manual</x-zygma-rail.option>',
            ['clave' => 'manual'],
        );

        $this->assertStringContainsString('wire:click="$set(\'tipo\', \'manual\')"', $html);
    }
}
