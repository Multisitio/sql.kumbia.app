<?php
declare(strict_types=1);

namespace KumbiaSQL;

use InvalidArgumentException;

final class TableSchema
{
	/** @internal Use Schema::table(). */
	public function __construct(private Schema $schema, private string $name)
	{
	}

	public function cols(): array
	{
		return $this->schema->cols($this->name);
	}

	public function addCol(string $name, string|array $definition): void
	{
		$this->schema->addCol($this->name, $name, $definition);
	}

	public function renCol(string $name, string $to): void
	{
		$this->schema->renCol($this->name, $name, $to);
	}

	public function modCol(string $name, string $to, string|array $definition): void
	{
		$this->schema->modCol($this->name, $name, $to, $definition);
	}

	public function delCol(string $name): void
	{
		$this->schema->delCol($this->name, $name);
	}

	public function renTable(string $to): self
	{
		$this->schema->renTable($this->name, $to);
		return $this->schema->table($to);
	}

	public function delTable(): void
	{
		$this->schema->delTable($this->name);
	}

	public function indexes(): array
	{
		return $this->schema->indexes($this->name);
	}

	public function addIndex(array $columns, bool $unique = false, ?string $name = null): string
	{
		if (!$columns) throw new InvalidArgumentException('An index needs at least one column.');
		foreach ($columns as $column) {
			if (!is_string($column) || !preg_match('/\A[A-Za-z_][A-Za-z0-9_]*\z/', $column)) {
				throw new InvalidArgumentException('Invalid index column.');
			}
		}
		if ($name === null) {
			$name = $this->name . '_' . implode('_', $columns) . ($unique ? '_unique' : '');
			if (strlen($name) > 64 || count($columns) > 1) {
				$hash = substr(hash('sha256', serialize([$this->name, array_values($columns), $unique])), 0, 12);
				$name = substr($name, 0, 51) . '_' . $hash;
			}
		}
		$this->schema->addIndex($this->name, $name, $columns, $unique);
		return $name;
	}

	public function delIndex(string $name): void
	{
		$this->schema->delIndex($this->name, $name);
	}
}
