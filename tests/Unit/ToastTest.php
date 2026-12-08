<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Tests\TestCase;
use Illuminate\Auth\GenericUser;
use Illuminate\Support\Facades\Blade;

/**
 * `<x-zygma-toast>` se comprueba por lo que renderiza. La pila, el reloj, el
 * cierre, Escape y los recientes los mira la e2e del sandbox; aquí, lo que el servidor
 * decide y puede fallar sin que nada reviente: cómo se anuncia, de dónde sale
 * la marca y qué trae la sesión.
 */
class ToastTest extends TestCase
{
    /** El marcado, sin la hoja ni el motor: sus clases y sus textos también están ahí. */
    private function render(string $blade, array $datos = []): string
    {
        return (string) preg_replace('/<(style|script)>.*?<\/\1>/s', '', Blade::render($blade, $datos));
    }

    /**
     * El visor es una región con nombre, para llegar a ella con el lector de
     * pantalla, y trae las dos regiones vivas desde la carga: una región viva
     * que se añade junto con su texto no se anuncia.
     */
    public function test_es_una_region_con_nombre_y_trae_las_dos_regiones_vivas(): void
    {
        $html = $this->render('<x-zygma-toast />');

        $this->assertMatchesRegularExpression('/role="region"\s+aria-label="'.preg_quote(__('zygma-ui::toast.region'), '/').'"/', $html);
        $this->assertSame(1, preg_match('/<div[^>]*role="status"[^>]*aria-live="polite"[^>]*><\/div>/', $html));
        $this->assertSame(1, preg_match('/<div[^>]*role="alert"[^>]*aria-live="assertive"[^>]*><\/div>/', $html));
    }

    /**
     * La marca de agua es opcional: zygma-ui sirve a más de una marca. Con
     * `mark` el componente escribe la variable; sin él no la escribe, para
     * que pueda llegar de la hoja de la aplicación o no llegar.
     */
    public function test_la_marca_llega_por_el_prop_y_sin_el_no_se_escribe(): void
    {
        $con = $this->render('<x-zygma-toast mark="/img/logo.svg" />');
        $sin = $this->render('<x-zygma-toast />');

        // El atributo llega escapado y el navegador lo decodifica.
        $this->assertStringContainsString(e("--zygma-toast-mark: url('/img/logo.svg')"), $con);
        $this->assertStringNotContainsString('--zygma-toast-mark', $sin);
    }

    /** Una URL con una comilla no puede cerrar el `url()` y colar otra declaración. */
    public function test_la_url_de_la_marca_no_puede_salirse_de_su_declaracion(): void
    {
        $html = $this->render('<x-zygma-toast :mark="$m" />', ['m' => "/x.svg'); position: fixed; --y: url('"]);

        $this->assertStringNotContainsString('position: fixed', $html);
    }

    /** La configuración que lee el motor: el `<script>` JSON hijo de la raíz. */
    private function configuracion(string $html): array
    {
        $this->assertSame(1, preg_match('/<script type="application\/json" data-zygma-cfg>(.*?)<\/script>/s', $html, $m), 'no hay script de configuración');

        return json_decode($m[1], associative: true, flags: JSON_THROW_ON_ERROR);
    }

    /**
     * Lo que dejó `flash()` en la sesión se pinta al arrancar. Viaja en un
     * `<script>` JSON hijo y no en el `x-data`: un `x-data` que cambia entre
     * dos renders reinicia el componente, y aquí se llevaría los toasts vivos.
     */
    public function test_el_flash_de_la_sesion_viaja_en_un_script_hijo_y_no_en_el_x_data(): void
    {
        $flash = [
            ['type' => 'error', 'title' => 'No se pudo importar', 'description' => '</script><b>', 'timeout' => null],
            ['type' => 'success', 'title' => 'Listo', 'description' => null, 'timeout' => 8000],
        ];
        session()->flash('zygma-toast', $flash);

        $html = Blade::render('<x-zygma-toast />');

        $this->assertSame($flash, $this->configuracion($html)['flash']);
        $this->assertSame(1, preg_match('/x-data="([^"]*)"/', $html, $m));
        $this->assertSame('zygmaToast', $m[1]);
    }

    public function test_sin_flash_arranca_vacio_y_lleva_el_rotulo_del_cierre(): void
    {
        $cfg = $this->configuracion(Blade::render('<x-zygma-toast />'));

        $this->assertSame([], $cfg['flash']);
        $this->assertSame(__('zygma-ui::toast.close'), $cfg['close']);
        $this->assertSame(__('zygma-ui::toast.recent_remove'), $cfg['remove']);
    }

    /**
     * Los recientes viven en sessionStorage bajo una clave con el id de quien
     * entró: en un equipo compartido, quien entra en la misma pestaña no ve
     * los recibos de quien salió.
     */
    public function test_los_recientes_van_por_usuario(): void
    {
        $this->assertSame('', $this->configuracion(Blade::render('<x-zygma-toast />'))['owner']);

        $this->actingAs(new GenericUser(['id' => 42]));

        $this->assertSame('42', $this->configuracion(Blade::render('<x-zygma-toast />'))['owner']);
    }

    /**
     * Los recientes los abre un botón de la barra, no un asa fija al borde,
     * que tapaba lo que hubiera en él. Lanza el evento que escucha el toast y
     * dice cuántos recibos hay antes de que arranque Alpine.
     */
    public function test_el_disparador_abre_los_recientes_por_evento(): void
    {
        $html = $this->render('<x-zygma-toast-trigger class="size-10" />');

        $this->assertStringContainsString('data-zygma-toast-trigger', $html);
        $this->assertStringContainsString("\$dispatch('zygma-toast-recientes')", $html);
        $this->assertStringContainsString('aria-label="'.e(__('zygma-ui::toast.recent_open', ['count' => 0])).'"', $html);
        $this->assertMatchesRegularExpression('/class="zygma-toast-trigger size-10"/', $html);
        $this->assertStringNotContainsString('data-zygma-toast-asa', $this->render('<x-zygma-toast />'));
    }

    /** La hoja va una vez aunque estén el disparador y el toast en la página. */
    public function test_la_hoja_va_una_sola_vez(): void
    {
        $html = Blade::render('<x-zygma-toast-trigger /><x-zygma-toast />');

        $this->assertSame(1, substr_count($html, '@property --zygma-toast-giro'));
    }
}
