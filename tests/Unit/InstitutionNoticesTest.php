<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Tests\TestCase;
use Illuminate\Support\Facades\Blade;

/**
 * `<x-zygma-institution-notices>` se comprueba por lo que renderiza: la cara
 * del usuario con su respuesta por tono, la de la administración con sus
 * parecidos, y lo que se cierra sin marcar nada.
 */
class InstitutionNoticesTest extends TestCase
{
    private const AVISOS = [
        ['id' => 'a1', 'tone' => 'ready', 'title' => 'Tu solicitud ya está lista', 'message' => 'Banorte ya está en el catálogo.', 'match' => ['name' => 'Banorte', 'logo' => null, 'color' => '#EB0029']],
        ['id' => 'a2', 'tone' => 'declined', 'title' => 'No agregamos Banco Patria al catálogo', 'message' => 'No encontramos que ofrezca tarjetas en México.', 'match' => ['name' => 'Banco Patria', 'logo' => null, 'color' => null]],
    ];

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

    public function test_cerrado_o_sin_nada_que_decir_no_pinta_nada(): void
    {
        $this->assertSame('', trim($this->render('<x-zygma-institution-notices :items="$items" />', ['items' => self::AVISOS])));
        $this->assertSame('', trim($this->render('<x-zygma-institution-notices :open="true" />')));
    }

    public function test_el_usuario_recorre_sus_avisos_y_responde_cada_uno(): void
    {
        $html = $this->render('<x-zygma-institution-notices :open="true" :items="$items" dismiss="cerrar" answer-action="marcarLeido" />', ['items' => self::AVISOS]);

        $this->assertStringContainsString(e(__('zygma-ui::institution-notices.title')), $html);
        $this->assertStringContainsString('Tu solicitud ya está lista', $html);
        $this->assertStringContainsString('No agregamos Banco Patria al catálogo', $html);
        $this->assertSame(1, substr_count($html, 'data-item="ready"'));
        $this->assertSame(1, substr_count($html, 'data-item="declined"'));
        // La respuesta corre la acción con el id, y su rótulo sigue al tono.
        $this->assertStringContainsString('this.$wire.marcarLeido(id)', $html);
        $this->assertStringContainsString(e(__('zygma-ui::institution-notices.yes')), $html);
        $this->assertStringContainsString(e(__('zygma-ui::institution-notices.understood')), $html);
        $this->assertStringContainsString(e(__('zygma-ui::institution-notices.of', ['n' => 1, 'total' => 2])), $html);
        // El recorrido es de Alpine: Livewire no lo pisa al volver a pintar.
        $this->assertStringContainsString('wire:ignore', $html);
        // La marca de un banco con color, en su tinte; sin color, en gris.
        $this->assertStringContainsString('color-mix(in oklab, #EB0029 11%', $html);
        $this->assertMatchesRegularExpression('/bg-panel-alt text-content-muted[^>]*>B</', $html);
        // Cerrar no responde nada.
        $this->assertSame(3, substr_count($html, 'cerrar'));
        $this->assertStringContainsString('data-close', $html);
        $this->assertStringNotContainsString('data-request', $html);
    }

    public function test_un_solo_aviso_no_lleva_contador(): void
    {
        $html = $this->render('<x-zygma-institution-notices :open="true" :items="$items" />', ['items' => [self::AVISOS[1]]]);

        $this->assertStringNotContainsString(e(__('zygma-ui::institution-notices.of', ['n' => 1, 'total' => 1])), $html);
        $this->assertStringContainsString(e(__('zygma-ui::institution-notices.understood')), $html);
        $this->assertStringNotContainsString('data-close', $html);
    }

    public function test_un_color_que_no_es_color_no_llega_al_estilo(): void
    {
        $aviso = ['id' => 7, 'tone' => 'ready', 'title' => 'Lista', 'match' => ['name' => 'Malo', 'color' => 'red;background:url(x)']];
        $html = $this->render('<x-zygma-institution-notices :open="true" :items="$items" />', ['items' => [$aviso]]);

        $this->assertStringNotContainsString('url(x)', $html);
        $this->assertStringContainsString('actual === 7', $html);
    }

    public function test_la_administracion_ve_lo_que_hay_por_revisar_y_a_que_se_parece(): void
    {
        $solicitudes = [
            ['name' => 'Bamorte', 'match' => ['name' => 'Banorte', 'logo' => null, 'color' => '#EB0029']],
            ['name' => 'Caja Popular Mexicana', 'match' => null],
        ];
        $html = $this->render('<x-zygma-institution-notices :open="true" :items="$items" :requests="$solicitudes" review-action="revisar" />', ['items' => self::AVISOS, 'solicitudes' => $solicitudes]);

        $this->assertStringContainsString(e(trans_choice('zygma-ui::institution-notices.review_title', 2)), $html);
        $this->assertStringContainsString(e(trans_choice('zygma-ui::institution-notices.review_description', 2)), $html);
        $this->assertSame(2, substr_count($html, 'data-request'));
        $this->assertStringContainsString(e(__('zygma-ui::institution-notices.looks_like')), $html);
        $this->assertStringContainsString('color-mix(in oklab, #EB0029 12%', $html);
        $this->assertStringContainsString(e(__('zygma-ui::institution-notices.no_match')), $html);
        $this->assertStringContainsString('wire:click="revisar"', $html);
        // Las dos caras no se mezclan: con solicitudes, los avisos no salen.
        $this->assertStringNotContainsString('data-item', $html);
        $this->assertStringNotContainsString('wire:ignore', $html);
    }

    public function test_una_sola_solicitud_se_cuenta_en_singular(): void
    {
        $html = $this->render('<x-zygma-institution-notices :open="true" :requests="$solicitudes" />', ['solicitudes' => [['name' => 'Bamorte', 'match' => null]]]);

        $this->assertStringContainsString(e(trans_choice('zygma-ui::institution-notices.review_title', 1)), $html);
        $this->assertStringContainsString(e(trans_choice('zygma-ui::institution-notices.review_description', 1)), $html);
        $this->assertStringNotContainsString('data-review', $html);
    }
}
