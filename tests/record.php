<?php
declare(strict_types=1);

use KumbiaSQL\Adapter;
use KumbiaSQL\PdoAdapter;
use KumbiaSQL\Record;

foreach (['Adapter', 'PdoAdapter', 'Query', 'Record'] as $name) {
	require __DIR__ . '/../src/' . $name . '.php';
}

final class Partida extends Record
{
	protected const TABLE = 'partidas';
}

final class Ficha extends Record
{
	protected const TABLE = 'fichas';
	protected const KEY = 'clave';
}

function check(bool $ok, string $message): void
{
	if (!$ok) throw new RuntimeException($message);
	echo "OK $message\n";
}

$pdo = new PDO('sqlite::memory:');
$pdo->exec("CREATE TABLE partidas (id INTEGER PRIMARY KEY, nombre TEXT NOT NULL, estado TEXT DEFAULT 'abierta', fecha TEXT)");
$pdo->exec("CREATE TABLE fichas (clave TEXT PRIMARY KEY, nombre TEXT NOT NULL)");
$db = new PdoAdapter($pdo);
Partida::connect($db);
Ficha::connect($db);

$a = Partida::add(['nombre' => "Crónicas de O'Brian"]);
$b = Partida::add(['nombre' => 'Afueras', 'fecha' => '2026-12-07']);
check($a->col('estado') === 'abierta', 'Create reloads database defaults.');
check(Partida::row($a->col('id'))->col('nombre') === "Crónicas de O'Brian", 'Find preserves bound text.');
check(Partida::row(999) === null, 'A missing record is null.');

$q = Partida::where('estado', 'abierta')->orderBy('id', 'DESC');
check($q->limit(1, 1)->row()->col('id') === $a->col('id'), 'Order and offset compose.');
check(count($q->all()) === 2, 'Building another query leaves the original intact.');
check($q->where('fecha', null)->row()->col('id') === $a->col('id'), 'Null uses IS NULL.');
check($q->where('nombre', "Afueras' OR '1'='1")->all() === [], 'Values remain literal.');
$a->upd(['estado' => 'cerrada']);
check($a->col('estado') === 'cerrada' && count($q->all()) === 1, 'Update refreshes the selected record only.');
check($a->del() && Partida::row($a->col('id')) === null && Partida::row($b->col('id')) !== null, 'Delete affects only one record.');
$f = Ficha::add(['clave' => 'CUERVO-1', 'nombre' => 'Ficha']);
check($f->col('clave') === 'CUERVO-1', 'Explicit non-numeric primary key.');
try {
	$q->orderBy('campo con espacios');
	throw new RuntimeException('Unexpected valid identifier.');
} catch (InvalidArgumentException $e) {
	check(true, 'Invalid identifier rejected.');
}

check(Partida::row('Afueras', 'nombre')->col('id') === $b->col('id'), 'Explicit row lookup column.');
check(Partida::where('id', $b->col('id'))->col('nombre') === 'Afueras', 'Column projection.');
check(Partida::where('id', 999)->col('nombre') === null, 'Missing column lookup is null.');
check(count(Partida::all()) === 1, 'All rows from the connected model.');
$other = new PDO('sqlite::memory:');
$other->exec('CREATE TABLE partidas (id INTEGER PRIMARY KEY, nombre TEXT)');
$other->exec("INSERT INTO partidas VALUES (1, 'otra')");
$oldQuery = Partida::where('nombre', 'Afueras');
Partida::connect(new PdoAdapter($other));
check(Partida::row(1)->col('nombre') === 'otra' && $oldQuery->row()->col('nombre') === 'Afueras', 'Bound query survives model reconfiguration.');
check(Ficha::row('CUERVO-1')->col('nombre') === 'Ficha', 'Each model keeps its own connection.');
Partida::connect(null);
try {
	Partida::row();
	throw new RuntimeException('Unexpected implicit connection.');
} catch (LogicException $e) {
	check(true, 'Missing model connection fails explicitly.');
}

$extension = new class($db) implements Adapter {
	public function __construct(private Adapter $delegate) {}
	public function identifier(string $name): string {return $this->delegate->identifier($name);}
	public function limit(string $sql, int $count, int $offset): string {return $this->delegate->limit($sql, $count, $offset);}
	public function rows(string $sql, array $values): array {return $this->delegate->rows($sql, $values);}
	public function execute(string $sql, array $values): int {return $this->delegate->execute($sql, $values);}
	public function generatedKey(): string {return $this->delegate->generatedKey();}
};

Partida::connect($extension);
$trial = Partida::add(['nombre' => 'Adaptador de prueba']);
check(Partida::where('id', $trial->col('id'))->limit(1)->row()?->col('nombre') === 'Adaptador de prueba',
	'Record and Query accept an Adapter implementation that is not PdoAdapter.');
$trial->upd(['estado' => 'cerrada']);
check($trial->col('estado') === 'cerrada' && $trial->del(), 'The user adapter can update and delete its record.');
