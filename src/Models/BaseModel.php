<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

abstract class BaseModel
{
    public function __construct(protected PDO $db)
    {
    }

    /**
     * Builds "col1 = :col1, col2 = :col2" for an UPDATE. Column names come from
     * the model's field spec (a whitelist), never directly from user input.
     *
     * @param array<string, mixed> $data
     */
    protected function setClause(array $data): string
    {
        return implode(', ', array_map(static fn (string $col): string => "`$col` = :$col", array_keys($data)));
    }

    /**
     * Keeps only keys that exist in the given spec.
     *
     * @param array<string, mixed> $data
     * @param array<string, mixed> $spec
     * @return array<string, mixed>
     */
    protected static function only(array $data, array $spec): array
    {
        return array_intersect_key($data, $spec);
    }
}
