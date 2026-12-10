<?php
declare(strict_types=1);

use KumbiaSQL\PdoAdapter;
use KumbiaSQL\Record;
use KumbiaSQL\Schema;

foreach (['Adapter', 'PdoAdapter', 'Schema', 'TableSchema', 'Query', 'Record'] as $name) {
	require __DIR__ . '/../src/' . $name . '.php';
}

function verify(bool $ok, string $message): void
{
	if (!$ok) throw new RuntimeException($message);
}

function rejects(callable $run, string $exception): void
{
	try {
		$run();
	} catch (Throwable $e) {
		if ($e instanceof $exception) return;
		throw $e;
	}
	throw new RuntimeException('Expected ' . $exception);
}

final class Fixture extends Record
{
	protected const TABLE = 'games';
}

$mysql = getenv('KUMBIA_TEST_PORT') !== false;
$pdo = $mysql ? new PDO('mysql:host=127.0.0.1;port=' . getenv('KUMBIA_TEST_PORT') . ';charset=utf8mb4', 'root', getenv('KUMBIA_TEST_PASSWORD')) : new PDO('sqlite::memory:');
$db = new PdoAdapter($pdo);
$schema = new Schema($db);
Fixture::connect($db);
if ($mysql) {
	$dir = realpath($pdo->query('SELECT @@datadir')->fetchColumn());
	verify(is_string($dir) && strcasecmp($dir, (string) realpath(getenv('KUMBIA_TEST_DATADIR'))) === 0, 'Not the isolated database.');
	verify(in_array('mysql', $schema->dbs(), true), 'List databases.');
	rejects(fn () => $schema->delDb('mysql'), InvalidArgumentException::class);
	$schema->addDb('kumbia_fixture');
	verify(in_array('kumbia_fixture', $schema->dbs(), true), 'Create database.');
	$schema->altDb('kumbia_fixture', 'utf8mb4_bin');
	verify($pdo->query("SELECT DEFAULT_COLLATION_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = 'kumbia_fixture'")->fetchColumn() === 'utf8mb4_bin', 'Alter database.');
	$pdo->exec('USE kumbia_fixture');
} else {
	$pdo->exec('PRAGMA foreign_keys = ON');
	$pdo->exec('PRAGMA user_version = 1');
	verify(in_array('main', $schema->dbs(), true), 'List SQLite schemas.');
	rejects(fn () => $schema->delDb('main'), LogicException::class);
}

$schema->addTable('games', ['id' => 'integer', 'name' => [
	'type' => 'string', 'length' => 80, 'collation' => $mysql ? 'utf8mb4_bin' : 'NOCASE', 'nullable' => false, 'default' => "Lobo's \\party",
]], 'id');
verify($schema->tables() === ['games'], 'Create and list tables.');
verify(array_column($schema->cols('games'), 'name') === ['id', 'name'], 'Read fields.');
$one = Fixture::add(['id' => 1]);
verify($one->col('name') === "Lobo's \\party", 'String default round trip.');
Fixture::add(['id' => 2]);
$one->upd(['name' => 'Afueras']);
verify(Fixture::where('name', 'Afueras')->count() === 1, 'Filtered count.');
verify(Fixture::where('id', 2)->orderBy('id')->limit(1)->limit(1, 20)->count() === 1, 'Count ignores pagination.');
verify(Fixture::where('id', 2)->orderBy('id')->limit(1)->row()->col('id') == 2, 'Paging still works.');
verify($one->del(), 'Delete record.');

$schema->addCol('games', 'score', [
	'type' => 'integer', 'nullable' => false, 'default' => 0, 'check' => ['>=', 0],
]);
verify((int) Fixture::row(2)->col('score') === 0, 'Default 0 retained.');
rejects(fn () => Fixture::row(2)->upd(['score' => -1]), PDOException::class);

if ($mysql) {
	$schema->modCol('games', 'score', 'points', ['type' => 'integer', 'nullable' => false, 'default' => 0]);
} else {
	$schema->renCol('games', 'score', 'points');
}
verify(array_column($schema->cols('games'), 'name') === ['id', 'name', 'points'], 'Change column.');
$schema->delCol('games', 'name');
$table = $schema->table('games');
rejects(fn () => Fixture::addIndex(['points']), LogicException::class);
Fixture::admin($schema);
$index = Fixture::addIndex(['points'], unique: true);
verify($index === 'games_points_unique', 'Automatically name index.');
verify(in_array($index, array_column(Fixture::indexes(), 'name'), true), 'List model indexes.');
verify(in_array($index, array_column($table->indexes(), 'name'), true), 'List indexes.');
rejects(fn () => Fixture::add(['id' => 3, 'points' => 0]), PDOException::class);
Fixture::delIndex($index);
Fixture::admin(null);
rejects(fn () => Fixture::indexes(), LogicException::class);
$table->addIndex(['points'], name: 'custom_points');
$table->delIndex('custom_points');
verify(Fixture::add(['id' => 3, 'points' => 0])->col('id') == 3, 'Drop index.');
$table = $table->renTable('partidas');
verify($schema->tables() === ['partidas'], 'Rename table.');
rejects(fn () => $schema->addCol('partidas', 'otro', ['type' => 'integer', 'check' => ['OR', 1]]), InvalidArgumentException::class);
rejects(fn () => $schema->renTable('partidas', 'partidas/otra'), InvalidArgumentException::class);
$table->delTable();
verify($schema->tables() === [], 'Drop table.');
if ($mysql) {
	$pdo->exec('USE information_schema');
	$schema->delDb('kumbia_fixture');
	verify(!in_array('kumbia_fixture', $schema->dbs(), true), 'Drop database.');
}
echo 'Schema OK: ', $pdo->getAttribute(PDO::ATTR_SERVER_VERSION), PHP_EOL;
