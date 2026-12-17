# zygma-ui

Componentes de interfaz nativos de Zygma. Sustituyen a TallStackUI.

## Por qué existe

TallStackUI resuelve bien el arranque, pero deja la interfaz atada a un paquete
de terceros: su ritmo de versiones, sus decisiones de diseño y su forma de
personalizar. Este paquete recupera esa capa. La migración es pieza a pieza y
sin día de corte, porque los prefijos no chocan — `x-ts-` sigue funcionando
mientras `x-zygma-` va ocupando su sitio.

## Instalación

```bash
composer require zygma/ui
```

Pide PHP 8.5, Laravel 13 y Livewire 4. El proveedor se registra solo y no hay
nada que importar en Vite. Hacen falta dos cosas más, y las dos fallan sin
avisar:

**El escaneo de Tailwind**, en `resources/css/app.css`:

```css
@source '../../vendor/zygma/ui/resources/views/**/*.blade.php';
```

Sin esa línea las utilidades que usan los componentes no se generan y todo
sale sin estilo. Al subir de versión, recompila el CSS de la aplicación: las
clases de un componente nuevo no están en el CSS que ya estaba compilado.

**El tema.** Ningún componente trae paleta: leen los tokens `--ui-*` y los
nombres de color de Tailwind de la aplicación. Está en «Lo que el paquete le
pide al tema», más abajo.

## Convención

Un componente es una vista anónima en `resources/views/components/`, nombrada
con el prefijo:

```
resources/views/components/zygma-tarjeta.blade.php   →   <x-zygma-tarjeta>
```

El prefijo va en el nombre del archivo y no en un namespace de Blade a
propósito: `<x-zygma-ui::tarjeta>` obligaría a escribir el namespace en cada
uso y haría más ruidosa la migración desde `<x-ts-...>`.

## Componentes

