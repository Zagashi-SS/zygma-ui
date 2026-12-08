<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Concerns\Toasts;
use Zygma\Ui\Tests\TestCase;

/**
 * El trait que lanza un toast desde un componente, con la forma de la API de
 * TallStackUI para que migrar sea cambiar el `use`.
 *
 * El paquete no depende de Livewire: el trait solo pide a quien lo usa un
 * `dispatch()`, así que aquí lo usa un objeto cualquiera que apunta lo que le
 * mandan. Con un componente Livewire de verdad se prueba en el sandbox.
 */
class ToastsTest extends TestCase
{
    /** Quien usa el trait: algo con `dispatch()`, como un componente Livewire. */
    private function componente(): object
    {
        return new class
        {
            use Toasts { toast as public; }

            /** @var list<array{string, array<string, mixed>}> */
            public array $enviados = [];

            public function dispatch(string $evento, mixed ...$datos): void
            {
                $this->enviados[] = [$evento, $datos];
            }
        };
    }

    public function test_send_despacha_zygma_toast_con_el_tono_el_titulo_y_la_descripcion(): void
    {
        $componente = $this->componente();

        $componente->toast()->success('Contacto guardado', 'CLABE 012180001234567891')->send();

        $this->assertSame([[
            'zygma-toast',
            ['type' => 'success', 'title' => 'Contacto guardado', 'description' => 'CLABE 012180001234567891', 'timeout' => null],
        ]], $componente->enviados);
    }

    /** Los cuatro tonos son los cuatro métodos, y la descripción es opcional. */
    public function test_cada_tono_es_un_metodo_y_la_descripcion_es_opcional(): void
    {
        $componente = $this->componente();

        foreach (['success', 'error', 'warning', 'info'] as $tono) {
            $componente->toast()->{$tono}('Listo')->send();
        }

        $this->assertSame(
            [
                ['type' => 'success', 'title' => 'Listo', 'description' => null, 'timeout' => null],
                ['type' => 'error', 'title' => 'Listo', 'description' => null, 'timeout' => null],
                ['type' => 'warning', 'title' => 'Listo', 'description' => null, 'timeout' => null],
                ['type' => 'info', 'title' => 'Listo', 'description' => null, 'timeout' => null],
            ],
            array_column($componente->enviados, 1),
        );
    }

    /** Sin `timeout()` va `null` y el componente pone la duración de su tono. */
    public function test_timeout_fija_la_duracion_en_milisegundos(): void
    {
        $componente = $this->componente();

        $componente->toast()->info('Listo')->timeout(8000)->send();

        $this->assertSame(8000, $componente->enviados[0][1]['timeout']);
    }

    /**
     * Con `flash()` no hay evento: el toast espera en la sesión a la página
     * siguiente, que es la que lo pinta. Es lo que sobrevive a un redirect.
     */
    public function test_flash_lo_deja_en_la_sesion_y_no_despacha(): void
    {
        $componente = $this->componente();

        $componente->toast()->error('No se pudo importar')->flash()->send();

        $this->assertSame([], $componente->enviados);
        $this->assertSame(
            [['type' => 'error', 'title' => 'No se pudo importar', 'description' => null, 'timeout' => null]],
            session('zygma-toast'),
        );
    }

    public function test_dos_flashes_en_la_misma_peticion_son_dos_toasts(): void
    {
        $componente = $this->componente();

        $componente->toast()->success('Se importaron 12 cuentas')->flash()->send();
        $componente->toast()->warning('Dos venían repetidas')->flash()->send();

        $this->assertSame(['Se importaron 12 cuentas', 'Dos venían repetidas'], array_column(session('zygma-toast'), 'title'));
    }

    /**
     * Lo que se flasheó en la petición anterior sigue legible en esta, que es
     * donde se pinta. Acumular sobre eso lo enseñaría dos veces.
     */
    public function test_el_flash_de_la_peticion_anterior_no_se_repite(): void
    {
        $componente = $this->componente();

        $componente->toast()->success('De la petición anterior')->flash()->send();
        session()->ageFlashData();

        $componente->toast()->success('De esta')->flash()->send();

        $this->assertSame(['De esta'], array_column(session('zygma-toast'), 'title'));
    }
}
