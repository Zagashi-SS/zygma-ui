<?php

declare(strict_types=1);

namespace Zygma\Ui\Support;

/**
 * El destino de un enlace que pinta un componente con datos del consumidor
 * (DUI-2). `{{ }}` escapa el HTML, pero un `javascript:` en un `href` se
 * ejecuta igual al pulsarlo.
 */
final class Url
{
    private const ESQUEMAS = ['http', 'https', 'mailto', 'tel'];

    /**
     * La URL tal cual si es relativa o de un esquema seguro, o null. El
     * esquema se lee como lo lee el navegador: sin mayúsculas y quitando
     * antes los tabuladores, saltos y espacios, que ignora.
     */
    public static function safe(?string $url): ?string
    {
        if ($url === null) {
            return null;
        }

        $limpia = (string) preg_replace('/[\x00-\x20]+/', '', $url);

        if (! preg_match('/^([a-z][a-z0-9+.-]*):/i', $limpia, $m)) {
            return $url;
        }

        return in_array(strtolower($m[1]), self::ESQUEMAS, true) ? $url : null;
    }
}
