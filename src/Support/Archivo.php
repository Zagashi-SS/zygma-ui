<?php

declare(strict_types=1);

namespace Zygma\Ui\Support;

use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\Livewire;
use Throwable;

/**
 * Lo que comparten los campos que suben un archivo —`x-zygma-file` y
 * `x-zygma-photo`—: qué archivo tiene ya el campo al pintarse, de qué clase es
 * y cómo se dice lo que pesa.
 *
 * El navegador sabe lo que acaba de elegir la persona, pero solo mientras el
 * campo siga montado. Lo que el servidor sabe —el archivo guardado, o la
 * subida temporal que sigue en la propiedad— es lo que sobrevive a cambiar de
 * sección en un formulario largo y volver.
 */
final class Archivo
{
    private const IMAGENES = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'avif', 'bmp', 'svg'];

    /** Cómo se dice cada tipo de `accept` en la pista de la caja. */
    private const ETIQUETAS = [
        'image/jpeg' => 'JPG', 'image/jpg' => 'JPG', 'image/png' => 'PNG', 'image/webp' => 'WebP',
        'image/gif' => 'GIF', 'image/avif' => 'AVIF', 'image/svg+xml' => 'SVG', 'application/pdf' => 'PDF',
    ];

    /**
     * La subida temporal que ya está en la propiedad de Livewire, o null.
     *
     * Solo dentro de un componente de Livewire y solo si la propiedad guarda
     * un archivo temporal: el paquete no depende de Livewire, y sin él no hay
     * nada que leer. Un archivo temporal que ya no está en el disco —pasaron
     * sus 24 horas— cuenta como que no hay.
     *
     * @return array{nombre: string, peso: int|null, clase: string, url: string|null, temporal: true, fichero: string}|null
     */
    public static function temporal(?string $propiedad): ?array
    {
        if ($propiedad === null || ! class_exists(Livewire::class) || ! ($componente = Livewire::current())) {
            return null;
        }

        $archivo = data_get($componente, $propiedad);

        if (! $archivo instanceof TemporaryUploadedFile) {
            return null;
        }

        try {
            $nombre = $archivo->getClientOriginalName();

            return [
                'nombre' => $nombre,
                'peso' => $archivo->getSize() ?: null,
                'clase' => self::clase($nombre),
                // Livewire solo firma una dirección para lo que se puede
                // previsualizar; de un PDF temporal no hay dónde verlo.
                'url' => $archivo->isPreviewable() ? $archivo->temporaryUrl() : null,
                'temporal' => true,
                // Su nombre en el disco temporal: con él, quitarlo borra el
                // archivo en vez de dejarlo a la limpieza de Livewire.
                'fichero' => $archivo->getFilename(),
            ];
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * El archivo ya guardado, con la misma forma que el temporal, o null.
     *
     * La dirección pasa por `Url::safe`: acaba en un `src` y en un `href`, y
     * un `javascript:` ahí se ejecuta. El nombre, si no llega, sale de ella.
     *
     * @return array{nombre: string, peso: int|null, clase: string, url: string, temporal: false}|null
     */
    public static function guardado(?string $url, ?string $nombre = null, int|string|null $peso = null): ?array
    {
        $url = Url::safe(filled($url) ? $url : null);

        if ($url === null) {
            return null;
        }

        $nombre = filled($nombre) ? (string) $nombre : rawurldecode(basename((string) parse_url($url, PHP_URL_PATH)));

        return [
            'nombre' => $nombre,
            'peso' => is_numeric($peso) ? (int) $peso : null,
            'clase' => self::clase($nombre),
            'url' => $url,
            'temporal' => false,
        ];
    }

    /** `imagen`, `pdf` u `otro`, por la extensión: decide qué se pinta de él. */
    public static function clase(string $nombre): string
    {
        $extension = strtolower(pathinfo($nombre, PATHINFO_EXTENSION));

        return match (true) {
            in_array($extension, self::IMAGENES, true) => 'imagen',
            $extension === 'pdf' => 'pdf',
            default => 'otro',
        };
    }

    /** Lo que pesa, como se lee: «850 KB», «1.2 MB». Recibe bytes. */
    public static function peso(int $bytes): string
    {
        return match (true) {
            $bytes >= 1024 ** 3 => self::cifra($bytes / 1024 ** 3).' GB',
            $bytes >= 1024 ** 2 => self::cifra($bytes / 1024 ** 2).' MB',
            $bytes >= 1024 => round($bytes / 1024).' KB',
            default => $bytes.' B',
        };
    }

    /**
     * La pista de la caja vacía, armada con lo que el campo ya sabe: «JPG,
     * PNG o PDF, hasta 10 MB». Escrita a mano en cada uso se separa de las
     * reglas a la primera vez que alguien cambie el tope.
     *
     * @param  string|null  $accept  Como el atributo nativo: tipos MIME o extensiones, con comas.
     * @param  int|null  $max  En kilobytes, como la regla `max` del validador.
     */
    public static function formatos(?string $accept, ?int $max): ?string
    {
        $tipos = collect(explode(',', (string) $accept))
            ->map(fn (string $tipo): string => strtolower(trim($tipo)))
            ->filter()
            ->map(fn (string $tipo): string => match (true) {
                isset(self::ETIQUETAS[$tipo]) => self::ETIQUETAS[$tipo],
                $tipo === 'image/*' => __('zygma-ui::file.images'),
                str_starts_with($tipo, '.') => strtoupper(substr($tipo, 1)),
                default => strtoupper((string) str($tipo)->afterLast('/')),
            })
            ->unique()
            ->values();

        // «JPG, PNG o PDF»: comas, y la conjunción antes del último.
        $lista = $tipos->count() > 1
            ? $tipos->slice(0, -1)->implode(', ').' '.__('zygma-ui::file.or').' '.$tipos->last()
            : $tipos->first();

        $tope = $max ? self::peso($max * 1024) : null;

        return match (true) {
            $lista !== null && $tope !== null => __('zygma-ui::file.formats_up_to', ['formats' => $lista, 'max' => $tope]),
            $lista !== null => $lista,
            $tope !== null => __('zygma-ui::file.up_to', ['max' => $tope]),
            default => null,
        };
    }

    /** Un decimal, sin el «.0» de las cifras redondas: 10 MB, 1.5 MB. */
    private static function cifra(float $valor): string
    {
        return rtrim(rtrim(number_format($valor, 1, '.', ''), '0'), '.');
    }
}
