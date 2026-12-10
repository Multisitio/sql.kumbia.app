<?php
declare(strict_types=1);

namespace KumbiaSQL;

interface Adapter
{
	public function identifier(string $name): string;

	public function limit(string $sql, int $count, int $offset): string;

	public function rows(string $sql, array $values): array;

	public function execute(string $sql, array $values): int;

	public function generatedKey(): string;
}