| Componente           | Qué es                                                                                                     |
| -------------------- | ---------------------------------------------------------------------------------------------------------- |
| `<x-zygma-card>`      | Tarjeta bancaria: color de marca, logo, chip, número, titular y acabado (`finish`)                         |
| `<x-zygma-pass>`      | Pase de miembro o de evento en diez estilos (access, specimen, aurora, ledger, forge, mirror, press, noir, lanyard, club) |
| `<x-zygma-card.back>` | Reverso de la bancaria: banda magnética y quién la emite                                                   |
| `<x-zygma-pass.back>` | Reverso del pase: la marca al centro sobre el mismo material                                               |
| `<x-zygma-scene>`     | Escenario 3D en CSS: anverso, reverso, canto con grosor, giro y reflejo                                    |
| `<x-zygma-input>`     | Campo de texto con su rótulo, su error y su pista; con `rows` un área, con `money` guarda centavos, con `size="sm"` mide 32 px; la contraseña, con `generate` y `copy`, se genera y se copia |
| `<x-zygma-number>`    | Un número ya decidido: entero, decimal o porcentaje. Enseña «1,250.5» y por `wire:model` viaja el número, o null |
| `<x-zygma-phone>`     | Un teléfono con su lada: bandera y código al principio y la máscara de su país, de cualquier país. Viaja como `+525512345678` y se valida con `Rules\Telefono` |
| `<x-zygma-curp>`, `<x-zygma-rfc>`, `<x-zygma-nss>` | Las claves de México: en mayúsculas y sin espacios, con contador, la pista que descifra la CURP y el mismo veredicto que `Rules\Curp`, `Rules\Rfc` y `Rules\Nss` (forma, fecha y dígito verificador) |
| `<x-zygma-address>`   | Un domicilio de México que parte del código postal: llena estado y municipio, ofrece las colonias del CP, con `suggest-using` busca la dirección y con `map-key` pone un mapa de Google con el pin en los dos sentidos (`geocode-using`, `reverse-using`). Viaja como arreglo y se valida con `Rules\Domicilio::reglas()`; la fuente de CP la enlaza la aplicación (`Contracts\CodigosPostales`) |
| `<x-zygma-country>`   | Elegir un país entre los 249 de ISO, con su bandera, búsqueda y Latinoamérica primero. Viaja el código: `MX` |
| `<x-zygma-file>`      | Un documento que se sube con Livewire: la caja donde se hace clic o se suelta, su avance con cancelar, el error con reintentar y, ya subido, verlo, reemplazarlo y quitarlo con confirmación. El guardado llega por `url`, `filename` y `filesize` |
| `<x-zygma-photo>`     | La foto de perfil: la cara con «Cambiar foto» y «Quitar», y un editor para encuadrarla —mover, acercar, girar—. Sube el recorte ya de su tamaño; redonda, cuadrada o en proporción de tarjeta con `shape` |
| `<x-zygma-date>`      | La fecha de un formulario, en vez de `type="date"`: se teclea por secciones o se elige en el mes, con su rótulo, su error y su pista. El día en ISO viaja por `wire:model` |
| `<x-zygma-date-filter>` | Filtro de fecha como chip: campo, operador y valor, con atajos por prop. El rango `from`/`to` en ISO viaja por `wire:model` |
| `<x-zygma-day-picker>` | Un solo día en una pieza: ‹ día ›, corto o largo y de ancho fijo, con `min`/`max` y un panel con Hoy, Ayer y otro día. El día en ISO viaja por `wire:model` |
| `<x-zygma-select>`    | Desplegable: uno o varios de un catálogo, con búsqueda, grupos, teclado y una acción al pie; con `size="sm"` mide 32 px                |
| `<x-zygma-fold>`      | El mismo catálogo sin flotar: la lista se abre dentro del padre, con alto fijo por `rows`                  |
| `<x-zygma-avatar>`    | La cara de alguien: retrato, logotipo, icono o la inicial. Redonda para personas, cuadrada para marcas       |
| `<x-zygma-product-icon>` | La cara de un producto financiero: una tarjeta en miniatura en el color de su institución, la red de pago en `badge` y el ahorro con una alcancía |
| `<x-zygma-roster>`    | Elegir de una lista con cara: retrato, nombre y la línea que lo sitúa. Radios nativos, con búsqueda y grupos |
| `<x-zygma-dialog>`    | Diálogo modal: telón difuminado, distintivo por tono y pie de acciones; con `sweep`, una luz que nace al centro del borde y se abre hacia los lados al abrirse |
| `<x-zygma-delete>`    | La confirmación de eliminar: el desenlace en el tono (para siempre o a la papelera), el registro con su forma, las viñetas y la palabra que habilita el botón |
| `<x-zygma-institution-request>` | «¿No encuentras tu banco?»: pedir una institución que no está en el catálogo, con nombre, sitio y tipo. La aplicación busca mientras se escribe y la que encuentra sale en un pase con su marca (`match`); viaja en un arreglo con un `wire:model` por clave |
| `<x-zygma-institution-notices>` | Lo que la administración resolvió de esas solicitudes, en el diálogo de inicio de sesión. Quien pidió recorre sus avisos de uno en uno y responde «Sí, es este» o «Entendido» (`items`, `answer-action`); la administración ve cuántas hay por revisar y a qué banco se parece cada una (`requests`, `review-action`) |
| `<x-zygma-slide>`     | Panel lateral: el diálogo anclado a un costado y a todo el alto, con el cuerpo desplazable por dentro; con `flush`, a sangre, para las secciones del inspector |
| `<x-zygma-toast>`     | El aviso que confirma sin interrumpir: una pila arriba a la derecha, lanzada con el trait `Toasts` o con el evento `zygma-toast`, y sus recientes, que abre `<x-zygma-toast-trigger>` en la barra |
| `<x-zygma-dialogs>`   | El diálogo que pide una respuesta, una vez en el layout: se lanza con el trait `Dialogs`, con la API del de TallStackUI, y pinta el texto sin marcado |
| `<x-zygma-tooltips>` y `<x-zygma-tooltip>` | La burbuja de `data-tooltip`, una vez en el layout: con el puntero, el foco del teclado y Escape, y nombre o descripción para el lector; y el «?» junto a un rótulo, que un toque deja abierto |
| `<x-zygma-palette>`   | La búsqueda de Ctrl K, una vez en el layout: índice en el navegador, texto en el servidor y respuesta de IA con fuentes. La abre `<x-zygma-palette-trigger>` |
| `<x-zygma-btn>`       | Botón con relieve: primary, secondary, danger y ghost, más success, info y warning para una acción que significa algo; icono por slot y estado de carga |
| `<x-zygma-flow>`      | Visor de flujos: dos listas de PHP —nodos y aristas— y el diagrama sale colocado, con pan y zoom           |
| `<x-zygma-tile>`      | Distintivo de tono: icono centrado en una caja teñida por lo que significa, con halo y latido opcionales   |
| `<x-zygma-badge>`     | Insignia junto a un dato: categórica, estado con punto o excepcional con fondo, e icono en lugar del punto |
| `<x-zygma-switch>`    | Interruptor de un estado que se aplica al pulsar, o de un formulario con `wire:model`: riel y perilla con degradado, un rótulo por estado, `color` (ámbar, morado, cyan), `locked` con su motivo y `cell`, la celda entera de una hoja como botón de encendido |
| `<x-zygma-choice>`    | La tarjeta de una opción: glifo en azulejo, título, pista y palomita, con el tinte del tono. Un sí o no sobre un checkbox o, con `value`, una de un grupo sobre un radio; `locked` con su motivo |
| `<x-zygma-panel>`     | Panel de contenido: marco, con cabecera y pie opcionales. Sin relleno por defecto                          |
| `<x-zygma-stat>`      | Un dato con su nombre: rótulo en versalitas, valor y nota opcional, con tono semántico                     |
| `<x-zygma-progress>`  | El avance hacia un tope, de 0 a 100: barra en `xs`, `sm` y `md`, o anillo con la cifra al centro con `circle`; `tone` cuando la cifra significa algo |
| `<x-zygma-timeline>`  | La historia de algo: riel vertical con un icono por entrada, quién hizo qué y cuándo, y una tarjeta de detalle opcional |
| `<x-zygma-inspector>` | El detalle de lo elegido en una columna que empuja la lista; con `resizable` su borde se arrastra y con `persist` guarda el ancho |
| `<x-zygma-rail>`      | La barra de la izquierda de una pantalla con lista y detalle; las secciones por slot, y `resizable` como el inspector |
| `<x-zygma-switch.option>` | La opción de un formulario con su interruptor: título, pista e icono, la fila teñida de su color con un degradado que se desvanece y un slot que sale al encenderla |
| `<x-zygma-rail.section>` y `<x-zygma-rail.option>` | Las secciones del riel: un encabezado con icono y sus opciones con cuenta, puesta y vacía, con su propia hoja |
| `<x-zygma-hint>`      | Una pista de una línea: icono a la izquierda, lo importante en negrita y el resto atenuado                 |
| `<x-zygma-code>`      | Un bloque de código con su lenguaje, botón de copiar y color puesto en el servidor                         |
| `<x-zygma-callout>`   | Un aviso en tarjeta delgada, en cinco tonos; desde markdown con `> [!TIP]`                                 |
| `<x-zygma-group>`     | Une botones, campos y contadores en una sola pieza: un marco y un filete entre cada dos                    |
| `<x-zygma-selection>` | La barra de lo seleccionado en una tabla: «8 seleccionados», sus acciones en un grupo y la equis           |
| `<x-zygma-iso.edit>`, `.capture`, `.import`, `.export` | Figuras isométricas de las herramientas de una tabla, con `logo`; su hoja se importa |
| `<x-zygma-segmented>` | Elegir uno: pista con ficha, o píldoras que envuelven. Radios nativos, sin JavaScript                      |
| `<x-zygma-matrix>`    | Malla de puntos que dibuja una silueta y la recorre una onda. La marca como fondo, no un patrón          |
| `<x-zygma-reveal>`    | Una onda de luz que descubre una forma al pasar y no deja nada detrás                                    |

