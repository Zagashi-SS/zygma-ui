## zygma-ui

Componentes Blade nativos del proyecto, con prefijo `x-zygma-`. Sustituyen a
TallStackUI pieza a pieza: los dos prefijos conviven, así que `x-ts-` sigue
funcionando donde todavía no hay reemplazo.

Cuando exista un `x-zygma-` para lo que necesitas, úsalo antes que su
equivalente de TallStackUI.

@verbatim
<code-snippet name="Componentes disponibles" lang="blade">
<x-zygma-input />, <x-zygma-number />, <x-zygma-phone />, <x-zygma-curp />, <x-zygma-rfc />, <x-zygma-nss />, <x-zygma-address />, <x-zygma-country />, <x-zygma-color />, <x-zygma-file />, <x-zygma-photo />, <x-zygma-date />, <x-zygma-date-filter />, <x-zygma-day-picker /> y <x-zygma-calendar />   Campo de texto con su rótulo, su error y su pista, con `icon` a la izquierda y con `rows` un área (con `cell`, la de una celda de captura), y con `type="password"` la contraseña que se ve, se genera (`generate`) y se copia (`copy`); un número entero, decimal (`kind="decimal"`) o porcentaje (`kind="percent"`) que viaja como número; un teléfono con su lada que viaja como `+525512345678`; la CURP, el RFC (`type="fisica"` o `"moral"`) y el NSS en mayúsculas y sin espacios, con el veredicto de `Rules\Curp`, `Rules\Rfc` y `Rules\Nss` y cruces con `birth-from` y `curp-from`; un domicilio de México que parte del código postal (`lookup-using`, con `Concerns\BuscaCodigoPostal` y la fuente enlazada a `Contracts\CodigosPostales`), con búsqueda de dirección (`suggest-using`, `place-using`) y un mapa de Google cuyo pin y domicilio se mueven juntos (`map-key`, `geocode-using`, `reverse-using`), que viaja como arreglo y se valida con `Rules\Domicilio::reglas()`; un país que viaja en ISO, con Latinoamérica primero; un color en hexadecimal, con el selector del sistema y sugeridos (`strict`, solo esos); un documento que se sube con Livewire (`WithFileUploads`) soltándolo en su caja, con avance, error y ver, reemplazar y quitar (`accept`, `max` en KB, y el guardado por `url`, `filename`, `filesize` y `remove`); la foto de perfil o la de una tarjeta, que se encuadra en un editor y sube ya recortada (`shape`, `output`, `format`, `url`, `record`, `icon`, `remove`); la fecha de un formulario en ISO, en vez de `type="date"`, que se teclea o se elige en el mes; el filtro de fecha como chip, con el rango `from`/`to` en `wire:model`; un solo día con ‹ ›, en ISO; y el calendario en línea, un día o con `range` un rango, en vez del del navegador, y con `cell` el editor de la fecha de una celda de captura
<x-zygma-select />, <x-zygma-fold />, <x-zygma-autocomplete /> y <x-zygma-combobox />   Elegir de un catálogo, con búsqueda (en el servidor con search-using) y teclado: el primero en un panel que flota, el segundo abriéndose dentro del padre; un campo de texto que sugiere, donde lo que se guarda es el texto y no un id (`strict` para solo lo de la lista); y uno cuyo campo es el buscador y guarda el `value`, el editor de una celda de captura con `cell`
<x-zygma-avatar /> y <x-zygma-product-icon />   La cara de alguien: retrato, logotipo, icono o la inicial del nombre; y la de un producto financiero: una tarjeta en miniatura en el color de su institución, con la red de pago en el slot `badge`; el ahorro, sin chip ni red, con una alcancía
<x-zygma-roster />      Elegir de una lista con cara: retrato, nombre y la línea que lo sitúa
<x-zygma-dialog />, <x-zygma-delete />, <x-zygma-institution-request />, <x-zygma-institution-notices />, <x-zygma-slide />, <x-zygma-inspector />, <x-zygma-rail />, <x-zygma-toast />, <x-zygma-dialogs />, <x-zygma-tooltips /> y <x-zygma-tooltip />   Interrumpir para pedir algo, centrado o a un costado con telón (`sweep`, una luz que se abre desde el centro del borde al aparecer); la confirmación de eliminar, con el desenlace en el tono (`outcome`), el registro con su forma (`shape`), sus viñetas y la palabra que habilita el botón; «¿No encuentras tu banco?», que pide una institución en un arreglo de `wire:model` y ofrece la del catálogo que coincida (`match`); lo que se resolvió de esas solicitudes, al iniciar sesión, a quien las pidió (`items`, `answer-action`) o a la administración (`requests`, `review-action`); el detalle de lo elegido en una columna que empuja, sin interrumpir; la barra de filtros a la izquierda (las dos columnas se ensanchan con `resizable`); y el aviso que confirma sin interrumpir, una vez en el layout: se lanza con el trait `Toasts` (`$this->toast()->success('…')->send()`, con `flash()` si hay redirect) o con el evento `zygma-toast`, y sus recientes los abre `<x-zygma-toast-trigger />` en la barra; su gemelo para pedir una respuesta, también una vez en el layout, con el trait `Dialogs` y la API de TallStackUI (`$this->dialog()->question('…')->confirm('Eliminar', 'delete', $id)->cancel('Cancelar')->send()`), que pinta el texto sin marcado; y `<x-zygma-palette index="…" />`, la búsqueda de Ctrl K, también una vez en el layout, que abre `<x-zygma-palette-trigger />` (con `text` busca en el servidor y con `ask` pregunta a la IA); y la burbuja de `data-tooltip="…"`, también una vez en el layout, que se abre con el puntero, el foco o, en el «?» de `<x-zygma-tooltip text="…" />`, un toque
<x-zygma-nav /> y <x-zygma-tree />   Barra de navegación horizontal con paneles y píldora; y un árbol de carpetas y enlaces, en dos dibujos
<x-zygma-btn />         Botón: variantes primary, secondary (cristal y borde, la acción que acompaña en un pie), danger, ghost, y success, info y warning para una acción que significa algo, icono por slot, `pill` de radio completo
<x-zygma-card /> y <x-zygma-pass />   Las dos piezas de geometría ISO ID-1: la tarjeta bancaria y el pase, en diez estilos
<x-zygma-card.back /> y <x-zygma-pass.back />   Sus reversos: la banda, y la marca
<x-zygma-scene />, <x-zygma-exploded /> y <x-zygma-orbit />   Escenario 3D en CSS: anverso, reverso, canto y giro; el despiece de una tarjeta o un pase en sus capas, girado en diagonal; y un sistema solar: el slot de sol y planetas (`items`) en anillos inclinados
<x-zygma-flow />        Visor de flujos: el grafo se escribe en PHP y sale colocado
<x-zygma-tile /> y <x-zygma-badge />   Distintivo de tono en una caja teñida con relieve y movimiento; y la insignia junto a un dato: categórica, estado o excepcional
<x-zygma-panel /> y <x-zygma-timeline />   Panel de contenido: marco, cabecera y pie opcionales; y la historia de algo: quién hizo qué y cuándo, en un riel
<x-zygma-stat />, <x-zygma-progress />, <x-zygma-hint />, <x-zygma-callout />, <x-zygma-code /> y <x-zygma-kbd />   Un dato con su nombre, rótulo, valor y nota; el avance hacia un tope, en barra o con `circle` en anillo, de 0 a 100 y con `tone`; una pista de una línea; un aviso en tarjeta delgada; un bloque de código con su lenguaje y su color; y la tecla de una pista de teclado (`size="xs"` en una línea `text-xs`)
<x-zygma-group /> y <x-zygma-selection />   Une botones, campos y contadores en una sola pieza; la barra de lo seleccionado en una tabla («8 seleccionados», sus acciones y `clear`)
<x-zygma-checkbox />, <x-zygma-switch />, <x-zygma-choice /> y <x-zygma-segmented />   Sí o no, o varias de una lista sobre un array (en `x-zygma-checkbox.group`, que pinta el error), con `indeterminate` para el «algunos» de una tabla y `cell` para la de una celda de captura; el interruptor de un estado que se aplica al pulsar o de un formulario con `wire:model` (`checked`, `on`/`off`, `color`, `locked` con su motivo, `cell`, y `x-zygma-switch.option`, la opción con su fila teñida); la tarjeta de una opción con azulejo, pista y palomita, un sí o no sobre un checkbox o, con `value`, una de un grupo, con `tone` y `locked`; y elegir uno de unos pocos, todos a la vista, sobre radios nativos
<x-zygma-matrix /> y <x-zygma-reveal />   Malla de puntos que dibuja una silueta, con una onda: la marca de fondo; y una onda de luz que descubre una forma al pasar
<x-zygma-empty />, <x-zygma-sheet /> y <x-zygma-iso.edit />   El dibujo de una lista vacía, con `cause` nothing (aún no hay nada) o filter (el filtro no encontró nada), texto y salidas en el slot; la ilustración de cabecera de una importación, con `color` y `logo`; y las figuras de las herramientas de una tabla —edit, capture, import, export—, con `logo` y su hoja importada desde la app
</code-snippet>
@endverbatim

Tres cosas que valen para todos y que no se ven leyendo el componente:

- **El paquete no trae paleta.** Sus clases leen los tokens `--ui-*` de la
  aplicación. No añadas colores propios a un componente ni definas tokens
  dentro del paquete.
- **Cada componente inyecta su CSS con `@@once` y su JS con `@@assets`**. No
  hay nada que importar en Vite ni que publicar para que funcione.
- **Los props de cada uno están en su propio archivo**, en el bloque
  `@@props` de `vendor/zygma/ui/resources/views/components/`. Léelo
  ahí en vez de adivinarlos.

Para catálogos de opciones, contrato de tokens, geometría de las tarjetas y
las trampas conocidas, usa la skill `zygma-ui-components`.
