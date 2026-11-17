<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Tests\TestCase;
use Illuminate\Support\Facades\Blade;

/**
 * `<x-zygma-tree>` se recorre en el cliente; aquí se comprueba lo que el
 * servidor entrega: los roles del patrón de árbol, los niveles, qué carpeta
 * empieza abierta, la entrada activa y los tres dibujos.
 */
class TreeTest extends TestCase
{
    private const ARBOL = [
        ['label' => 'Formulario', 'count' => 3, 'children' => [
            ['label' => 'Campo', 'href' => '/campo'],
            ['label' => 'Calendario', 'href' => '/calendario', 'active' => true],
        ]],
        ['label' => 'Presentación', 'children' => [
            ['label' => 'Insignia', 'href' => '/insignia'],
        ]],
        ['label' => 'Correos', 'href' => '/correos'],
    ];

    private function render(string $atributos = ''): string
    {
        return Blade::render('<x-zygma-tree :items="$arbol" label="Componentes" '.$atributos.' />', ['arbol' => self::ARBOL]);
    }

    public function test_sigue_el_patron_de_arbol(): void
    {
        $html = $this->render();

        $this->assertStringContainsString('role="tree"', $html);
        $this->assertStringContainsString('aria-label="Componentes"', $html);
        $this->assertSame(6, substr_count($html, 'role="treeitem"'));
        $this->assertSame(2, substr_count($html, 'role="group"'));
        $this->assertSame(3, substr_count($html, 'aria-level="1"'));
        $this->assertSame(3, substr_count($html, 'aria-level="2"'));
    }

    /** La carpeta que contiene la página abierta empieza abierta; las demás, cerradas. */
    public function test_abre_la_carpeta_de_la_entrada_activa(): void
    {
        $html = $this->render();

        $this->assertStringContainsString(e('{ abierto: true }'), $html);
        $this->assertStringContainsString(e('{ abierto: false }'), $html);
        $this->assertSame(1, substr_count($html, 'aria-current="page"'));
        $this->assertStringContainsString('href="/calendario"', $html);
    }

    public function test_navigate_lleva_el_enlace_con_wire_navigate(): void
    {
        $html = Blade::render('<x-zygma-tree :items="$arbol" />', ['arbol' => [
            ['label' => 'Con', 'href' => '/con', 'navigate' => true],
            ['label' => 'Sin', 'href' => '/sin'],
        ]]);

        $this->assertSame(1, substr_count($html, 'wire:navigate'));
    }

    /** Una hoja recién publicada lleva un punto que el lector de pantalla anuncia. */
    public function test_new_marca_la_hoja_con_un_punto(): void
    {
        app()->setLocale('es');
        $html = Blade::render('<x-zygma-tree :items="$arbol" />', ['arbol' => [
            ['label' => 'Nueva', 'href' => '/nueva', 'new' => true],
            ['label' => 'Vieja', 'href' => '/vieja'],
        ]]);

        $this->assertSame(1, substr_count($html, 'rounded-full bg-success'));
        $this->assertStringContainsString('<span class="sr-only">Nuevo</span>', $html);
    }

    public function test_las_hojas_son_enlaces_y_las_carpetas_no(): void
    {
        $html = $this->render();

        $this->assertSame(4, substr_count($html, '<a'));
        $this->assertSame(2, substr_count($html, 'x-bind:aria-expanded="abierto"'));
    }

    /** Sin iconos no queda ni la carpeta ni el archivo que trae el paquete. */
    public function test_sin_iconos_solo_queda_el_texto(): void
    {
        $conIconos = $this->render();
        $sinIconos = $this->render(':icons="false"');

        $this->assertStringContainsString('M15 2H6a2', $conIconos);
        $this->assertStringNotContainsString('M15 2H6a2', $sinIconos);
        $this->assertStringNotContainsString('M20 20a2 2', $sinIconos);
    }

    /** Cada dibujo pone su forma: el codo de las guías y el cuadro teñido. */
    public function test_cada_variante_tiene_su_dibujo(): void
    {
        $this->assertStringContainsString('rounded-es-lg border-s border-b', $this->render());
        $this->assertStringContainsString('size-7 shrink-0 items-center justify-center rounded-lg', $this->render('variant="tiles"'));
        $this->assertStringContainsString('rounded-es-lg', $this->render('variant="sections"'), 'un dibujo que ya no existe cae en guides');
    }

    /** El contador: círculo naranja en guías, pastilla en cuadros. */
    public function test_el_contador_va_en_circulo_en_guias(): void
    {
        $this->assertStringContainsString('rounded-full bg-primary-500/15', $this->render());
        $this->assertStringNotContainsString('rounded-full bg-primary-500/15', $this->render('variant="tiles"'));
    }

    /** En guías, la activa es una franja recta con su barra, no una píldora gris. */
    public function test_en_guias_la_activa_es_una_franja(): void
    {
        $this->assertSame(1, substr_count($this->render(), 'border-e-2 border-primary-500 bg-linear-to-r'));
        $this->assertSame(0, substr_count($this->render('variant="tiles"'), 'border-e-2 border-primary-500'));
    }

    /** En guías, la entrada activa lleva el punto donde el codo toca la fila, y solo ella. */
    public function test_el_punto_marca_solo_la_entrada_activa(): void
    {
        $this->assertSame(1, substr_count($this->render(), 'top-[13px] size-[5px] rounded-full bg-primary-500'));
        $this->assertSame(0, substr_count($this->render('variant="tiles"'), 'top-[13px] size-[5px] rounded-full bg-primary-500'));
    }
}