La tarjeta y el pase comparten la geometría física ISO/IEC 7810 ID-1 y escalan
con el contenedor (`cqw`). Los materiales metal y cromo del pase son shaders
WebGL que el componente inyecta una sola vez por página, con fallback en CSS;
el QR lo genera `bacon/bacon-qr-code` si está instalado.

El flujo empaqueta una librería de terceros: dagre —17 KB comprimidos— vive en
`resources/js/dagre.min.js` y se sirve inline con el resto, una vez por página
y sólo en las que pintan un flujo. Se actualiza copiando el `dist` de npm
encima; no se lee ni se toca. A cambio, la regla que cumplen todos los demás
sigue en pie: instalar el paquete no obliga a nadie a tocar su Vite.

Las banderas del selector de países y de la lada del teléfono son las de
[circle-flags](https://github.com/HatScripts/circle-flags) 2.8.3, de HatScripts,
con licencia MIT: las 249 de ISO 3166-1, 160 KB en `resources/flags`, con su
licencia al lado. Las sirve la ruta `zygma-ui.flag` del paquete, sin CDN y con
caché de un año. Los teléfonos dependen de
`giggsey/libphonenumber-for-php-lite` (Apache-2.0): de ahí salen las ladas, las
máscaras de cada país y la regla `Rules\Telefono`.

## Lo que el paquete le pide al tema

Ningún componente trae paleta propia. Un paquete que la trae pelea con el tema
de quien lo instala, así que estos toman el suyo prestado de la aplicación por
dos vías:

**Custom properties `--ui-*`**, que es de donde salen los degradados y los
realces que el CSS del paquete dibuja:

| Token                   | Para qué                                   |
| ----------------------- | ------------------------------------------ |
| `--ui-panel`            | El fondo del panel desplegado              |
| `--ui-panel-grad-amber` | El brillo de esquina del campo y del panel |
| `--ui-option-active`    | La fila bajo el puntero o bajo el teclado  |
| `--ui-primary-500`      | La opción elegida y los acentos            |
| `--ui-danger`           | El aviso de campo inválido                 |
| `--ui-canvas`           | El fondo del lienzo de un flujo            |
| `--ui-dot-grid`         | Los puntos de su rejilla                   |
| `--ui-line-strong`      | El trazo de una arista en reposo           |
| `--ui-info`             | La luz del borde de un nodo en curso       |
| `--ui-success`          | Lo que enciende una aprobación             |
| `--ui-shadow-sm`        | La sombra de un grupo                      |
| `--ui-content-subtle`   | El marco de un campo en reposo             |
| `--ui-content-muted`    | El color de un azulejo sin tono            |

Cada uno lleva un valor de respaldo al lado: si falta, el componente no se
rompe, pero deja de seguir al tema.

**Nombres de color de Tailwind** —`content`, `content-muted`, `content-subtle`,
`content-invert`, `line`, `panel`, `panel-alt`, `canvas`, `danger`, `warning`,
`info`, `success`, más la escala `primary-*`—, expuestos con `@theme inline`. Para que Tailwind genere sus
utilidades, la aplicación consumidora tiene que escanear las vistas del
paquete:

```css
@source '../../vendor/zygma/ui/resources/views/**/*.blade.php';
```

## Tipografía

El paquete no carga ni fija una fuente: hereda `--font-sans` y `--font-mono`
del tema de la aplicación, igual que hereda su paleta. El único CSS que nombra
una es `zygma-code.css`: pone `"Geist Mono"` después de `ui-monospace`, así que
donde el navegador entiende `ui-monospace` gana la monoespaciada del sistema, y
donde no, Geist Mono si la app la cargó.

En Zygma:

| Uso                                     | Fuente     | Peso              |
| --------------------------------------- | ---------- | ----------------- |
| Todo el texto de la interfaz            | Geist      | 400, 500, 600, 700 |
| Código y bloques monoespaciados         | Geist Mono | 400 a 700         |
| El logo y la frase *tus cuentas al día* | Roboto     | SemiBold (600)    |

- **Geist y Geist Mono** las define el tema de la app en `@theme inline`
  (`--font-sans: "Geist"`, `--font-mono: "Geist Mono"`), y los layouts las
  cargan desde `fonts.bunny.net`.
- **El sandbox** las sirve desde `public/fonts`, porque su CSP (`font-src
  'self'`) no deja cargar fuentes de otro dominio. Una app que instale el
  paquete con una CSP así tiene que hacer lo mismo.
- **Roboto SemiBold** es solo para la marca: el logotipo y la frase. Es una
  decisión tomada que todavía no se aplica; hoy ningún layout carga Roboto, y
  la frase sale con la fuente del sistema donde aparece, como en el estado de
  cuenta en PDF.

## Etiqueta de origen

En una vitrina cada componente se presenta con de dónde viene. Tres valores, y
el tercero es el que no tenía nombre en ningún sitio:

| Etiqueta                | Qué significa                                                                                              |
| ----------------------- | ---------------------------------------------------------------------------------------------------------- |
| `zygma`                  | Escrito aquí, sin equivalente en TallStackUI                                                               |
| `TallStackUI`           | El de TallStackUI, tal como viene                                                                          |
| `TallStackUI reescrito` | El de TallStackUI con su interior reescrito por CSS: la etiqueta dice «ts» pero lo que se pinta es nuestro |

## Para agentes

El paquete lleva su propia documentación para agentes, y Boost la recoge sola
al instalarlo — no hay que copiarla a la aplicación:

| Archivo | Cuándo se carga |
| --- | --- |
| `resources/boost/guidelines/core.blade.php` | Siempre. El roster, el contrato de no traer paleta y un puntero a la skill |
| `resources/boost/skills/zygma-ui-components/SKILL.md` | A demanda, cuando la tarea toca uno de estos componentes |

El reparto no es de estilo: el guideline se paga en cada turno del agente, así
que solo lleva lo que hay que saber siempre. El detalle —formas del catálogo,
tokens, geometría, trampas— vive en la skill, que se abre cuando hace falta.

**Los props no se documentan ahí.** La lista autoritativa es el bloque
`@props` de cada componente, que no se queda viejo. Lo que la documentación
para agentes recoge es lo que ese bloque no dice.

`DocumentacionParaAgentesTest` la vigila: que el roster tenga todos los
componentes, que el guideline compile como Blade y no pase de 45 líneas, que
la skill declare sus disparadores, y que no consuma un token `--ui-*` sin
documentarlo.

### La hoja del botón se importa, no se inyecta

`<x-zygma-btn>` es el único componente cuyo CSS no viaja dentro. Se importa
desde el CSS de la aplicación:

```css
@import "../../vendor/zygma/ui/resources/css/zygma-btn.css";
```

El resto manda su hoja con `@assets`, que Livewire sube al `<head>` y conserva
entre renders (DUI-65). El botón se quedó importado de cuando las hojas iban
con `@once`: su `<style>` quedaba como segundo elemento raíz de un componente
Livewire y Livewire abortaba con «only supports one HTML element per
component».

El singleton `zygma-ui.btn-styles` sigue existiendo para quien sepa que su
botón nunca abre un componente.

Las figuras de `x-zygma-iso` tampoco la inyectan, por la otra mitad del mismo
problema: viven dentro de desplegables teletransportados y de paneles de
Livewire, y un `<style>` ahí rompe el árbol de Alpine al abrirse. Se importan
igual:

```css
@import "../../vendor/zygma/ui/resources/css/zygma-iso.css";
```

Y el cristal de `x-zygma-dialog` lo comparten todos los paneles flotantes
—select, autocompletar, combobox, chip de fecha, selector de día—, que también
viven teletransportados. Sin esta hoja se quedan con su fondo de panel:

```css
@import "../../vendor/zygma/ui/resources/css/zygma-dialog.css";
```

## Publicables

```bash
php artisan vendor:publish --tag=zygma-ui-css     # a resources/css/zygma-ui
php artisan vendor:publish --tag=zygma-ui-lang    # a lang/vendor/zygma-ui
```

## Pruebas

```bash
composer install
vendor/bin/phpunit
vendor/bin/pint
```

Sin base de datos: lo que se comprueba de un componente es el HTML que
renderiza.
