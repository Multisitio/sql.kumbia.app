<?php
declare(strict_types=1);

namespace KumbiaSQL;

use InvalidArgumentException;
use LogicException;

/** Administrative operations; use a connection with the required privileges. */
final class Schema
{
	public function __construct(private PdoAdapter $db)
	{
	}

	public function table(string $name): TableSchema
	{
		$this->db->identifier($name);
		return new TableSchema($this, $name);
	}

	public function tables(): array
	{
		$sql = $this->db->driver() === 'sqlite'
			? "SELECT name FROM main.sqlite_schema WHERE type = 'table' AND substr(name, 1, 7) <> 'sqlite_' ORDER BY name"
			: "SELECT TABLE_NAME AS name FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE' ORDER BY TABLE_NAME";
		return array_column($this->db->rows($sql, []), 'name');
	}

	public function cols(string $table): array
	{
		$this->db->identifier($table);
		$sql = $this->db->driver() === 'sqlite'
			? 'SELECT name, type, "notnull" = 0 AS nullable, dflt_value AS default_sql, pk AS primary_key FROM pragma_table_info(?, \'main\') ORDER BY cid'
			: "SELECT COLUMN_NAME AS name, COLUMN_TYPE AS type, IS_NULLABLE = 'YES' AS nullable, COLUMN_DEFAULT AS default_sql, COLUMN_KEY = 'PRI' AS primary_key FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? ORDER BY ORDINAL_POSITION";
		return $this->db->rows($sql, [$table]);
	}

	/** @param array<string, string|array> $columns */
	public function addTable(string $table, array $columns, ?string $primaryKey = null): void
	{
		if (!$columns || ($primaryKey !== null && !array_key_exists($primaryKey, $columns))) {
			throw new InvalidArgumentException('Define the columns, including the primary key if used.');
		}
		$definitions = [];
		foreach ($columns as $name => $definition) {
			$definitions[] = $this->definition($name, $definition);
		}
		if ($primaryKey !== null) {
			$definitions[] = 'PRIMARY KEY (' . $this->db->identifier($primaryKey) . ')';
		}
		$this->run('CREATE TABLE ' . $this->quotedTable($table) . ' (' . implode(', ', $definitions) . ')');
	}

	public function renTable(string $table, string $to): void
	{
		$this->run('ALTER TABLE ' . $this->quotedTable($table) . ' RENAME TO ' . $this->db->identifier($to));
	}

	public function delTable(string $table): void
	{
		$this->run('DROP TABLE ' . $this->quotedTable($table));
	}

	public function addCol(string $table, string $name, string|array $definition): void
	{
		$this->run('ALTER TABLE ' . $this->quotedTable($table) . ' ADD COLUMN ' . $this->definition($name, $definition));
	}

	public function renCol(string $table, string $name, string $to): void
	{
		$this->run('ALTER TABLE ' . $this->quotedTable($table) . ' RENAME COLUMN '
			. $this->db->identifier($name) . ' TO ' . $this->db->identifier($to));
	}

	/** The caller supplies the full replacement definition. MariaDB/MySQL only. */
	public function modCol(string $table, string $name, string $to, string|array $definition): void
	{
		$this->serverOnly();
		$this->run('ALTER TABLE ' . $this->quotedTable($table) . ' CHANGE COLUMN '
			. $this->db->identifier($name) . ' ' . $this->definition($to, $definition));
	}

	public function delCol(string $table, string $name): void
	{
		$this->run('ALTER TABLE ' . $this->quotedTable($table) . ' DROP COLUMN ' . $this->db->identifier($name));
	}

	public function indexes(string $table): array
	{
		$this->db->identifier($table);
		$sql = $this->db->driver() === 'sqlite'
			? 'SELECT name, "unique" AS is_unique FROM pragma_index_list(?, \'main\') ORDER BY name'
			: 'SELECT DISTINCT INDEX_NAME AS name, NON_UNIQUE = 0 AS is_unique FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? ORDER BY name';
		return $this->db->rows($sql, [$table]);
	}

	public function addIndex(string $table, string $name, array $columns, bool $unique = false): void
	{
		if (!$columns) throw new InvalidArgumentException('An index needs at least one column.');
		$index = $this->db->identifier($name);
		$target = $this->quotedTable($table);
		if ($this->db->driver() === 'sqlite') {
			$index = 'main.' . $index;
			$target = $this->db->identifier($table);
		}
		$this->run('CREATE ' . ($unique ? 'UNIQUE ' : '') . 'INDEX ' . $index . ' ON ' . $target
			. ' (' . implode(', ', array_map($this->db->identifier(...), $columns)) . ')');
	}

