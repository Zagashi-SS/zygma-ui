<?php

declare(strict_types=1);

namespace Zygma\Ui\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumberType;
use libphonenumber\PhoneNumberUtil;

/**
 * La validación del teléfono que entrega `<x-zygma-phone>`: un número
 * internacional (E.164, «+525512345678») que libphonenumber reconoce como
 * válido para su país, no solo una cadena con la longitud correcta.
 *
 *     'telefono' => ['required', new Telefono],
 *     'whatsapp' => ['nullable', new Telefono(['MX', 'US'], celular: true)],
 *
 * Con `$paises`, solo números de esos países. Con `celular`, solo celulares:
 * un WhatsApp no llega a un fijo. Donde el plan de números no distingue —en
 * Estados Unidos un número puede ser de los dos—, se acepta.
 */
final readonly class Telefono implements ValidationRule
{
    /** @param list<string>|null $paises */
    public function __construct(
        private ?array $paises = null,
        private bool $celular = false,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $util = PhoneNumberUtil::getInstance();

        try {
            $numero = $util->parse(is_string($value) ? $value : '', null);
        } catch (NumberParseException) {
            $fail(__('zygma-ui::phone.invalid'));

            return;
        }

        if (! $util->isValidNumber($numero)) {
            $fail(__('zygma-ui::phone.invalid'));

            return;
        }

        if ($this->paises !== null && ! in_array($util->getRegionCodeForNumber($numero), array_map('strtoupper', $this->paises), true)) {
            $fail(__('zygma-ui::phone.country'));

            return;
        }

        if ($this->celular && ! in_array($util->getNumberType($numero), [PhoneNumberType::MOBILE, PhoneNumberType::FIXED_LINE_OR_MOBILE], true)) {
            $fail(__('zygma-ui::phone.mobile'));
        }
    }
}
