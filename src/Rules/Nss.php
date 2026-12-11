<?php

declare(strict_types=1);

namespace Zygma\Ui\Rules;

use Closure;
use DateTimeInterface;
use Zygma\Ui\Support\Mx;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * El número de seguro social que entrega `<x-zygma-nss>`: 11 dígitos con el
 * verificador de Luhn correcto.
 *
 *     'nss' => ['nullable', new Nss],
 *     'nss' => ['nullable', new Nss(nacimiento: $this->fecha_nacimiento)],
 *
 * Con `nacimiento`, los dígitos 5 y 6 tienen que ser el año de nacimiento.
 */
final readonly class Nss implements ValidationRule
{
    public function __construct(
        private DateTimeInterface|string|null $nacimiento = null,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $nss = Mx::nss(is_string($value) ? $value : '');

        if ($nss['motivo'] !== null) {
            $fail(__('zygma-ui::mx.nss.'.$nss['motivo']));

            return;
        }

        if (! $nss['digito']) {
            $fail(__('zygma-ui::mx.nss.digito'));

            return;
        }

        $nacimiento = Mx::fecha($this->nacimiento);
        if ($nacimiento && $nacimiento->format('y') !== $nss['nacimiento']) {
            $fail(__('zygma-ui::mx.nss.nacimiento'));
        }
    }
}
