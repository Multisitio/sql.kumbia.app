<?php
declare(strict_types=1);

namespace KumbiaSQL;

use InvalidArgumentException;
use PDO;
use PDOStatement;
use RuntimeException;

final class PdoAdapter implements Adapter
{
	private string $driver;

	public function __construct(private PDO $pdo)
	{
		$this->driver = (string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
		if (!in_array($this->driver, ['sqlite', 'mysql'], true)) {
			throw new InvalidArgumentException('This PDO driver needs its own adapter.');
		}
		$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
		if ($this->driver === 'mysql') {
			$pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
		}
	}

	public function driver(): string
	{
		return $this->driver;
	}

	/** Encode a literal for DDL clauses where bind markers are not accepted. */
	public function literal(mixed $value): string
	{
		if ($value === null) return 'NULL';
		if (is_bool($value)) return $value ? '1' : '0';
		if (is_int($value)) return (string) $value;
		if (is_float($value) && is_finite($value)) return json_encode($value, JSON_THROW_ON_ERROR);
		if (is_string($value) && !str_contains($value, "\0")) {
			$quoted = $this->pdo->quote($value);
			if ($quoted !== false) return $quoted;
		}
		throw new InvalidArgumentException('Expected a finite scalar literal or null.');
	}

	public function identifier(string $name): string
	{
		if (!preg_match('/\A[A-Za-z_][A-Za-z0-9_]*\z/', $name)) {
			throw new InvalidArgumentException('Invalid SQL identifier.');
		}
		$quote = $this->driver === 'mysql' ? '`' : '"';
		return $quote . $name . $quote;
	}

	public function limit(string $sql, int $count, int $offset): string
	{
		return $sql . ' LIMIT ' . $count . ' OFFSET ' . $offset;
	}

	public function rows(string $sql, array $values): array
	{
		return $this->statement($sql, $values)->fetchAll(PDO::FETCH_ASSOC);
	}

	public function execute(string $sql, array $values): int
	{
		return $this->statement($sql, $values)->rowCount();
	}

	public function generatedKey(): string
	{
		$key = $this->pdo->lastInsertId();
		if ($key === false || $key === '' || $key === '0') {
			throw new RuntimeException('No generated key. Supply a primary key when creating the record.');
		}
		return $key;
	}

	private function statement(string $sql, array $values): PDOStatement
	{
		$stmt = $this->pdo->prepare($sql);
		foreach (array_values($values) as $index => $value) {
			$type = match (true) {
				$value === null => PDO::PARAM_NULL,
				is_bool($value) => PDO::PARAM_BOOL,
				is_int($value) => PDO::PARAM_INT,
				is_string($value), is_float($value) => PDO::PARAM_STR,
				default => throw new InvalidArgumentException('Bind scalar values or null.'),
			};
			$stmt->bindValue($index + 1, $value, $type);
		}
		$stmt->execute();
		return $stmt;
	}
}