	public function delIndex(string $table, string $name): void
	{
		// SQLite names indices per schema; enforce ownership without touching a different table.
		if ($this->db->driver() === 'sqlite') {
			$this->db->identifier($table);
			$sql = "SELECT 1 FROM main.sqlite_schema WHERE type = 'index' AND name = ? COLLATE NOCASE AND tbl_name = ? COLLATE NOCASE";
			if (!$this->db->rows($sql, [$name, $table])) throw new InvalidArgumentException('Index not found on this table.');
			$this->run('DROP INDEX main.' . $this->db->identifier($name));
			return;
		}
		$this->run('DROP INDEX ' . $this->db->identifier($name) . ' ON ' . $this->quotedTable($table));
	}

	public function dbs(): array
	{
		if ($this->db->driver() === 'sqlite') return array_column($this->db->rows('PRAGMA database_list', []), 'name');
		return array_column($this->db->rows('SELECT SCHEMA_NAME AS name FROM information_schema.SCHEMATA ORDER BY SCHEMA_NAME', []), 'name');
	}

	public function addDb(string $name): void
	{
		$this->serverOnly();
		$this->run('CREATE DATABASE ' . $this->databaseName($name) . ' CHARACTER SET utf8mb4');
	}

	/** Changes defaults, not existing tables or columns. MariaDB/MySQL only. */
	public function altDb(string $name, string $collation): void
	{
		$this->serverOnly();
		$this->run('ALTER DATABASE ' . $this->databaseName($name) . ' CHARACTER SET utf8mb4 COLLATE ' . $this->collation($collation));
	}

	public function delDb(string $name): void
	{
		$this->serverOnly();
		$this->run('DROP DATABASE ' . $this->databaseName($name));
	}

	private function definition(string $name, string|array $definition): string
	{
		$column = $this->db->identifier($name);
		$options = is_array($definition) ? $definition : ['type' => $definition];
		$type = $options['type'] ?? '';
		$mysql = $this->db->driver() === 'mysql';
		if (array_diff(array_keys($options), ['type', 'nullable', 'default', 'length', 'check', 'collation'])
			|| (array_key_exists('nullable', $options) && !is_bool($options['nullable']))) {
			throw new InvalidArgumentException('Invalid column options.');
		}
		$sql = $column . ' ' . match ($type) {
			'integer' => $mysql ? 'INT' : 'INTEGER',
			'text' => 'TEXT',
			'float' => $mysql ? 'DOUBLE' : 'REAL',
			'boolean' => $mysql ? 'BOOLEAN' : 'INTEGER',
			'blob' => 'BLOB',
			'string' => 'VARCHAR(' . $this->length($options['length'] ?? 255) . ')',
			default => throw new InvalidArgumentException('Unsupported column type.'),
		};
		if (array_key_exists('length', $options) && $type !== 'string') throw new InvalidArgumentException('Length applies to strings.');
		if (array_key_exists('collation', $options)) {
			if (!in_array($type, ['string', 'text'], true)) throw new InvalidArgumentException('Collation needs a text type.');
			$sql .= ($mysql ? ' CHARACTER SET utf8mb4 COLLATE ' : ' COLLATE ') . $this->collation($options['collation']);
		}
		if (($options['nullable'] ?? true) === false) $sql .= ' NOT NULL';
		if (array_key_exists('default', $options)) $sql .= ' DEFAULT ' . $this->db->literal($options['default']);
		if (array_key_exists('check', $options)) {
			$check = $options['check'];
			if (!is_array($check) || !array_is_list($check) || count($check) !== 2
				|| !in_array($check[0], ['=', '<>', '<', '<=', '>', '>='], true) || $check[1] === null) {
				throw new InvalidArgumentException('A check needs an allowed operator and a scalar value.');
			}
			$sql .= ' CHECK (' . $column . ' ' . $check[0] . ' ' . $this->db->literal($check[1]) . ')';
		}
		return $sql;
	}

	private function collation(mixed $value): string
	{
		$allowed = $this->db->driver() === 'sqlite'
			? ['BINARY', 'NOCASE', 'RTRIM'] : ['utf8mb4_unicode_ci', 'utf8mb4_general_ci', 'utf8mb4_bin'];
		if (!in_array($value, $allowed, true)) throw new InvalidArgumentException('Unsupported collation.');
		return $value;
	}

	private function length(mixed $n): int
	{
		if (!is_int($n) || $n < 1 || $n > 16383) throw new InvalidArgumentException('Invalid string length.');
		return $n;
	}

	private function quotedTable(string $name): string
	{
		return ($this->db->driver() === 'sqlite' ? 'main.' : '') . $this->db->identifier($name);
	}

	private function databaseName(string $name): string
	{
		if (in_array(strtolower($name), ['mysql', 'sys', 'performance_schema', 'information_schema'], true)) {
			throw new InvalidArgumentException('System database.');
		}
		return $this->db->identifier($name);
	}

	private function serverOnly(): void
	{
		if ($this->db->driver() !== 'mysql') throw new LogicException('This operation requires MariaDB or MySQL.');
	}

	private function run(string $sql): void
	{
		$this->db->execute($sql, []);
	}
}
