<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Concerns\Dialogs;
use Zygma\Ui\Tests\TestCase;
use Illuminate\Support\Facades\Blade;
use InvalidArgumentException;

/**
 * El diálogo programático: el trait con la forma de la API de TallStackUI y
 * `<x-zygma-dialogs>`, que lo pinta.
 *
 * El paquete no depende de Livewire: el trait solo pide un `dispatch()` y,
 * para saber a quién llamar, un `getId()`. Aquí los pone un objeto cualquiera.
 * Los botones, Escape y la llamada al componente los mira el sandbox.
 */
class DialogsTest extends TestCase
{
    /** Quien usa el trait: algo con `dispatch()` y `getId()`, como un componente Livewire. */
    private function componente(): object
    {
        return new class
        {
            use Dialogs { dialog as public; }

            /** @var list<array{string, array<string, mixed>}> */
            public array $enviados = [];

            public function dispatch(string $evento, mixed ...$datos): void
            {
                $this->enviados[] = [$evento, $datos];
            }

            public function getId(): string
            {
                return 'lw-contactos';
            }
        };
    }

    public function test_send_despacha_zygma_dialog_con_los_botones_y_el_componente_que_lo_lanza(): void
    {
        $componente = $this->componente();

        $componente->dialog()
            ->question('¿Eliminar contacto?', 'Se va de tu lista.')
            ->confirm('Eliminar', 'delete', 'b1e6')
            ->cancel('Cancelar')
            ->send();

        $this->assertSame([[
            'zygma-dialog',
            [
                'type' => 'question',
                'title' => '¿Eliminar contacto?',
                'description' => 'Se va de tu lista.',
                'confirm' => ['text' => 'Eliminar', 'method' => 'delete', 'params' => 'b1e6'],
                'cancel' => ['text' => 'Cancelar', 'method' => null, 'params' => null],
                'hooks' => [],
                'persistent' => false,
                'reference' => 'lw-contactos',
            ],
        ]], $componente->enviados);
    }

    /** Los cinco tonos son los cinco métodos, y sin `confirm()` ni `cancel()` no viaja ningún botón. */
    public function test_cada_tono_es_un_metodo_y_los_botones_son_opcionales(): void
    {
        $componente = $this->componente();

        foreach (['success', 'error', 'info', 'warning', 'question'] as $tono) {
            $componente->dialog()->{$tono}('Listo')->send();
        }

        $datos = array_column($componente->enviados, 1);
        $this->assertSame(['success', 'error', 'info', 'warning', 'question'], array_column($datos, 'type'));
        $this->assertSame([null], array_unique(array_column($datos, 'confirm')));
        $this->assertSame([null], array_unique(array_column($datos, 'cancel')));
    }

    public function test_persistent_viaja_y_hook_acepta_un_arreglo_o_una_funcion(): void
    {
        $componente = $this->componente();

        $componente->dialog()->warning('¿Revertir este pago?')
            ->persistent()
            ->hook(['dismiss' => ['method' => 'olvidar', 'params' => 7], 'ok' => fn () => ['method' => 'listo']])
            ->send();

        $datos = $componente->enviados[0][1];
        $this->assertTrue($datos['persistent']);
        $this->assertSame(['dismiss' => ['method' => 'olvidar', 'params' => 7], 'ok' => ['method' => 'listo']], $datos['hooks']);
    }

    /** Un momento que no existe se dice al escribirlo y no queda como un hook que nunca corre. */
    public function test_hook_rechaza_un_momento_que_no_existe(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->componente()->dialog()->info('Listo')->hook(['timeout' => ['method' => 'x']]);
    }

    /**
     * Con `flash()` espera en la sesión a la página siguiente y no se abre en
     * esta; con `flash(true)`, las dos cosas. Es lo que sobrevive a un redirect.
     */
    public function test_flash_lo_deja_en_la_sesion_y_solo_despacha_si_se_pide(): void
    {
        $componente = $this->componente();

        $componente->dialog()->success('Cuenta importada')->flash()->send();
        $this->assertSame([], $componente->enviados);
        $this->assertSame('Cuenta importada', session('zygma-dialog')['title']);

        $componente->dialog()->success('Y esta también')->flash(true)->send();
        $this->assertCount(1, $componente->enviados);
        $this->assertSame('Y esta también', session('zygma-dialog')['title']);
    }

    /** Sin `dispatch()`, como desde un controlador, solo puede llegar a la página siguiente. */
    public function test_sin_dispatch_va_a_la_sesion_y_sin_componente_al_que_llamar(): void
    {
        $controlador = new class
        {
            use Dialogs { dialog as public; }
        };

        $controlador->dialog()->error('No se pudo guardar')->send();

        $this->assertSame('No se pudo guardar', session('zygma-dialog')['title']);
        $this->assertNull(session('zygma-dialog')['reference']);
    }

    /**
     * Lo que escribió la gente se pinta como texto: el título y la
     * descripción van en `x-text` y el componente no tiene ningún `x-html`.
     */
    public function test_el_componente_pinta_el_titulo_y_la_descripcion_como_texto(): void
    {
        $html = (string) preg_replace('/<(style|script)[^>]*>.*?<\/\1>/s', '', Blade::render('<x-zygma-dialogs />'));

        $this->assertMatchesRegularExpression('/<h2 id="zygma-dialogs-titulo"[^>]*x-text="d\?\.title"/', $html);
        $this->assertMatchesRegularExpression('/<p id="zygma-dialogs-texto"[^>]*x-text="d\?\.description"/', $html);
        $this->assertStringNotContainsString('x-html', $html);
    }

    /** Lo flasheado llega en el script de configuración, y un `</script>` del título no lo cierra. */
    public function test_lo_flasheado_viaja_en_la_configuracion_sin_poder_cerrar_el_script(): void
    {
        $this->componente()->dialog()->question('</script><script>alert(1)</script>')->flash()->send();

        $html = Blade::render('<x-zygma-dialogs />');

        preg_match('/<script type="application\/json" data-zygma-cfg>(.*?)<\/script>/s', $html, $script);
        $this->assertSame('</script><script>alert(1)</script>', json_decode($script[1], true)['flash']['title']);
    }
}
