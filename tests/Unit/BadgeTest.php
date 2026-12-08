<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Tests\TestCase;
use Illuminate\Support\Facades\Blade;

/**
 * `<x-zygma-badge>` se comprueba por la regla que lo sostiene: tres
 * tratamientos que salen de lo que significa la etiqueta, y el icono en el
 * lugar del punto.
 *
 * El icono se pinta con `svg()` de blade-icons, que el paquete no instala. El
 * sustituto de `Support/svg.php` lo imita lo justo —un `<svg>` con el nombre—
 * y se carga sólo en esta prueba.
 */
class BadgeTest extends TestCase
{
    private function render(string $blade): string
    {
        return Blade::render($blade);
    }

    private function conIconos(): void
    {
        require_once __DIR__.'/Support/svg.php';
    }

    public function test_sin_tono_es_un_dato_categorico(): void
    {
        $html = $this->render('<x-zygma-badge>Papá</x-zygma-badge>');

        $this->assertStringContainsString('border border-line text-content-muted', $html);
        $this->assertStringNotContainsString('rounded-full bg-current', $html);
    }

    public function test_con_tono_es_un_estado_con_punto(): void
    {
        $html = $this->render('<x-zygma-badge tone="success">Vinculado</x-zygma-badge>');

        $this->assertStringContainsString('border border-line text-success', $html);
        $this->assertStringContainsString('rounded-full bg-current', $html);
    }

    /** Neutral sigue siendo un estado: lleva punto, a diferencia del categórico. */
    public function test_neutral_lleva_punto_sin_color(): void
    {
        $html = $this->render('<x-zygma-badge tone="neutral">Inactivo</x-zygma-badge>');

        $this->assertStringContainsString('text-content-muted', $html);
        $this->assertStringContainsString('rounded-full bg-current', $html);
    }

    public function test_fuerte_tine_el_fondo_y_quita_el_punto(): void
    {
        $html = $this->render('<x-zygma-badge tone="danger" strong>Eliminado</x-zygma-badge>');

        $this->assertStringContainsString('bg-danger/10 text-danger', $html);
        $this->assertStringNotContainsString('rounded-full bg-current', $html);
    }

    /**
     * El icono ocupa el lugar del punto: con tono salían los dos juntos, y en
     * la app de origen hubo que quitarle el tono —y el color— a «Contacto vinculado»
     * para que el punto no acompañara al icono.
     */
    public function test_el_icono_ocupa_el_lugar_del_punto(): void
    {
        $this->conIconos();

        $html = $this->render('<x-zygma-badge tone="success" icon="lucide-link">Contacto vinculado</x-zygma-badge>');

        $this->assertStringContainsString('data-icono="lucide-link"', $html);
        $this->assertStringContainsString('size-3 shrink-0', $html);
        $this->assertStringNotContainsString('rounded-full bg-current', $html);
    }

    /** Sin tono y con tono fuerte también: el icono no depende del punto. */
    public function test_el_icono_va_en_los_tres_tratamientos(): void
    {
        $this->conIconos();

        $this->assertStringContainsString('data-icono="lucide-send"', $this->render('<x-zygma-badge icon="lucide-send">Invitado</x-zygma-badge>'));
        $this->assertStringContainsString('data-icono="lucide-trash"', $this->render('<x-zygma-badge tone="danger" strong icon="lucide-trash">Eliminado</x-zygma-badge>'));
    }

    /** Los atributos sueltos llegan a la pastilla: la app de origen le cuelga tooltips. */
    public function test_los_atributos_sueltos_llegan_a_la_pastilla(): void
    {
        $html = $this->render('<x-zygma-badge data-tooltip="Desde 2024" class="ml-2">Miembro</x-zygma-badge>');

        $this->assertMatchesRegularExpression('/<span[^>]*data-tooltip="Desde 2024"/', $html);
        $this->assertMatchesRegularExpression('/<span[^>]*class="[^"]*ml-2/', $html);
    }

    /** Junto a un dato, pegada al signo que le sigue: sin salto final que se pinte como espacio (DUI-75). */
    public function test_no_deja_un_espacio_antes_del_punto(): void
    {
        $this->assertStringEndsWith('</span>.', Blade::render('Estado <x-zygma-badge tone="success">Pagada</x-zygma-badge>.'));
    }
}
