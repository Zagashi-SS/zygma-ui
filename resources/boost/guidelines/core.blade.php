## zygma-ui

Componentes Blade nativos del proyecto, con prefijo `x-zygma-`. Sustituyen a
TallStackUI pieza a pieza: los dos prefijos conviven, así que `x-ts-` sigue
funcionando donde todavía no hay reemplazo.

Cuando exista un `x-zygma-` para lo que necesitas, úsalo antes que su
equivalente de TallStackUI.

@verbatim
<code-snippet name="Componentes disponibles" lang="blade">
<x-zygma-input />       Campo de texto con su rótulo, su error y su pista; con `rows`, área
<x-zygma-select /> y <x-zygma-fold />   Elegir de un catálogo, con búsqueda y teclado: el primero en un panel que flota, el segundo abriéndose dentro del padre
<x-zygma-avatar />      La cara de alguien: retrato, logotipo, icono o la inicial del nombre
<x-zygma-roster />      Elegir de una lista con cara: retrato, nombre y la línea que lo sitúa
<x-zygma-dialog /> y <x-zygma-slide />   Interrumpir para pedir algo: el primero centrado con telón, el segundo anclado a un costado a todo el alto
<x-zygma-nav />         Barra de navegación horizontal con paneles y píldora
<x-zygma-btn />         Botón: variantes primary, danger y ghost, icono por slot
<x-zygma-card /> y <x-zygma-pass />   Las dos piezas de geometría ISO ID-1: la tarjeta bancaria y el pase, en ocho estilos
<x-zygma-card.back /> y <x-zygma-pass.back />   Sus reversos: la banda, y la marca
<x-zygma-scene />       Escenario 3D en CSS: anverso, reverso, canto y giro
<x-zygma-flow />        Visor de flujos: el grafo se escribe en PHP y sale colocado
<x-zygma-tile /> y <x-zygma-badge />   Distintivo de tono en una caja teñida con relieve y movimiento; y la insignia junto a un dato: categórica, estado o excepcional
<x-zygma-panel />       Panel de contenido: marco, cabecera y pie opcionales, y luz de cabecera
<x-zygma-stat />, <x-zygma-hint />, <x-zygma-callout /> y <x-zygma-code />   Un dato con su nombre, rótulo, valor y nota; una pista de una línea; un aviso en tarjeta delgada; y un bloque de código con su lenguaje y su color
<x-zygma-group />       Une botones, campos y contadores en una sola pieza
<x-zygma-segmented />   Elegir uno de unos pocos, todos a la vista, sobre radios nativos
<x-zygma-matrix />      Malla de puntos que dibuja una silueta, con una onda: la marca de fondo
<x-zygma-reveal />      Una onda de luz que descubre una forma al pasar, y no deja nada detrás
</code-snippet>
@endverbatim

Tres cosas que valen para todos y que no se ven leyendo el componente:

- **El paquete no trae paleta.** Sus clases leen los tokens `--ui-*` de la
  aplicación. No añadas colores propios a un componente ni definas tokens
  dentro del paquete.
- **Cada componente inyecta su CSS y su JS** con `@@once`. No hay nada que
  importar en Vite ni que publicar para que funcione.
- **Los props de cada uno están en su propio archivo**, en el bloque
  `@@props` de `vendor/zygma/ui/resources/views/components/`. Léelo
  ahí en vez de adivinarlos.

Para catálogos de opciones, contrato de tokens, geometría de las tarjetas y
las trampas conocidas, usa la skill `zygma-ui-components`.
