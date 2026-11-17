@props([
    'text' => null,
    // `xs` es la de una línea de pistas en `text-xs`: 22 px de alto. Sin él,
    // `sm`. Son las medidas de TallStackUI, para cambiar una por otra.
    'size' => 'sm',
])
{{--
    La tecla de una pista de teclado: «[Enter] guarda y baja». Un <kbd> en
    línea con borde, el fondo alterno del panel y la letra de la interfaz:
    `font-sans` a propósito, porque <kbd> trae la mono del navegador y del
    preflight de Tailwind.

    La etiqueta va en `text` o en el slot. Una combinación son varias teclas
    con el `+` como texto entre ellas. Un tooltip es un atributo más
    (`data-tooltip`).

    Nada antes ni después del <kbd>: un salto de línea se pinta como espacio,
    y «[rueda], trackpad» salía «rueda ,». Por eso el comentario va pegado a
    la etiqueta y el archivo no termina en salto de línea.
--}}<kbd {{ $attributes->class([
    'inline-flex items-center justify-center rounded-md border border-line-strong bg-panel-alt font-sans font-medium text-content-muted',
    $size === 'xs' ? 'min-w-5 px-1 py-0.5 text-xs' : 'min-w-6 px-1.5 py-0.5 text-sm',
]) }}>{{ $text ?? $slot }}</kbd>