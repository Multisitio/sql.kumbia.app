<?php
declare(strict_types=1);

namespace KumbiaSQL;

use InvalidArgumentException;
use LogicException;

abstract class Record
{
	protected const TABLE = '';
	protected const KEY = 'id';
	private static array $connections = [];
	private static array $schemas = [];
	private bool $deleted = false;

	final private function __construct(private Adapter $db, private array $data)
	{
	}

	final public static function connect(?Adapter $db): void
	{
		if ($db === null) unset(self::$connections[static::class]);
		else self::$connections[static::class] = $db;
	}

	final public static function admin(?Schema $schema): void
	{
		if ($schema === null) unset(self::$schemas[static::class]);
		else self::$schemas[static::class] = $schema;
	}

	final public static function addIndex(array $columns, bool $unique = false, ?string $name = null): string
	{
		return static::structure()->addIndex($columns, $unique, $name);
	}

	final public static function delIndex(string $name): void
	{
		static::structure()->delIndex($name);
	}

	final public static function indexes(): array
	{
		return static::structure()->indexes();
	}

	private static function structure(): TableSchema
	{
		$schema = self::$schemas[static::class] ?? throw new LogicException('Configure an admin schema for this model.');
		return $schema->table(static::TABLE);
	}

	private static function connection(): Adapter
	{
		return self::$connections[static::class] ?? throw new LogicException('Connect this model first.');
	}

	private static function builder(Adapter $db): Query
	{
		return new Query($db, static::TABLE, static::KEY, static fn (array $row) => new static($db, $row));
	}

	final public static function where(string $column, mixed $value): Query
	{
		return static::builder(static::connection())->where($column, $value);
	}

	/** @return static[] */
	final public static function all(): array
	{
		return static::builder(static::connection())->all();
	}

	final public static function row(int|string|null $value = null, ?string $column = null): ?static
	{
		return static::builder(static::connection())->row($value, $column);
	}

	final public static function add(array $data): static
	{
		$db = static::connection();
		if (!$data) throw new InvalidArgumentException('Supply at least one column.');
		if (array_key_exists(static::KEY, $data) && !is_int($data[static::KEY]) && !is_string($data[static::KEY])) {
			throw new InvalidArgumentException('The primary key must be an integer or string.');
		}
		$columns = array_map($db->identifier(...), array_keys($data));
		$parameters = implode(', ', array_fill(0, count($columns), '?'));
		$table = $db->identifier(static::TABLE);
		$insert = static function () use ($db, $table, $columns, $parameters, $data): static {
			$db->execute("INSERT INTO $table (" . implode(', ', $columns) . ") VALUES ($parameters)", array_values($data));
			$key = $data[static::KEY] ?? $db->generatedKey();
			return static::builder($db)->row($key) ?? throw new LogicException('Could not reload the inserted record.');
		};
		return $db instanceof PdoAdapter ? $db->insertAndReload($insert) : $insert();
	}

	final public function col(string $column): mixed
	{
		if (!array_key_exists($column, $this->data)) throw new InvalidArgumentException('Unknown column.');
		return $this->data[$column];
	}

	final public function toArray(): array
	{
		return $this->data;
	}

	final public function upd(array $changes): void
	{
		if (array_key_exists(static::KEY, $changes)) throw new InvalidArgumentException('Cannot change the primary key.');
		$key = $this->key();
		if (!$changes) return;
		$set = array_map(fn ($column) => $this->db->identifier($column) . ' = ?', array_keys($changes));
		$this->db->execute('UPDATE ' . $this->db->identifier(static::TABLE) . ' SET ' . implode(', ', $set)
			. ' WHERE ' . $this->db->identifier(static::KEY) . ' = ?', [...array_values($changes), $key]);
		$fresh = static::builder($this->db)->row($key) ?? throw new LogicException('The record no longer exists.');
		$this->data = $fresh->data;
	}

	final public function del(): bool
	{
		$key = $this->key();
		$affected = $this->db->execute('DELETE FROM ' . $this->db->identifier(static::TABLE)
			. ' WHERE ' . $this->db->identifier(static::KEY) . ' = ?', [$key]);
		$this->deleted = true;
		return $affected > 0;
	}

	private function key(): int|string
	{
		if ($this->deleted) throw new LogicException('The record has been deleted.');
		$key = $this->data[static::KEY] ?? null;
		if (!is_int($key) && !is_string($key)) throw new LogicException('The record has no primary key.');
		return $key;
	}
}
