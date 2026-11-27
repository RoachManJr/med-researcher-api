<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Base for resources that are shared between researchers through a join table
 * (sites, publications, institutions).
 *
 * - The shared row lives in TABLE (primary key PK).
 * - The researcher <-> row link lives in JOIN_TABLE, with extra LINK_FIELDS
 *   (e.g. role, start_year) describing that researcher's involvement.
 */
abstract class LinkedResourceModel extends BaseModel
{
    /** Shared table name, e.g. "sites". */
    public const TABLE = '';
    /** Primary key of the shared table, e.g. "site_id". */
    public const PK = '';
    /** Join table name, e.g. "researcher_site". */
    public const JOIN_TABLE = '';
    /** Writable fields of the shared row (validation spec). */
    public const FIELDS = [];
    /** Writable fields of the link row (validation spec). */
    public const LINK_FIELDS = [];
    /** ORDER BY for nested listings. */
    public const ORDER_BY = '';
    /** Singular name used in messages, e.g. "site". */
    public const LABEL = '';
    /** Fields to cast to float in output (MySQL returns DECIMAL as string). */
    protected const FLOAT_FIELDS = [];

    /** @return array<int, array<string, mixed>> */
    public function findForResearcher(int $researcherId): array
    {
        $stmt = $this->db->prepare($this->selectSql() . ' WHERE l.researcher_id = :rid ORDER BY ' . static::ORDER_BY);
        $stmt->execute(['rid' => $researcherId]);

        return array_map([$this, 'castRow'], $stmt->fetchAll());
    }

    /** @return array<string, mixed>|null */
    public function findLink(int $researcherId, int $itemId): ?array
    {
        $stmt = $this->db->prepare($this->selectSql() . ' WHERE l.researcher_id = :rid AND t.' . static::PK . ' = :id');
        $stmt->execute(['rid' => $researcherId, 'id' => $itemId]);
        $row = $stmt->fetch();

        return $row === false ? null : $this->castRow($row);
    }

    public function exists(int $itemId): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM ' . static::TABLE . ' WHERE ' . static::PK . ' = :id');
        $stmt->execute(['id' => $itemId]);

        return $stmt->fetchColumn() !== false;
    }

    public function linkExists(int $researcherId, int $itemId): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM ' . static::JOIN_TABLE . ' WHERE researcher_id = :rid AND ' . static::PK . ' = :id');
        $stmt->execute(['rid' => $researcherId, 'id' => $itemId]);

        return $stmt->fetchColumn() !== false;
    }

    /** @param array<string, mixed> $data */
    public function createResource(array $data): int
    {
        $data = self::only($data, static::FIELDS);
        $this->insert(static::TABLE, $data);

        return (int) $this->db->lastInsertId();
    }

    /** @param array<string, mixed> $data */
    public function updateResource(int $itemId, array $data): void
    {
        $data = self::only($data, static::FIELDS);
        if ($data === []) {
            return;
        }
        $sql = 'UPDATE ' . static::TABLE . ' SET ' . $this->setClause($data) . ' WHERE ' . static::PK . ' = :pk_value';
        $this->db->prepare($sql)->execute($data + ['pk_value' => $itemId]);
    }

    /** @param array<string, mixed> $linkData */
    public function createLink(int $researcherId, int $itemId, array $linkData): void
    {
        $data = self::only($linkData, static::LINK_FIELDS) + ['researcher_id' => $researcherId, static::PK => $itemId];
        $this->insert(static::JOIN_TABLE, $data);
    }

    /** @param array<string, mixed> $linkData */
    public function updateLink(int $researcherId, int $itemId, array $linkData): void
    {
        $data = self::only($linkData, static::LINK_FIELDS);
        if ($data === []) {
            return;
        }
        $sql = 'UPDATE ' . static::JOIN_TABLE . ' SET ' . $this->setClause($data)
            . ' WHERE researcher_id = :rid_value AND ' . static::PK . ' = :pk_value';
        $this->db->prepare($sql)->execute($data + ['rid_value' => $researcherId, 'pk_value' => $itemId]);
    }

    /** Removes only the link; the shared row stays for other researchers. */
    public function deleteLink(int $researcherId, int $itemId): bool
    {
        $stmt = $this->db->prepare('DELETE FROM ' . static::JOIN_TABLE . ' WHERE researcher_id = :rid AND ' . static::PK . ' = :id');
        $stmt->execute(['rid' => $researcherId, 'id' => $itemId]);

        return $stmt->rowCount() > 0;
    }

    public function beginTransaction(): void
    {
        $this->db->beginTransaction();
    }

    public function commit(): void
    {
        $this->db->commit();
    }

    public function rollBack(): void
    {
        if ($this->db->inTransaction()) {
            $this->db->rollBack();
        }
    }

    private function selectSql(): string
    {
        $linkCols = implode(', ', array_map(static fn ($c) => "l.`$c`", array_keys(static::LINK_FIELDS)));

        return 'SELECT t.*, ' . $linkCols . ' FROM ' . static::TABLE . ' t'
            . ' JOIN ' . static::JOIN_TABLE . ' l ON l.' . static::PK . ' = t.' . static::PK;
    }

    /** @param array<string, mixed> $data */
    private function insert(string $table, array $data): void
    {
        $cols = array_keys($data);
        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES (%s)',
            $table,
            implode(', ', array_map(static fn ($c) => "`$c`", $cols)),
            implode(', ', array_map(static fn ($c) => ":$c", $cols))
        );
        $this->db->prepare($sql)->execute($data);
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function castRow(array $row): array
    {
        foreach (static::FLOAT_FIELDS as $field) {
            if (isset($row[$field])) {
                $row[$field] = (float) $row[$field];
            }
        }

        return $row;
    }
}
