{{--
    Un teléfono, con su lada: la bandera y el código en un `<select>` al
    principio del campo, y el número con la máscara de su país —«55 1234
    5678» en México, «11 96123-4567» en Brasil—. Es el campo de texto en
    modo teléfono. Las ladas, las máscaras y el ejemplo del placeholder salen
    de libphonenumber, para cualquier país; un país puede tener varias
    máscaras —el fijo y el celular— y el campo toma la que corresponde a los
    dígitos tecleados.

    Lo que viaja por `wire:model` es el número internacional, E.164:
    «+525512345678», o '' si no hay número. Un valor que llega con su «+»
    elige la lada solo, y pegar «+57 300 123 4567» también.

    `countries` dice qué ladas ofrece y en qué orden, de cualquier país; sin
    él, las de `Paises::LADAS`. `country` es la de por defecto, o la primera.
    Para validar al guardar, la regla `Zygma\Ui\Rules\Telefono`.
--}}
@props([
    'countries' => null,
    'country' => 'MX',
])

<x-zygma-input :phone="\Zygma\Ui\Support\Paises::telefonos($countries)" :country="$country" {{ $attributes }} />
