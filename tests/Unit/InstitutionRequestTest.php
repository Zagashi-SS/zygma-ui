<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Tests\TestCase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;

/**
 * `<x-zygma-institution-request>` se comprueba por lo que renderiza: los
 * enlaces de Livewire por clave, la coincidencia con su botón y la rueda
 * encendida, y la confirmación en lugar del formulario.
 */
class InstitutionRequestTest extends TestCase
{
    /**
     * Renderiza, deja los búferes como estaban y quita las hojas inyectadas.
     *
     * @param  array<string, mixed>  $datos
     */
    private function render(string $blade, array $datos = []): string
    {
        $nivel = ob_get_level();

        try {
            $html = Blade::render($blade, $datos);
        } finally {
            while (ob_get_level() > $nivel) {
                ob_end_clean();
            }
        }

        return (string) preg_replace('/<style[^>]*>.*?<\/style>/s', '', $html);
    }

    public function test_cerrado_no_pinta_nada(): void
    {
        $this->assertSame('', trim($this->render('<x-zygma-institution-request wire:model="solicitud" />')));
    }

    public function test_abierto_enlaza_cada_clave_y_envia_con_el_formulario(): void
    {
        $html = $this->render('<x-zygma-institution-request :open="true" dismiss="cerrar" wire:model="solicitud" wire:submit="enviar" />');

        $this->assertStringContainsString('wire:model.live.debounce.300ms="solicitud.name"', $html);
        // El sitio también busca: viaja al salir del campo, no hasta enviar.
        $this->assertStringContainsString('wire:model.live.blur="solicitud.website"', $html);
        $this->assertSame(5, substr_count($html, 'wire:model="solicitud.type"'));
        $this->assertMatchesRegularExpression('/<form[^>]*wire:submit="enviar"/', $html);
        $this->assertStringContainsString('wire:click="cerrar"', $html);
        $this->assertStringContainsString(e(__('zygma-ui::institution-request.title')), $html);
        $this->assertStringNotContainsString('data-match', $html);
        $this->assertStringNotContainsString('data-lit', $html);
    }

    public function test_la_coincidencia_ofrece_su_boton_y_enciende_la_rueda(): void
    {
        $html = $this->render(
            '<x-zygma-institution-request :open="true" wire:model="solicitud" :match="$match" match-action="elegir" />',
            ['match' => ['name' => 'Banorte', 'color' => '#EB0029', 'detail' => 'banorte.com']],
        );

        $this->assertStringContainsString('data-match', $html);
        $this->assertStringContainsString('banorte.com', $html);
        $this->assertStringContainsString('wire:click="elegir"', $html);
        $this->assertStringContainsString('color-mix(in oklab, #EB0029 11%', $html);
        $this->assertStringContainsString('data-lit', $html);
    }

    public function test_un_color_con_css_de_mas_se_descarta(): void
    {
        $html = $this->render(
            '<x-zygma-institution-request :open="true" wire:model="solicitud" :match="$match" />',
            ['match' => ['name' => 'Banorte', 'color' => 'red; background: url(x)']],
        );

        $this->assertStringContainsString('data-match', $html);
        $this->assertStringNotContainsString('url(x)', $html);
    }

    public function test_enviada_cambia_el_formulario_por_la_confirmacion(): void
    {
        $html = $this->render('<x-zygma-institution-request :open="true" dismiss="cerrar" wire:model="solicitud" :sent="true" />');

        $this->assertStringContainsString('data-sent', $html);
        $this->assertStringContainsString(e(__('zygma-ui::institution-request.sent_title')), $html);
        $this->assertStringNotContainsString('<form', $html);
    }

    public function test_el_error_del_tipo_sale_bajo_sus_opciones(): void
    {
        View::share('errors', (new ViewErrorBag)->put('default', new MessageBag(['solicitud.type' => 'Elige un tipo válido.'])));

        try {
            $html = $this->render('<x-zygma-institution-request :open="true" wire:model="solicitud" />');
        } finally {
            View::share('errors', new ViewErrorBag);
        }

        $this->assertStringContainsString('Elige un tipo válido.', $html);
    }
}
