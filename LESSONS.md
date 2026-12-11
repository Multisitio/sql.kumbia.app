# Lecciones de KumbiaSQL

- El CRUD experimental de SQLite y la nueva biblioteca son piezas distintas. No reescribir los cambios pendientes de public_html a web ni tocar su fichero de datos.
- Un adaptador no convierte automáticamente una biblioteca en compatible con todos los motores. Documentar solo los motores y operaciones realmente probados.
- Los valores de aplicación se enlazan mediante parámetros. Los nombres de tabla y columna no son valores: Se validan y escapan en el adaptador.

- El favicon conserva el simbolo y la composicion de los de KumbiaCSS y KumbiaJS; solo cambia el rotulo a SQL en naranja. No sustituir el simbolo por un cilindro de base de datos.

- La documentacion usa el mismo flex-direction: row que KumbiaJS; el marco pone las secciones en columna por defecto. Verificar que el aside y el contenido comparten fila en escritorio, no solo que se ven los enlaces. En movil comprobar apertura y cierre.

- Para cambios de identidad, cotejar capturas completas al mismo ancho. La cabecera usa las dimensiones intrinsecas del SVG (370 por 60) y la paleta nativa data-color="orange"; sin ese atributo desaparecen los acentos y el realce de la cabecera.

- Igualar el lienzo SVG no iguala las letras: Cotejar la altura visible del sufijo y el hueco con Kumbia en los tres logos. En la guia, el h1 coincide con la entrada activa del aside y la mano hacia abajo se reserva para un ejemplo o referencia justo debajo.

- Genera la referencia Markdown y el sitemap a partir de las guías existentes. El inicio rápido y el CRUD comparten el mismo modelo de SQLite en memoria; comprueba el ejemplo por separado sin tocar la descarga de la biblioteca.

- Mostrar los ejemplos con code[data-language], sin pre, con o sin acordeon. El ajuste de linea lo hace KumbiaCSS, sin scroll ni estilos duplicados.

- Separar Record (filas) de Schema (DDL). Probar con SQLite en memoria y un servidor MariaDB temporal, nunca contra una base compartida. Los tipos, operadores y cotejamientos de DDL son listas cerradas; no aceptar SQL arbitrario en sus definiciones.

- Elegir una conexión por modelo una vez. Los índices estáticos requieren un Schema de administración explícito y no usan la conexión normal como alternativa. row() no debe adivinar la columna por el tipo; col() proyecta un solo campo en SQL, o lee en memoria si ya existe la fila.

- El menu de referencia da un enlace a cada metodo publico de uso de la biblioteca. Generar los destinos desde los mismos identificadores del contenido y comprobar acceso directo en escritorio y movil.

- En la referencia de KumbiaSQL, cada metodo tiene una pagina propia con firma, parametros, retorno, notas y ejemplo. En el aside, la guia es el padre y cada metodo es un enlace hijo. Mantener los anclajes antiguos en las guias y no cambiar nombres publicos sin consultarlo con Lobo Blanco.

- El enlace directo a un metodo abre su acordeon y desplaza solo el aside; comprobar en movil que el menu muestra el metodo activo al abrirse.

- El aside solo enlaza metodos bajo cada familia; las guias mantienen su URL y sus anclajes, pero no duplican el menu.

- La cabecera de una familia es un enlace entero: tanto el icono como el nombre abren su pagina con la familia activa. No separar las dos zonas ni anidar enlaces dentro de summary.

- add() primero inserta y luego recarga. Un disparador de pruebas que reasigne la clave demuestra el fallo de recarga: verificar rollback propio y el punto de guardado dentro de una transacción del llamador, tanto en SQLite como en InnoDB. No ampliar la garantía a tablas no transaccionales ni a adaptadores externos.
