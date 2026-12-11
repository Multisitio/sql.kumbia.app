# KumbiaSQL

Referencia de la biblioteca. PHP 8.1 o posterior.

Punto de entrada: [Empieza en 2 minutos](https://sql.kumbia.app/#empieza).

## Introducción
Un modelo representa una tabla y cada instancia una fila. Para definir o inspeccionar la estructura, usa la clase independiente [Schema](https://sql.kumbia.app/contents/esquema.html). Conecta cada modelo una sola vez con `connect()`. Después usa `add()`, `row()` y `where()` sin pasar la conexión en cada llamada.
[Descargar KumbiaSQL](https://sql.kumbia.app/kumbiasql.zip)

### Empieza en 2 minutos 
KumbiaSQL lee y guarda filas como objetos PHP. Para probarlo necesitas PHP 8.1 o posterior, Composer y PDO SQLite; no hace falta instalar un servidor de base de datos.

- Descarga y descomprime el ZIP. Desde la carpeta descomprimida, ejecuta `composer install`.
- Guarda este ejemplo como `docs/empieza.php` y ejecuta `php docs/empieza.php`.


```php
<?php

require dirname(__DIR__) . '/vendor/autoload.php';

use KumbiaSQL\PdoAdapter;
use KumbiaSQL\Record;

final class Partida extends Record
{
	protected const TABLE = 'partidas';
}

$pdo = new PDO('sqlite::memory:');
$pdo->exec("CREATE TABLE partidas (
	id INTEGER PRIMARY KEY,
	nombre TEXT NOT NULL,
	estado TEXT NOT NULL DEFAULT 'abierta'
)");
Partida::connect(new PdoAdapter($pdo));

echo Partida::add(['nombre' => 'Afueras'])->col('nombre'), PHP_EOL;
```
Verás `Afueras`. El ejemplo crea una tabla en memoria, guarda una partida y lee su nombre.
[Referencia en Markdown](https://sql.kumbia.app/reference.md)
Migración: Si usabas `create`, `find`, `get`, `update` o `delete`, sustitúyelos por `add`, `row`, `col`, `upd` o `del`. En vez de pasar el adaptador a cada llamada, usa `connect()` una vez por modelo.

### Primera consulta
Descomprime el ZIP, ejecuta `composer install` en esa carpeta y luego `php docs/example.php`. Necesitas PHP 8.1 o posterior y PDO SQLite. El ejemplo recorre el CRUD completo con una base en memoria.

```php
<?php

require dirname(__DIR__) . '/vendor/autoload.php';

use KumbiaSQL\PdoAdapter;
use KumbiaSQL\Record;

final class Partida extends Record
{
	protected const TABLE = 'partidas';
}

$pdo = new PDO('sqlite::memory:');
$pdo->exec("CREATE TABLE partidas (
	id INTEGER PRIMARY KEY,
	nombre TEXT NOT NULL,
	estado TEXT NOT NULL DEFAULT 'abierta'
)");
Partida::connect(new PdoAdapter($pdo));
```
Continúa con [Crear](https://sql.kumbia.app/contents/create.html) o consulta los [adaptadores](https://sql.kumbia.app/contents/adaptadores.html).

## Crear
`Partida::add($datos)` inserta una fila y devuelve el registro cargado, con su clave y los valores por defecto de la base.

```php
$partida = Partida::add(['nombre' => 'Afueras']);
$id = $partida->col('id');
echo $partida->col('estado'), PHP_EOL; // abierta
```
Los ejemplos continúan a partir de la [conexión de la guía](https://sql.kumbia.app/#primera-consulta). Si la tabla no genera una clave recuperable por el adaptador, pasa la clave primaria como entero o cadena.
Con `PdoAdapter` y almacenamiento transaccional, `add()` trata la inserción y la recarga como una unidad. Usa el autocommit normal y abre tus transacciones con `PDO::beginTransaction()`; un punto de guardado protege el resto de tu trabajo. Si se pierde la conexión al confirmar, comprueba si la fila quedó guardada antes de reintentar. Esto también es necesario con adaptadores de terceros, tablas no transaccionales o autocommit desactivado.

## Leer
`row(8)` busca por la clave primaria del modelo. `row(8, 'idu')` busca por una columna explícita. `row()` toma la primera fila de la consulta. Si no hay coincidencia, devuelve `null`. Sin un orden indicado, se toma primero la clave primaria más baja.

```php
$encontrada = Partida::row($id);
echo $encontrada->col('nombre'), PHP_EOL; // Afueras

$abiertas = Partida::where('estado', 'abierta');
$primera = $abiertas->orderBy('id')->row();
$pagina = $abiertas->orderBy('id')->limit(20, 0)->all();
```
`where` encadena filtros de igualdad con AND (`null` usa IS NULL). `orderBy` ordena y `limit(cantidad, desplazamiento)` pagina. Cada modificador devuelve una consulta nueva; `row` y `all` la ejecutan. Para leer todos los campos de un registro, usa `toArray()`.
`count()` cuenta todas las filas que cumplen los filtros sin cargar registros ni aplicar el límite o el desplazamiento de la página.

```php
$total = Partida::where('estado', 'cerrada')->count();
echo $total, PHP_EOL;
```
`col('nombre')` pide a la base solo esa columna de la primera fila. El mismo método aplicado a un registro que ya tienes lee el valor en memoria. Si no hay fila, la consulta devuelve `null`.

```php
$nombre = Partida::where('id', $id)->col('nombre');
echo $nombre, PHP_EOL; // Afueras
```

## Actualizar
`upd` cambia los campos indicados solo en la fila de la instancia. Vuelve a cargarla y no permite cambiar su clave primaria.

```php
$partida->upd(['estado' => 'cerrada']);
echo $partida->col('estado'), PHP_EOL; // cerrada
```

## Borrar
`del` elimina físicamente la fila por su clave primaria y devuelve si borró alguna. La instancia ya no se puede volver a modificar ni borrar.

```php
var_export($partida->del()); // true
echo PHP_EOL;
var_export(Partida::row($id)); // NULL
echo PHP_EOL;
```

## Tablas y campos
`Schema` administra la estructura de la conexión que tú le pasas. `Record` sigue ocupándose solo de las filas. El ejemplo usa SQLite en memoria y puedes ejecutarlo con `php docs/example-schema.php`.
### Tablas
`addTable` recibe el nombre, los campos y, si quieres, una clave primaria. Después, `table()` elige la tabla una vez para el resto de las operaciones. `tables` lista tablas; `renTable` renombra y `delTable` borra con sus datos.

```php
$schema = new Schema(new PdoAdapter(new PDO('sqlite::memory:')));
$schema->addTable('partidas', ['id' => 'integer', 'nombre' => 'text'], 'id');
print_r($schema->tables());
$mesas = $schema->table('partidas')->renTable('mesas');
```
### Campos
`cols` devuelve la descripción de los campos. Aceptamos `integer`, `string`, `text`, `float`, `boolean` y `blob`; la definición puede indicar longitud, si acepta nulos, valor por defecto, cotejamiento o una condición `CHECK` de comparación simple. El motor puede rechazar combinaciones que no admite.
`addCol()` añade un campo a la tabla; `delCol()` lo elimina junto con sus datos.

```php
$mesas->addCol('plazas', [
	'type' => 'integer', 'nullable' => false, 'default' => 4, 'check' => ['>=', 1],
]);
$mesas->renCol('plazas', 'aforo');
print_r($mesas->cols());
```
Para renombrar con SQLite o con un servidor que acepte `RENAME COLUMN`, usa `renCol`. En MariaDB 10.4 puedes usar `modCol`, pasando la definición completa. SQLite no emula cambios de tipo reconstruyendo tablas.
### Índices
`indexes` lista los índices; `addIndex` y `delIndex` los modifican. El argumento `unique` de `addIndex` indica si es único. Si no proporcionas un nombre, `addIndex` lo genera y lo devuelve para que puedas reutilizarlo.

```php
$indice = $mesas->addIndex(['nombre'], unique: true);
print_r($mesas->indexes());
$mesas->delIndex($indice);
```
Si ya existe el modelo, puedes usar `Partidas::addIndex(['idu'], unique: true)`. Configura primero `Partidas::admin($schema)` solo en la migración. No hay acceso alternativo a través de la conexión normal.
### Eliminar
Haz copia de seguridad antes de borrar estructura. Las operaciones de esquema deben ejecutarse con credenciales de administración, no con las de la aplicación.

```php
$mesas->delCol('aforo');
$mesas->delTable();
```

## Bases de datos
### SQLite
Abre o crea una base mediante el DSN de PDO: `sqlite::memory:` para memoria o `sqlite:/ruta/partidas.sqlite` para un archivo. `dbs()` enumera los esquemas de la conexión, incluidos los adjuntos. `Schema` no renombra ni borra archivos de SQLite.
### MariaDB / MySQL
Con una conexión de administración explícita, `dbs()` lista las bases visibles. `addDb` crea en UTF-8 y `altDb` cambia el cotejamiento predeterminado para objetos nuevos; no convierte tablas existentes ni renombra la base. `delDb` elimina definitivamente la base y sus datos.
Ejemplo para una instancia de pruebas: `$admin` es tu adaptador de administración. No uses aquí las credenciales de una aplicación de producción.

```php
$schema = new Schema($admin);
$schema->addDb('kumbia_ejemplo');
print_r($schema->dbs());
$schema->altDb('kumbia_ejemplo', 'utf8mb4_bin');
$schema->delDb('kumbia_ejemplo');
```

## Adaptadores
KumbiaSQL incluye un adaptador, `PdoAdapter`, con dos controladores PDO:
### SQLite
Usa pdo_sqlite. Admite bases en archivo y en memoria. Filas, tablas, campos e índices probados con SQLite 3.39.2. Para borrar columnas se requiere SQLite 3.35 o posterior.
### MariaDB / MySQL
Ambos usan pdo_mysql y una conexión PDO con prefijo mysql:. Filas, tablas, campos, índices y bases probados con MariaDB 10.4.32 en una instancia aislada. MySQL usa el mismo adaptador, pero está pendiente de verificación de extremo a extremo.
### Lo siguiente
PostgreSQL será el próximo motor compatible. Aún no está disponible.
Para usar otros motores con `Record` y `Query`, implementa `Adapter`. Esta interfaz no cubre operaciones de esquema: `Schema` y `TableSchema` usan el adaptador PDO incluido.
Los valores van enlazados como parámetros. El adaptador valida y delimita los nombres de tabla y columna.
Consulta las diferencias en [Tablas y campos](https://sql.kumbia.app/contents/esquema.html) y [Bases de datos](https://sql.kumbia.app/contents/bases.html).

## Referencia por método

### [connect()](https://sql.kumbia.app/contents/connect.html)

Asocia un adaptador a un modelo.

```php
Record::connect(?Adapter $db): void
```

**Parámetros:**

- `db`: Adaptador de la aplicación; null quita la asociación del modelo.

**Valor devuelto:** No devuelve valor. Los otros modelos conservan su conexión.

**Errores y notas:** Una consulta posterior sin conexión lanza LogicException.

**Ejemplo:**

```php
Partida::connect(new PdoAdapter($pdo));
```

**Véase también:** [row()](https://sql.kumbia.app/contents/row.html), [admin()](https://sql.kumbia.app/contents/admin.html)

### [add()](https://sql.kumbia.app/contents/add.html)

Inserta una fila y vuelve a leerla.

```php
Record::add(array $data): static
```

**Parámetros:**

- `data`: Mapa no vacío de columnas y valores. Si aportas la clave primaria, debe ser un entero o una cadena.

**Valor devuelto:** El objeto del modelo, con la clave y los valores que haya aplicado la base.

**Errores y notas:** Lanza InvalidArgumentException si faltan datos o la clave no es válida, PDOException si la base rechaza la inserción, y LogicException si no encuentra la fila al recargarla. Con PdoAdapter y almacenamiento transaccional, el alta se revierte si falla la obtención de la clave o la recarga. Usa el autocommit normal y abre tus transacciones con PDO::beginTransaction(); add() usa un punto de guardado y no confirma ni deshace el resto. Si se pierde la conexión al confirmar, no des por hecho que la fila se deshizo. Con adaptadores de terceros, modo autocommit desactivado o tablas no transaccionales, esta garantía no se aplica: comprueba el estado antes de reintentar.

**Ejemplo:**

```php
$partida = Partida::add(['nombre' => 'Refugio']);
```

**Véase también:** [row()](https://sql.kumbia.app/contents/row.html), [upd()](https://sql.kumbia.app/contents/upd.html)

### [row()](https://sql.kumbia.app/contents/row.html)

Lee una sola fila.

```php
Record::row(int|string|null $value = null, ?string $column = null): ?static
Query->row(int|string|null $value = null, ?string $column = null): ?Record
```

**Parámetros:**

- `value`: Valor que se busca; sin argumentos, lee la primera fila.
- `column`: Columna explícita; si se omite al buscar un valor, usa la clave primaria del modelo.

**Valor devuelto:** Un objeto del modelo o null si no hay coincidencias. Respeta el orden y desplazamiento de la consulta; por defecto, ordena por clave primaria ascendente.

**Errores y notas:** Una columna no válida puede ser rechazada por el adaptador o por el motor. Para buscar null, indica también la columna.

**Ejemplo:**

```php
$porId = Partida::row(1);
$porNombre = Partida::row('Afueras', 'nombre');
```

**Véase también:** [col()](https://sql.kumbia.app/contents/col.html), [where()](https://sql.kumbia.app/contents/where.html), [all()](https://sql.kumbia.app/contents/all.html)

### [where()](https://sql.kumbia.app/contents/where.html)

Añade un filtro de igualdad sin ejecutar la consulta.

```php
Record::where(string $column, mixed $value): Query
Query->where(string $column, mixed $value): self
```

**Parámetros:**

- `column`: Nombre de la columna.
- `value`: Valor que se compara; null se traduce a IS NULL.

**Valor devuelto:** Una consulta nueva. Los filtros encadenados se combinan con AND.

**Errores y notas:** Un identificador inválido se rechaza al crear el filtro. Los valores se enlazan al ejecutar la consulta.

**Ejemplo:**

```php
$abiertas = Partida::where('estado', 'abierta')->all();
```

**Véase también:** [row()](https://sql.kumbia.app/contents/row.html), [all()](https://sql.kumbia.app/contents/all.html), [count()](https://sql.kumbia.app/contents/count.html)

### [orderBy()](https://sql.kumbia.app/contents/orderBy.html)

Añade una columna al orden de la consulta.

```php
Query->orderBy(string $column, string $direction = 'ASC'): self
```

**Parámetros:**

- `column`: Columna por la que se ordena.
- `direction`: ASC por defecto o DESC; no distingue mayúsculas.

**Valor devuelto:** Una consulta nueva. Las llamadas sucesivas añaden criterios en ese mismo orden.

**Errores y notas:** Lanza InvalidArgumentException si la dirección no es ASC ni DESC.

**Ejemplo:**

```php
$ordenadas = Partida::where('estado', 'abierta')->orderBy('nombre')->orderBy('id')->all();
```

**Véase también:** [where()](https://sql.kumbia.app/contents/where.html), [limit()](https://sql.kumbia.app/contents/limit.html), [all()](https://sql.kumbia.app/contents/all.html)

### [limit()](https://sql.kumbia.app/contents/limit.html)

Limita los resultados y permite paginar.

```php
Query->limit(int $count, int $offset = 0): self
```

**Parámetros:**

- `count`: Máximo de filas; como mínimo 1.
- `offset`: Filas previas que se saltan; por defecto, 0.

**Valor devuelto:** Una consulta nueva con ese límite y desplazamiento. No modifica count().

**Errores y notas:** Lanza InvalidArgumentException con un máximo menor que 1 o un desplazamiento negativo.

**Ejemplo:**

```php
$pagina = Partida::where('estado', 'abierta')->orderBy('id')->limit(20, 20)->all();
```

**Véase también:** [all()](https://sql.kumbia.app/contents/all.html), [count()](https://sql.kumbia.app/contents/count.html), [orderBy()](https://sql.kumbia.app/contents/orderBy.html)

### [all()](https://sql.kumbia.app/contents/all.html)

Devuelve las filas de un modelo o una consulta.

```php
Record::all(): array
Query->all(): array
```

**Parámetros:**

No recibe parámetros.

**Valor devuelto:** Un array de objetos del modelo. Si no encuentra filas, devuelve un array vacío. Respeta filtros, orden y paginación.

**Errores y notas:** Las consultas sin conexión del modelo fallan. Para listas grandes, pagina en vez de cargar todo.

**Ejemplo:**

```php
$todas = Partida::all();
$abiertas = Partida::where('estado', 'abierta')->all();
```

**Véase también:** [limit()](https://sql.kumbia.app/contents/limit.html), [row()](https://sql.kumbia.app/contents/row.html), [count()](https://sql.kumbia.app/contents/count.html)

### [toArray()](https://sql.kumbia.app/contents/toArray.html)

Entrega los valores que ya contiene el registro.

```php
Record->toArray(): array
```

**Parámetros:**

No recibe parámetros.

**Valor devuelto:** Un array asociativo de nombres de columna y valores. No vuelve a consultar la base.

**Errores y notas:** El array representa la última carga de la instancia, no los cambios de otras conexiones.

**Ejemplo:**

```php
$datos = Partida::row(1)->toArray();
echo $datos['nombre']; // Afueras
```

**Véase también:** [col()](https://sql.kumbia.app/contents/col.html), [row()](https://sql.kumbia.app/contents/row.html)

### [count()](https://sql.kumbia.app/contents/count.html)

Cuenta las filas que cumplen un filtro.

```php
Query->count(): int
```

**Parámetros:**

No recibe parámetros.

**Valor devuelto:** Un entero. Ignora el orden, el límite y el desplazamiento; devuelve 0 si no hay coincidencias.

**Errores y notas:** Un error del motor se comunica como PDOException con PdoAdapter.

**Ejemplo:**

```php
$total = Partida::where('estado', 'abierta')->count();
```

**Véase también:** [where()](https://sql.kumbia.app/contents/where.html), [all()](https://sql.kumbia.app/contents/all.html), [limit()](https://sql.kumbia.app/contents/limit.html)

### [col()](https://sql.kumbia.app/contents/col.html)

Lee un único campo, desde el registro o directamente desde la base.

```php
Record->col(string $column): mixed
Query->col(string $column): mixed
```

**Parámetros:**

- `column`: Nombre del campo.

**Valor devuelto:** En un registro, el valor en memoria. En una consulta, el valor proyectado de la primera fila; null si no hay fila o el campo es nulo.

**Errores y notas:** En un registro, una columna desconocida produce InvalidArgumentException. Si necesitas distinguir un campo nulo de una fila inexistente, usa row().

**Ejemplo:**

```php
$enMemoria = Partida::row(1)->col('nombre');
$desdeSql = Partida::where('id', 1)->col('nombre');
```

**Véase también:** [row()](https://sql.kumbia.app/contents/row.html), [toArray()](https://sql.kumbia.app/contents/toArray.html)

### [upd()](https://sql.kumbia.app/contents/upd.html)

Actualiza la fila del objeto y refresca sus datos.

```php
Record->upd(array $changes): void
```

**Parámetros:**

- `changes`: Mapa de columnas y valores. Un mapa vacío no escribe.

**Valor devuelto:** No devuelve valor. La instancia se actualiza con lo leído de la base.

**Errores y notas:** Lanza InvalidArgumentException si incluyes la clave primaria, o LogicException si el registro ya se borró o no se puede recargar.

**Ejemplo:**

```php
$partida = Partida::row(1);
$partida->upd(['estado' => 'cerrada']);
echo $partida->col('estado'); // cerrada
```

**Véase también:** [add()](https://sql.kumbia.app/contents/add.html), [del()](https://sql.kumbia.app/contents/del.html), [col()](https://sql.kumbia.app/contents/col.html)

### [del()](https://sql.kumbia.app/contents/del.html)

Borra físicamente la fila representada por el objeto.

```php
Record->del(): bool
```

**Parámetros:**

No recibe parámetros.

**Valor devuelto:** true si borró la fila; false si ya no estaba en la base. Tras ejecutar el borrado, la instancia ya no se puede escribir.

**Errores y notas:** Volver a borrar o actualizar esta instancia produce LogicException. Las restricciones del motor pueden impedir el borrado.

**Ejemplo:**

```php
$borrada = Partida::row(1)->del();
var_export($borrada); // true
```

**Véase también:** [row()](https://sql.kumbia.app/contents/row.html), [upd()](https://sql.kumbia.app/contents/upd.html)

### [addTable()](https://sql.kumbia.app/contents/addTable.html)

Crea una tabla en la conexión de esquema.

```php
Schema->addTable(string $table, array $columns, ?string $primaryKey = null): void
```

**Parámetros:**

- `table`: Nombre de la tabla.
- `columns`: Mapa de campos a tipo o definición; no puede estar vacío.
- `primaryKey`: Nombre de la clave primaria, opcional; debe aparecer en columns.

**Valor devuelto:** No devuelve valor. Definir la clave no añade explícitamente AUTO_INCREMENT en MariaDB/MySQL.

**Errores y notas:** Una clave no incluida o una definición inválida provocan InvalidArgumentException; si la tabla existe, el motor rechaza la operación.

**Ejemplo:**

```php
$schema->addTable('mesas', ['id' => 'integer', 'nombre' => 'text'], 'id');
```

**Véase también:** [table()](https://sql.kumbia.app/contents/table.html), [addCol()](https://sql.kumbia.app/contents/addCol.html), [tables()](https://sql.kumbia.app/contents/tables.html)

### [table()](https://sql.kumbia.app/contents/table.html)

Selecciona la tabla para encadenar operaciones de estructura.

```php
Schema->table(string $name): TableSchema
```

**Parámetros:**

- `name`: Nombre de tabla válido en el adaptador.

**Valor devuelto:** Una instancia TableSchema; no ejecuta SQL ni comprueba que la tabla exista.

**Errores y notas:** Se rechaza un identificador inválido al seleccionar la tabla.

**Ejemplo:**

```php
$tabla = $schema->table('partidas');
$campos = $tabla->cols();
```

**Véase también:** [tables()](https://sql.kumbia.app/contents/tables.html), [cols()](https://sql.kumbia.app/contents/cols.html)

### [tables()](https://sql.kumbia.app/contents/tables.html)

Lista las tablas de la base activa.

```php
Schema->tables(): array
```

**Parámetros:**

No recibe parámetros.

**Valor devuelto:** Un array de nombres ordenados. SQLite usa main y omite sus tablas internas; MariaDB/MySQL consulta la base seleccionada y omite vistas.

**Errores y notas:** La operación necesita una conexión de esquema; aplican las restricciones de visibilidad del motor.

**Ejemplo:**

```php
$nombres = $schema->tables(); // ['partidas']
```

**Véase también:** [table()](https://sql.kumbia.app/contents/table.html), [dbs()](https://sql.kumbia.app/contents/dbs.html)

### [renTable()](https://sql.kumbia.app/contents/renTable.html)

Cambia el nombre de una tabla sin eliminar sus filas.

```php
Schema->renTable(string $table, string $to): void
TableSchema->renTable(string $to): self
```

**Parámetros:**

- `table`: Nombre actual si llamas a Schema.
- `to`: Nuevo nombre.

**Valor devuelto:** Schema no devuelve valor. TableSchema devuelve un nuevo objeto apuntando al nombre nuevo: conserva ese objeto para seguir trabajando.

**Errores y notas:** Si el nombre de destino existe o hay otra restricción, el motor rechaza el cambio.

**Ejemplo:**

```php
$mesas = $schema->table('partidas')->renTable('mesas');
```

**Véase también:** [table()](https://sql.kumbia.app/contents/table.html), [delTable()](https://sql.kumbia.app/contents/delTable.html)

### [delTable()](https://sql.kumbia.app/contents/delTable.html)

Elimina definitivamente una tabla y sus datos.

```php
Schema->delTable(string $table): void
TableSchema->delTable(): void
```

**Parámetros:**

- `table`: Nombre de tabla en Schema. Si ya la seleccionaste, no hay argumentos.

**Valor devuelto:** No devuelve valor.

**Errores y notas:** La tabla inexistente o una dependencia pueden producir PDOException. Haz copia antes de ejecutar en una base real.

**Ejemplo:**

```php
$schema->table('partidas')->delTable();
```

**Véase también:** [del()](https://sql.kumbia.app/contents/del.html), [delCol()](https://sql.kumbia.app/contents/delCol.html), [addTable()](https://sql.kumbia.app/contents/addTable.html)

### [cols()](https://sql.kumbia.app/contents/cols.html)

Inspecciona la definición de los campos de una tabla.

```php
Schema->cols(string $table): array
TableSchema->cols(): array
```

**Parámetros:**

- `table`: Nombre en Schema. Si ya seleccionaste la tabla, no hay argumentos.

**Valor devuelto:** Un array de campos en orden de definición. Incluye name, type, nullable, default_sql y primary_key; los metadatos reflejan el motor.

**Errores y notas:** En SQLite se consulta main y en MariaDB/MySQL, la base activa; no interpreta default_sql como un valor PHP.

**Ejemplo:**

```php
$campos = $schema->table('partidas')->cols();
echo $campos[0]['name']; // id
```

**Véase también:** [tables()](https://sql.kumbia.app/contents/tables.html), [addCol()](https://sql.kumbia.app/contents/addCol.html), [indexes()](https://sql.kumbia.app/contents/indexes.html)

### [addCol()](https://sql.kumbia.app/contents/addCol.html)

Añade un campo a una tabla existente.

```php
Schema->addCol(string $table, string $name, string|array $definition): void
TableSchema->addCol(string $name, string|array $definition): void
```

**Parámetros:**

- `table`: Nombre en Schema; omítelo en TableSchema.
- `name`: Nombre del campo.
- `definition`: Tipo corto o array de opciones: type, nullable, default, length, check o collation.

**Valor devuelto:** No devuelve valor. Tipos admitidos: integer, string, text, float, boolean y blob. length se aplica solo a string.

**Errores y notas:** Opciones o tipos desconocidos se rechazan. El motor puede rechazar un campo obligatorio sin valor por defecto si ya hay filas.

**Ejemplo:**

```php
$schema->table('partidas')->addCol('plazas', ['type' => 'integer', 'nullable' => false, 'default' => 4]);
```

**Véase también:** [cols()](https://sql.kumbia.app/contents/cols.html), [modCol()](https://sql.kumbia.app/contents/modCol.html), [delCol()](https://sql.kumbia.app/contents/delCol.html)

### [delCol()](https://sql.kumbia.app/contents/delCol.html)

Elimina un campo y sus valores.

```php
Schema->delCol(string $table, string $name): void
TableSchema->delCol(string $name): void
```

**Parámetros:**

- `table`: Nombre en Schema; omítelo en TableSchema.
- `name`: Columna que se elimina.

**Valor devuelto:** No devuelve valor.

**Errores y notas:** SQLite requiere 3.35 o posterior. El motor puede rechazar el borrado de una columna usada por índices o restricciones.

**Ejemplo:**

```php
$schema->table('partidas')->delCol('estado');
```

**Véase también:** [cols()](https://sql.kumbia.app/contents/cols.html), [addCol()](https://sql.kumbia.app/contents/addCol.html), [delTable()](https://sql.kumbia.app/contents/delTable.html)

### [renCol()](https://sql.kumbia.app/contents/renCol.html)

Renombra una columna sin redefinir su tipo.

```php
Schema->renCol(string $table, string $name, string $to): void
TableSchema->renCol(string $name, string $to): void
```

**Parámetros:**

- `table`: Nombre en Schema; omítelo en TableSchema.
- `name`: Nombre actual.
- `to`: Nombre nuevo.

**Valor devuelto:** No devuelve valor.

**Errores y notas:** Necesita RENAME COLUMN en el motor. En MariaDB 10.4 usa modCol con la definición completa.

**Ejemplo:**

```php
$schema->table('partidas')->renCol('estado', 'situacion');
```

**Véase también:** [modCol()](https://sql.kumbia.app/contents/modCol.html), [cols()](https://sql.kumbia.app/contents/cols.html)

### [modCol()](https://sql.kumbia.app/contents/modCol.html)

Reemplaza la definición de una columna y permite renombrarla.

```php
Schema->modCol(string $table, string $name, string $to, string|array $definition): void
TableSchema->modCol(string $name, string $to, string|array $definition): void
```

**Parámetros:**

- `table`: Nombre en Schema; omítelo en TableSchema.
- `name`: Nombre actual.
- `to`: Nuevo nombre; repite el actual si no quieres renombrar.
- `definition`: Definición completa del campo, incluidas las opciones que quieras conservar.

**Valor devuelto:** No devuelve valor. Solo para MariaDB/MySQL.

**Errores y notas:** En SQLite lanza LogicException. El motor puede rechazar una conversión incompatible con los datos existentes.

**Ejemplo:**

```php
$schema->table('partidas')->modCol('estado', 'situacion', ['type' => 'string', 'length' => 20, 'nullable' => false, 'default' => 'abierta']);
```

**Véase también:** [renCol()](https://sql.kumbia.app/contents/renCol.html), [addCol()](https://sql.kumbia.app/contents/addCol.html), [cols()](https://sql.kumbia.app/contents/cols.html)

### [indexes()](https://sql.kumbia.app/contents/indexes.html)

Lista los índices de una tabla.

```php
Record::indexes(): array
Schema->indexes(string $table): array
TableSchema->indexes(): array
```

**Parámetros:**

- `table`: Nombre en Schema; sin argumentos en TableSchema o en el modelo configurado con admin().

**Valor devuelto:** Un array ordenado por nombre con name e is_unique por índice. El motor puede incluir índices que crea para restricciones.

**Errores y notas:** La llamada desde un modelo sin Schema administrativo lanza LogicException.

**Ejemplo:**

```php
$indices = $schema->table('partidas')->indexes();
```

**Véase también:** [addIndex()](https://sql.kumbia.app/contents/addIndex.html), [delIndex()](https://sql.kumbia.app/contents/delIndex.html), [admin()](https://sql.kumbia.app/contents/admin.html)

### [addIndex()](https://sql.kumbia.app/contents/addIndex.html)

Crea un índice normal o único.

```php
Record::addIndex(array $columns, bool $unique = false, ?string $name = null): string
Schema->addIndex(string $table, string $name, array $columns, bool $unique = false): void
TableSchema->addIndex(array $columns, bool $unique = false, ?string $name = null): string
```

**Parámetros:**

- `table`: Nombre de tabla en Schema.
- `name`: Nombre obligatorio en Schema; opcional en TableSchema y en el modelo.
- `columns`: Lista ordenada de columnas, no vacía.
- `unique`: true exige unicidad; false es el valor por defecto.

**Valor devuelto:** Schema no devuelve valor. TableSchema y el modelo devuelven el nombre, ya sea explícito o generado.

**Errores y notas:** Una lista vacía se rechaza; un índice único puede fallar si ya hay valores duplicados. El modelo requiere admin().

**Ejemplo:**

```php
$indice = $schema->table('partidas')->addIndex(['nombre'], unique: true);
Partida::admin($schema);
$otro = Partida::addIndex(['estado']);
```

**Véase también:** [indexes()](https://sql.kumbia.app/contents/indexes.html), [delIndex()](https://sql.kumbia.app/contents/delIndex.html), [admin()](https://sql.kumbia.app/contents/admin.html)

### [delIndex()](https://sql.kumbia.app/contents/delIndex.html)

Retira un índice sin borrar las filas de la tabla.

```php
Record::delIndex(string $name): void
Schema->delIndex(string $table, string $name): void
TableSchema->delIndex(string $name): void
```

**Parámetros:**

- `table`: Tabla en Schema; omítela en TableSchema o el modelo.
- `name`: Nombre del índice.

**Valor devuelto:** No devuelve valor. Borrar un índice único retira la restricción que aportaba ese índice.

**Errores y notas:** SQLite verifica que el índice pertenezca a la tabla y lanza InvalidArgumentException si no lo encuentra; el motor puede rechazar índices ligados a restricciones.

**Ejemplo:**

```php
$tabla = $schema->table('partidas');
$indice = $tabla->addIndex(['nombre']);
$tabla->delIndex($indice);
```

**Véase también:** [addIndex()](https://sql.kumbia.app/contents/addIndex.html), [indexes()](https://sql.kumbia.app/contents/indexes.html)

### [admin()](https://sql.kumbia.app/contents/admin.html)

Asocia un esquema administrativo a un modelo.

```php
Record::admin(?Schema $schema): void
```

**Parámetros:**

- `schema`: Objeto Schema, o null para quitar esa asociación.

**Valor devuelto:** No devuelve valor. No cambia la conexión normal ni habilita a otros modelos.

**Errores y notas:** Las operaciones estáticas de índices sin esta asociación lanzan LogicException. Configúralo en migraciones, no en peticiones públicas.

**Ejemplo:**

```php
Partida::admin($schema);
$indices = Partida::indexes();
Partida::admin(null);
```

**Véase también:** [connect()](https://sql.kumbia.app/contents/connect.html), [indexes()](https://sql.kumbia.app/contents/indexes.html), [addIndex()](https://sql.kumbia.app/contents/addIndex.html)

### [dbs()](https://sql.kumbia.app/contents/dbs.html)

Lista las bases o esquemas visibles en la conexión.

```php
Schema->dbs(): array
```

**Parámetros:**

No recibe parámetros.

**Valor devuelto:** Un array de nombres. SQLite enumera main y los esquemas adjuntos; MariaDB/MySQL enumera los visibles según los permisos.

**Errores y notas:** Una conexión sin permisos puede ver una lista parcial; no presupongas que contiene todas las bases del servidor.

**Ejemplo:**

```php
$bases = $schema->dbs();
```

**Véase también:** [tables()](https://sql.kumbia.app/contents/tables.html), [addDb()](https://sql.kumbia.app/contents/addDb.html)

### [addDb()](https://sql.kumbia.app/contents/addDb.html)

Crea una base de datos MariaDB/MySQL con utf8mb4.

```php
Schema->addDb(string $name): void
```

**Parámetros:**

- `name`: Nombre de la base de pruebas que quieres crear.

**Valor devuelto:** No devuelve valor. No cambia la base activa de la conexión.

**Errores y notas:** En SQLite lanza LogicException. Requiere permisos de creación; si la base ya existe, el motor rechaza la operación.

**Ejemplo:**

```php
$schema->addDb('kumbia_ejemplo');
```

**Véase también:** [dbs()](https://sql.kumbia.app/contents/dbs.html), [altDb()](https://sql.kumbia.app/contents/altDb.html), [delDb()](https://sql.kumbia.app/contents/delDb.html)

### [altDb()](https://sql.kumbia.app/contents/altDb.html)

Cambia el cotejamiento predeterminado de una base MariaDB/MySQL.

```php
Schema->altDb(string $name, string $collation): void
```

**Parámetros:**

- `name`: Base que quieres modificar.
- `collation`: utf8mb4_unicode_ci, utf8mb4_general_ci o utf8mb4_bin.

**Valor devuelto:** No devuelve valor. Afecta a los objetos nuevos que hereden el valor por defecto; no modifica tablas existentes.

**Errores y notas:** SQLite no admite esta operación. Un cotejamiento fuera de la lista se rechaza con InvalidArgumentException.

**Ejemplo:**

```php
$schema->altDb('kumbia_ejemplo', 'utf8mb4_bin');
```

**Véase también:** [addDb()](https://sql.kumbia.app/contents/addDb.html), [dbs()](https://sql.kumbia.app/contents/dbs.html), [modCol()](https://sql.kumbia.app/contents/modCol.html)

### [delDb()](https://sql.kumbia.app/contents/delDb.html)

Elimina definitivamente una base MariaDB/MySQL y su contenido.

```php
Schema->delDb(string $name): void
```

**Parámetros:**

- `name`: Nombre de la base de pruebas creada para el ejemplo.

**Valor devuelto:** No devuelve valor.

**Errores y notas:** SQLite no admite esta operación y las bases de sistema están bloqueadas. El motor exige permisos. Haz copia antes de ejecutarla sobre datos reales.

**Ejemplo:**

```php
$schema->delDb('kumbia_ejemplo');
```

**Véase también:** [addDb()](https://sql.kumbia.app/contents/addDb.html), [delTable()](https://sql.kumbia.app/contents/delTable.html), [dbs()](https://sql.kumbia.app/contents/dbs.html)
