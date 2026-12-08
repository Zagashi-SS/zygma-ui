<?php

declare(strict_types=1);

namespace Zygma\Ui\Support;

use Collator;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberType;
use libphonenumber\PhoneNumberUtil;
use Locale;

/**
 * El catálogo de países del paquete: lo que alimenta a `<x-zygma-country>` y
 * a `<x-zygma-phone>`.
 *
 * - La lista es la de ISO 3166-1, escrita aquí y no sacada de ICU: ICU
 *   también nombra regiones que no son países —la Unión Europea, la
 *   Eurozona, códigos de prueba como XA— y su lista cambia con la versión.
 * - Los nombres salen de ICU (`intl`), en el idioma de la aplicación; sin
 *   `intl` queda el código.
 * - Las ladas, las máscaras y los ejemplos salen de libphonenumber (la
 *   versión lite de giggsey), de los números de ejemplo de cada país: así un
 *   celular de Argentina lleva su 9 y un fijo de Brasil sus 10 dígitos, cosas
 *   que unas máscaras escritas a mano no sabían.
 * - Las banderas son las de circle-flags (MIT), copiadas en
 *   `resources/flags` y servidas por la ruta `zygma-ui.flag`. Sin emojis: en
 *   Windows salen como dos letras y en un sistema sin la fuente, como cuadros.
 */
final class Paises
{
    /** ISO 3166-1 alfa-2: los 249 códigos oficiales. */
    public const TODOS = 'AD AE AF AG AI AL AM AO AQ AR AS AT AU AW AX AZ BA BB BD BE BF BG BH BI BJ BL BM BN BO BQ BR BS BT BV BW BY BZ '
        .'CA CC CD CF CG CH CI CK CL CM CN CO CR CU CV CW CX CY CZ DE DJ DK DM DO DZ EC EE EG EH ER ES ET FI FJ FK FM FO FR '
        .'GA GB GD GE GF GG GH GI GL GM GN GP GQ GR GS GT GU GW GY HK HM HN HR HT HU ID IE IL IM IN IO IQ IR IS IT JE JM JO JP '
        .'KE KG KH KI KM KN KP KR KW KY KZ LA LB LC LI LK LR LS LT LU LV LY MA MC MD ME MF MG MH MK ML MM MN MO MP MQ MR MS MT '
        .'MU MV MW MX MY MZ NA NC NE NF NG NI NL NO NP NR NU NZ OM PA PE PF PG PH PK PL PM PN PR PS PT PW PY QA RE RO RS RU RW '
        .'SA SB SC SD SE SG SH SI SJ SK SL SM SN SO SR SS ST SV SX SY SZ TC TD TF TG TH TJ TK TL TM TN TO TR TT TV TW TZ UA UG '
        .'UM US UY UZ VA VC VE VG VI VN VU WF WS YE YT ZA ZM ZW';

    /** Latinoamérica, que va primero en el selector: es de donde es casi todo el que lo usa. */
    public const LATINOAMERICA = ['AR', 'BO', 'BR', 'CL', 'CO', 'CR', 'CU', 'DO', 'EC', 'GT', 'HN', 'MX', 'NI', 'PA', 'PE', 'PR', 'PY', 'SV', 'UY', 'VE'];

    /**
     * Las ladas que ofrece `<x-zygma-phone>` si no se le dicen otras: las
     * principales de Latinoamérica y Estados Unidos, donde mucha gente de
     * aquí tiene número. `countries` acepta cualquier otro país.
     */
    public const LADAS = ['MX', 'US', 'CO', 'AR', 'CL', 'PE', 'EC', 'GT', 'BR'];

    /** La versión de circle-flags: invalida la caché de un año de la ruta. */
    public const VERSION_DE_BANDERAS = '2.8.3';

    /** @var array<string, array{codigo: string, mascaras: list<string>, ejemplo: string}> */
    private static array $telefonos = [];

    /** @return list<string> */
    public static function codigos(): array
    {
        return explode(' ', self::TODOS);
    }

    /** La URL de la bandera redonda del país, servida por el paquete. */
    public static function bandera(string $codigo): string
    {
        return route('zygma-ui.flag', ['codigo' => strtolower($codigo), 'v' => self::VERSION_DE_BANDERAS]);
    }

    public static function nombre(string $codigo, ?string $idioma = null): string
    {
        return class_exists(Locale::class)
            ? Locale::getDisplayRegion('-'.$codigo, $idioma ?? app()->getLocale())
            : $codigo;
    }

