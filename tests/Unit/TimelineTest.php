<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Tests\TestCase;
use Illuminate\Support\Facades\Blade;

/**
 * `<x-zygma-timeline>` cuenta una historia: quién hizo qué y cuándo, con el
 * icono en el riel. Se comprueba lo que la sostiene: el tono tiñe solo el
 * icono, el actor y el momento son opcionales y el detalle va aparte.
 */
class TimelineTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        require_once __DIR__.'/Support/svg.php';
    }

    public function test_una_entrada_dice_quien_que_y_cuando(): void
    {
        $html = Blade::render(<<<'BLADE'
            <x-zygma-timeline>
                <x-zygma-timeline.item icon="lucide-pencil-line" actor="Arturo Jácome" when="hace 3 h" datetime="2026-10-02T09:42:00-06:00">
                    cambió la CLABE
                </x-zygma-timeline.item>
            </x-zygma-timeline>
        BLADE);

        $this->assertStringContainsString('<ol role="list"', $html);
        $this->assertStringContainsString('data-icono="lucide-pencil-line"', $html);
        $this->assertStringContainsString('Arturo Jácome', $html);
        $this->assertStringContainsString('cambió la CLABE', $html);
        $this->assertStringContainsString('datetime="2026-10-02T09:42:00-06:00"', $html);
    }

    /** Sin tono, el icono va en gris; con tono, solo el icono se tiñe. */
    public function test_el_tono_tine_el_icono(): void
    {
        $normal = Blade::render('<x-zygma-timeline.item icon="lucide-plus">creó el contacto</x-zygma-timeline.item>');
        $rechazo = Blade::render('<x-zygma-timeline.item icon="lucide-x" tone="danger">negó la clave</x-zygma-timeline.item>');

        $this->assertStringContainsString('ring-line text-content-subtle', $normal);
        $this->assertStringContainsString('ring-line text-danger', $rechazo);
    }

    /** Sin actor no hay avatar ni nombre, y el detalle solo aparece si se pasa. */
    public function test_actor_y_detalle_son_opcionales(): void
    {
        $sin = Blade::render('<x-zygma-timeline.item>El corte se cerró</x-zygma-timeline.item>');
        $con = Blade::render('<x-zygma-timeline.item actor="Laura">confirmó la clave<x-slot:detail>CLABE · •••• 8809</x-slot:detail></x-zygma-timeline.item>');

        $this->assertStringNotContainsString('font-medium text-content', $sin);
        $this->assertStringNotContainsString('bg-panel-alt px-3.5', $sin);
        $this->assertStringContainsString('CLABE · •••• 8809', $con);
    }
}
