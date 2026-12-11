<?php

declare(strict_types=1);

namespace Zygma\Ui\Support;

use DateTimeImmutable;
use DateTimeInterface;

/**
 * Las claves de identidad de México —CURP, RFC y NSS— y los 32 estados.
 *
 * Cada clave se revisa por capas: forma, estructura (la fecha existe) y
 * dígito verificador. El resultado dice qué falló sin decidir si es error:
 * eso lo deciden las reglas (`Rules\Curp`, `Rules\Rfc`, `Rules\Nss`) y el
 * campo del navegador, que da el mismo veredicto.
 *
 * - `motivo` es lo que hace a la clave imposible: `longitud`, `formato` o `fecha`.
 * - `digito` dice si el verificador cuadra. En la CURP y el NSS es error; en
 *   el RFC, aviso: el SAT tiene RFC vigentes cuyo dígito no cuadra (≈1.5 %,
 *   según python-stdnum).
 * - `aviso` marca las cuatro letras que forman una palabra inconveniente:
 *   RENAPO y el SAT las cambian por X, así que una clave que las trae casi
 *   siempre es un error de captura.
 *
 * Los índices de los diccionarios salen de `mb_str_split`: `strpos` cuenta
 * bytes y la Ñ ocupa dos, así que todo lo que va después se correría uno.
 */
final class Mx
{
    /**
     * Los 32 estados por su clave de la CURP, con su clave de INEGI (la que usa
     * el catálogo de códigos postales de Correos de México) y el nombre que se
     * guarda. En la CURP, `NE` es «nacido en el extranjero».
     */
    public const ESTADOS = [
        'AS' => ['clave' => '01', 'nombre' => 'Aguascalientes'],
        'BC' => ['clave' => '02', 'nombre' => 'Baja California'],
        'BS' => ['clave' => '03', 'nombre' => 'Baja California Sur'],
        'CC' => ['clave' => '04', 'nombre' => 'Campeche'],
        'CL' => ['clave' => '05', 'nombre' => 'Coahuila'],
        'CM' => ['clave' => '06', 'nombre' => 'Colima'],
        'CS' => ['clave' => '07', 'nombre' => 'Chiapas'],
        'CH' => ['clave' => '08', 'nombre' => 'Chihuahua'],
        'DF' => ['clave' => '09', 'nombre' => 'Ciudad de México'],
        'DG' => ['clave' => '10', 'nombre' => 'Durango'],
        'GT' => ['clave' => '11', 'nombre' => 'Guanajuato'],
        'GR' => ['clave' => '12', 'nombre' => 'Guerrero'],
        'HG' => ['clave' => '13', 'nombre' => 'Hidalgo'],
        'JC' => ['clave' => '14', 'nombre' => 'Jalisco'],
        'MC' => ['clave' => '15', 'nombre' => 'Estado de México'],
        'MN' => ['clave' => '16', 'nombre' => 'Michoacán'],
        'MS' => ['clave' => '17', 'nombre' => 'Morelos'],
        'NT' => ['clave' => '18', 'nombre' => 'Nayarit'],
        'NL' => ['clave' => '19', 'nombre' => 'Nuevo León'],
        'OC' => ['clave' => '20', 'nombre' => 'Oaxaca'],
        'PL' => ['clave' => '21', 'nombre' => 'Puebla'],
        'QT' => ['clave' => '22', 'nombre' => 'Querétaro'],
        'QR' => ['clave' => '23', 'nombre' => 'Quintana Roo'],
        'SP' => ['clave' => '24', 'nombre' => 'San Luis Potosí'],
        'SL' => ['clave' => '25', 'nombre' => 'Sinaloa'],
        'SR' => ['clave' => '26', 'nombre' => 'Sonora'],
        'TC' => ['clave' => '27', 'nombre' => 'Tabasco'],
        'TS' => ['clave' => '28', 'nombre' => 'Tamaulipas'],
        'TL' => ['clave' => '29', 'nombre' => 'Tlaxcala'],
        'VZ' => ['clave' => '30', 'nombre' => 'Veracruz'],
        'YN' => ['clave' => '31', 'nombre' => 'Yucatán'],
        'ZS' => ['clave' => '32', 'nombre' => 'Zacatecas'],
    ];