    /**
     * Las opciones de `<x-zygma-select>`, agrupadas: Latinoamérica y luego el
     * resto, cada grupo en el orden del idioma —la Á junto a la A—, y cada
     * país con su bandera. Con `$solo`, solo esos países y sin grupos.
     *
     * @param  list<string>|null  $solo
     * @return list<array{label: string, value: string, image: string}>|list<array{label: string, options: list<array{label: string, value: string, image: string}>}>
     */
    public static function opciones(?array $solo = null, ?string $idioma = null): array
    {
        $idioma ??= app()->getLocale();
        $opcion = fn (string $codigo): array => ['label' => self::nombre($codigo, $idioma), 'value' => $codigo, 'image' => self::bandera($codigo)];

        if ($solo !== null) {
            return self::ordenar(array_map($opcion, array_values(array_intersect(array_map('strtoupper', $solo), self::codigos()))), $idioma);
        }

        return [
            ['label' => __('zygma-ui::country.latin_america'), 'options' => self::ordenar(array_map($opcion, self::LATINOAMERICA), $idioma)],
            ['label' => __('zygma-ui::country.rest'), 'options' => self::ordenar(array_map($opcion, array_values(array_diff(self::codigos(), self::LATINOAMERICA))), $idioma)],
        ];
    }

    /**
     * Las ladas que pide `<x-zygma-phone>`, en el orden en que se piden: la
     * primera es la de por defecto si no se dice otra. Un país sin lada en
     * libphonenumber —la Antártida— se queda fuera.
     *
     * @param  list<string>|null  $solo
     * @return array<string, array{codigo: string, mascaras: list<string>, ejemplo: string, nombre: string, bandera: string}>
     */
    public static function telefonos(?array $solo = null, ?string $idioma = null): array
    {
        $ladas = [];
        foreach (array_map('strtoupper', $solo ?? self::LADAS) as $codigo) {
            $datos = self::telefono($codigo);
            if ($datos !== null) {
                $ladas[$codigo] = $datos + ['nombre' => self::nombre($codigo, $idioma), 'bandera' => self::bandera($codigo)];
            }
        }

        return $ladas;
    }

    /**
     * La lada de un país y las máscaras de su número nacional, sacadas del
     * ejemplo de celular y del de fijo en formato internacional, sin la lada:
     * «+54 9 11 2345-6789» deja «# ## ####-####». Las máscaras van de la más
     * corta a la más larga, y el campo usa la primera en la que caben los
     * dígitos tecleados.
     *
     * @return array{codigo: string, mascaras: list<string>, ejemplo: string}|null
     */
    private static function telefono(string $codigo): ?array
    {
        if (array_key_exists($codigo, self::$telefonos)) {
            return self::$telefonos[$codigo];
        }

        $util = PhoneNumberUtil::getInstance();
        $lada = $util->getCountryCodeForRegion($codigo);
        if ($lada === 0) {
            return null;
        }

        $ejemplos = [];
        foreach ([PhoneNumberType::MOBILE, PhoneNumberType::FIXED_LINE] as $tipo) {
            $numero = $util->getExampleNumberForType($codigo, $tipo);
            if ($numero !== null) {
                $ejemplos[] = trim((string) preg_replace('/^\+'.$lada.'\s*/', '', $util->format($numero, PhoneNumberFormat::INTERNATIONAL)));
            }
        }
        if ($ejemplos === []) {
            return null;
        }

        $mascaras = array_values(array_unique(array_map(fn (string $ejemplo): string => (string) preg_replace('/\d/', '#', $ejemplo), $ejemplos)));
        usort($mascaras, fn (string $a, string $b): int => substr_count($a, '#') <=> substr_count($b, '#'));

        return self::$telefonos[$codigo] = ['codigo' => (string) $lada, 'mascaras' => $mascaras, 'ejemplo' => $ejemplos[0]];
    }

    /**
     * En el orden del idioma: con `Collator`, la Á va junto a la A y no
     * después de la Z.
     *
     * @template T of array{label: string}
     *
     * @param  list<T>  $opciones
     * @return list<T>
     */
    private static function ordenar(array $opciones, string $idioma): array
    {
        $collator = class_exists(Collator::class) ? new Collator($idioma) : null;

        usort($opciones, fn (array $a, array $b): int => $collator?->compare($a['label'], $b['label']) ?: strcmp($a['label'], $b['label']));

        return $opciones;
    }
}
