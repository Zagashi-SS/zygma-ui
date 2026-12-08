<?php

declare(strict_types=1);

namespace Zygma\Ui\Support;

use Illuminate\Support\HtmlString;

/**
 * La configuración de un componente de Alpine fuera de su `x-data` (DUI-56),
 * la receta que DUI-18 estrenó en el select.
 *
 * Si el `x-data` cambia entre dos renders de Livewire, Alpine reinicia el
 * componente con su valor de partida y `x-modelable` lo sube: el dato se
 * vacía sin que nadie lo toque. En las fechas pasaba al cambiar `today` tras
 * la medianoche del servidor, o `:min` y `:max` con el estado. Así que el
 * `x-data` lleva solo la lógica, que no cambia, y la configuración viaja en un
 * `<script>` JSON hijo que Livewire actualiza como cualquier otro nodo.
 */
final class ConfigEnScript
{
    private const FUENTE = ':scope > script[data-zygma-cfg]';

    /**
     * Vuelve a leer la configuración cuando Livewire cambia el script: `min`,
     * `max` y `today` quedan al día sin reiniciar nada. Va en el `x-init` de la
     * raíz. El observador no se desconecta: observa a un hijo y se va con él.
     */
    public const RELEER = "const f = \$el.querySelector('".self::FUENTE."'); new MutationObserver(() => cfg = JSON.parse(f.textContent)).observe(f, { childList: true, characterData: true, subtree: true })";

    /** El `<script>` que lee el `x-data`. Hijo directo de la raíz de Alpine. */
    public static function script(array $config): HtmlString
    {
        // `JSON_HEX_TAG` para que un rótulo con `</script>` no cierre la etiqueta.
        return new HtmlString('<script type="application/json" data-zygma-cfg>'.json_encode($config, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR).'</script>');
    }

    /**
     * El `x-data`: la lógica recibe la configuración como `cfg`, leída del
     * script al arrancar. La lógica es un objeto de JS que nombra `cfg` donde
     * antes llevaba la configuración incrustada.
     */
    public static function xData(string $logica): string
    {
        return '(cfg => ('.trim($logica)."))(JSON.parse(\$el.querySelector('".self::FUENTE."').textContent))";
    }
}
