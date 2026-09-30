<?php

declare(strict_types=1);

namespace Zygma\Ui\Support;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Str;

/**
 * Lo que `<x-zygma-pass>` calcula a partir de los datos del miembro: el QR, la
 * banda de lectura mecánica y el monograma.
 */
final class Pass
{
    /**
     * El QR como SVG inline, sin fondo y con los módulos en `currentColor`:
     * así hereda el tono del texto y se posa sobre el material, como en las
     * tarjetas de referencia. Nada si no hay contenido o no está el generador.
     */
    public static function qr(?string $data): ?string
    {
        if ($data === null || trim($data) === '' || ! class_exists(Writer::class)) {
            return null;
        }

        $renderer = new ImageRenderer(new RendererStyle(160, 0), new SvgImageBackEnd);
        $svg = (new Writer($renderer))->writeString(trim($data));

        $svg = preg_replace('/^<\?xml[^>]*>\s*/', '', $svg);
        $svg = preg_replace('/<rect [^>]*fill="#ffffff"\s*\/>/', '', $svg, 1);
        $svg = str_replace(' fill="#000000"', '', $svg);

        return preg_replace('/\swidth="[^"]*"\sheight="[^"]*"/', ' width="100%" height="100%" fill="currentColor"', $svg, 1);
    }

    /**
     * Dos líneas de 30 caracteres al estilo de la zona de lectura mecánica de
     * un pasaporte (ICAO 9303). Decorativas: sin dígitos de control.
     *
     * @return array{0: string, 1: string}
     */
    public static function mrz(?string $brand, ?string $name, ?string $id, ?string $role, ?string $since): array
    {
        $field = fn (?string $s): string => trim(strtoupper(preg_replace('/[^A-Za-z0-9]+/', '<', Str::ascii((string) $s))), '<');

        $first = 'P<'.$field($brand).'<<'.$field($name);
        $second = preg_replace('/[^0-9A-Z]/', '', strtoupper((string) $id)).'<'.substr($field($role), 0, 8).'<'.$field($since);

        return [
            substr(str_pad($first, 30, '<'), 0, 30),
            substr(str_pad($second, 30, '<'), 0, 30),
        ];
    }

    /**
     * Dos letras: las iniciales de las dos primeras palabras, o las dos
     * primeras letras si el nombre es una sola palabra. "Keshav" → KE,
     * "A. Jacome" → AJ.
     */
    public static function monogram(?string $name): string
    {
        $words = array_values(array_filter(
            preg_split('/\s+/', trim((string) $name), -1, PREG_SPLIT_NO_EMPTY) ?: [],
            fn (string $w): bool => (bool) preg_match('/\p{L}/u', $w),
        ));

        $monogram = count($words) >= 2
            ? mb_substr($words[0], 0, 1).mb_substr($words[1], 0, 1)
            : mb_substr($words[0] ?? '', 0, 2);

        return mb_strtoupper($monogram === '' ? '?' : $monogram);
    }
}