    public const EXTRANJERO = 'NE';

    /** Los RFC genéricos del SAT: público en general y residente en el extranjero. */
    public const RFC_GENERICOS = ['XAXX010101000', 'XEXX010101000'];

    /** 37 símbolos: el hueco entre la N y la O existe aunque una CURP nunca lleve Ñ. */
    private const CURP_DICCIONARIO = '0123456789ABCDEFGHIJKLMNÑOPQRSTUVWXYZ';

    /** 39 símbolos: & vale 24, el espacio 37 y la Ñ 38. */
    private const RFC_DICCIONARIO = '0123456789ABCDEFGHIJKLMN&OPQRSTUVWXYZ Ñ';

    public const CURP_INCONVENIENTES = 'BACA BAKA BUEI BUEY CACA CACO CAGA CAGO CAKA CAKO COGE COGI COJA COJE COJI COJO COLA CULO '
        .'FALO FETO GETA GUEI GUEY JETA JOTO KACA KACO KAGA KAGO KAKA KAKO KOGE KOGI KOJA KOJE KOJI KOJO KOLA KULO LILO LOCA '
        .'LOCO LOKA LOKO MAME MAMO MEAR MEAS MEON MIAR MION MOCO MOKO MULA MULO NACA NACO PEDA PEDO PENE PIPI PITO POPO PUTA '
        .'PUTO QULO RATA ROBA ROBE ROBO RUIN SENO TETA VACA VAGA VAGO VAKA VUEI VUEY WUEI WUEY';

    public const RFC_INCONVENIENTES = 'BUEI BUEY CACA CACO CAGA CAGO CAKA CAKO COGE COJA COJE COJI COJO CULO FETO GUEY JOTO '
        .'KACA KACO KAGA KAGO KAKA KOGE KOJO KULO MAME MAMO MEAR MEAS MEON MION MOCO MULA PEDA PEDO PENE PUTA PUTO QULO RATA RUIN';

    /** Mayúsculas y solo letras, dígitos, Ñ y &: «gode 561231-gr8» queda «GODE561231GR8». */
    public static function normalizar(string $valor): string
    {
        return (string) preg_replace('/[^A-Z0-9Ñ&]/u', '', mb_strtoupper($valor));
    }

    /**
     * @return array{valor: string, motivo: ?string, digito: bool, aviso: ?string,
     *               nacimiento: ?string, sexo: ?string, entidad: ?string}
     */
    public static function curp(string $valor): array
    {
        $v = self::normalizar($valor);
        $resultado = ['valor' => $v, 'motivo' => null, 'digito' => false, 'aviso' => null, 'nacimiento' => null, 'sexo' => null, 'entidad' => null];
        $entidades = implode('|', [...array_keys(self::ESTADOS), self::EXTRANJERO]);

        if (mb_strlen($v) !== 18) {
            return ['motivo' => 'longitud'] + $resultado;
        }
        if (! preg_match('/^[A-Z][AEIOUX][A-Z]{2}\d{6}[HMX]('.$entidades.')[B-DF-HJ-NP-TV-Z]{3}[A-Z\d]\d$/', $v)) {
            return ['motivo' => 'formato'] + $resultado;
        }

        // El siglo sale de la posición 17: dígito = 19xx, letra = 20xx.
        $anio = (ctype_digit($v[16]) ? 1900 : 2000) + (int) substr($v, 4, 2);
        if (! checkdate((int) substr($v, 6, 2), (int) substr($v, 8, 2), $anio)) {
            return ['motivo' => 'fecha'] + $resultado;
        }

        return [
            'digito' => self::digitoCurp(substr($v, 0, 17)) === $v[17],
            'aviso' => self::inconveniente(substr($v, 0, 4), self::CURP_INCONVENIENTES),
            'nacimiento' => $anio.'-'.substr($v, 6, 2).'-'.substr($v, 8, 2),
            'sexo' => $v[10],
            'entidad' => substr($v, 11, 2),
        ] + $resultado;
    }

