<?php
declare(strict_types=1);

namespace KumbiaSQL;

use Closure;
use InvalidArgumentException;

final class Query
{
	private array $conditions = [];
	private array $values = [];
	private array $order = [];
	private ?int $count = null;
	private int $offset = 0;

	/** @internal */
	public function __construct(private Adapter $db, private string $table, private string $key, private Closure $hydrate)
	{
	}

	public function where(string $column, mixed $value): self
	{
		$query = clone $this;
		$column = $this->db->identifier($column);
		$query->conditions[] = $column . ($value === null ? ' IS NULL' : ' = ?');
		if ($value !== null) $query->values[] = $value;
		return $query;
	}

	public function orderBy(string $column, string $direction = 'ASC'): self
	{
		$direction = strtoupper($direction);
		if (!in_array($direction, ['ASC', 'DESC'], true)) {
			throw new InvalidArgumentException('Order direction must be ASC or DESC.');
		}
		$query = clone $this;
		$query->order[] = $this->db->identifier($column) . ' ' . $direction;
		return $query;
	}

	public function limit(int $count, int $offset = 0): self
	{
		if ($count < 1 || $offset < 0) throw new InvalidArgumentException('Invalid limit or offset.');
		$query = clone $this;
		$query->count = $count;
		$query->offset = $offset;
		return $query;
	}

	/** Counts all filtered rows, without applying ordering or pagination. */
	public function count(): int
	{
		$rows = $this->db->rows('SELECT COUNT(*) AS total' . $this->from(), $this->values);
		return (int) $rows[0]['total'];
	}

	private function from(): string
	{
		$sql = ' FROM ' . $this->db->identifier($this->table);
		return $this->conditions ? $sql . ' WHERE ' . implode(' AND ', $this->conditions) : $sql;
	}

	private function select(string $fields): array
	{
		$sql = 'SELECT ' . $fields . $this->from();
		$order = $this->order ?: [$this->db->identifier($this->key) . ' ASC'];
		$sql .= ' ORDER BY ' . implode(', ', $order);
		if ($this->count !== null) $sql = $this->db->limit($sql, $this->count, $this->offset);
		return $this->db->rows($sql, $this->values);
	}

	/** @return Record[] */
	public function all(): array
	{
		return array_map($this->hydrate, $this->select('*'));
	}

	public function row(int|string|null $value = null, ?string $column = null): ?Record
	{
		$query = $column !== null || $value !== null ? $this->where($column ?? $this->key, $value) : $this;
		$row = $query->limit(1, $query->offset)->select('*')[0] ?? null;
		return $row === null ? null : ($query->hydrate)($row);
	}

	public function col(string $column): mixed
	{
		$row = $this->limit(1, $this->offset)->select($this->db->identifier($column))[0] ?? null;
		return $row === null ? null : array_values($row)[0];
	}
}