    /**
     * El RFC no dice el siglo: `fecha` es AAMMDD, y el 29 de febrero vale si
     * el año de dos cifras es múltiplo de 4.
     *
     * @return array{valor: string, motivo: ?string, digito: bool, aviso: ?string,
     *               tipo: ?string, fecha: ?string}
     */
    public static function rfc(string $valor): array
    {
        $v = self::normalizar($valor);
        $resultado = ['valor' => $v, 'motivo' => null, 'digito' => false, 'aviso' => null, 'tipo' => null, 'fecha' => null];

        if (in_array($v, self::RFC_GENERICOS, true)) {
            return ['digito' => true, 'tipo' => 'generico'] + $resultado;
        }
        if (! preg_match('/^([A-ZÑ&]{3,4})(\d{2})(\d{2})(\d{2})[A-Z\d]{2}[A\d]$/u', $v, $partes)) {
            return ['motivo' => 'formato'] + $resultado;
        }
        if (! checkdate((int) $partes[3], (int) $partes[4], 2000 + (int) $partes[2])) {
            return ['motivo' => 'fecha'] + $resultado;
        }

        $fisica = mb_strlen($partes[1]) === 4;

        return [
            'digito' => self::digitoRfc(mb_substr($v, 0, -1)) === mb_substr($v, -1),
            'aviso' => $fisica ? self::inconveniente($partes[1], self::RFC_INCONVENIENTES) : null,
            'tipo' => $fisica ? 'fisica' : 'moral',
            'fecha' => $partes[2].$partes[3].$partes[4],
        ] + $resultado;
    }

    /**
     * Once dígitos: subdelegación (2), año de alta (2), año de nacimiento (2),
     * consecutivo (4) y verificador de Luhn (1). Siempre como cadena: hay
     * ceros a la izquierda.
     *
     * @return array{valor: string, motivo: ?string, digito: bool, nacimiento: ?string}
     */
    public static function nss(string $valor): array
    {
        $v = (string) preg_replace('/\D/', '', $valor);

        if (strlen($v) !== 11) {
            return ['valor' => $v, 'motivo' => 'longitud', 'digito' => false, 'nacimiento' => null];
        }

        $suma = 0;
        foreach (str_split(strrev($v)) as $i => $n) {
            $doble = (int) $n * ($i % 2 + 1);
            $suma += $doble > 9 ? $doble - 9 : $doble;
        }

        return ['valor' => $v, 'motivo' => null, 'digito' => $suma % 10 === 0, 'nacimiento' => substr($v, 4, 2)];
    }

    /** Una fecha de nacimiento como la entrega la aplicación, o null si no se entiende. */
    public static function fecha(DateTimeInterface|string|null $fecha): ?DateTimeInterface
    {
        if ($fecha instanceof DateTimeInterface) {
            return $fecha;
        }
        if ($fecha === null || trim($fecha) === '') {
            return null;
        }

        return DateTimeImmutable::createFromFormat('!Y-m-d', substr(trim($fecha), 0, 10)) ?: null;
    }

    private static function digitoCurp(string $curp17): string
    {
        $indice = array_flip(mb_str_split(self::CURP_DICCIONARIO));
        $suma = 0;
        foreach (str_split($curp17) as $i => $c) {
            $suma += $indice[$c] * (18 - $i);
        }

        return (string) ((10 - $suma % 10) % 10);
    }

    /** La moral tiene 11 caracteres antes del dígito: lleva un espacio delante. */
    private static function digitoRfc(string $sinDigito): string
    {
        $diccionario = mb_str_split(self::RFC_DICCIONARIO);
        $indice = array_flip($diccionario);
        $suma = 0;
        foreach (mb_str_split(str_repeat(' ', 12 - mb_strlen($sinDigito)).$sinDigito) as $i => $c) {
            $suma += $indice[$c] * (13 - $i);
        }

        return $diccionario[(11 - $suma % 11) % 11];
    }

    private static function inconveniente(string $letras, string $lista): ?string
    {
        return in_array($letras, explode(' ', $lista), true) ? 'inconveniente' : null;
    }
}
