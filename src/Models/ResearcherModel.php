<?php

declare(strict_types=1);

namespace App\Models;

use App\Helpers\Paginator;
use PDO;

class ResearcherModel extends BaseModel
{
    /** Writable fields and their validation rules (see InputValidator). */
    public const FIELDS = [
        'first_name'     => ['type' => 'string', 'max' => 100, 'required' => true],
        'last_name'      => ['type' => 'string', 'max' => 100, 'required' => true],
        'nationality'    => ['type' => 'string', 'max' => 100, 'nullable' => true],
        'birth_year'     => ['type' => 'int', 'min' => -3000, 'max' => 2100, 'nullable' => true],
        'death_year'     => ['type' => 'int', 'min' => -3000, 'max' => 2100, 'nullable' => true],
        'specialization' => ['type' => 'string', 'max' => 150, 'nullable' => true],
        'active_from'    => ['type' => 'int', 'min' => -3000, 'max' => 2100, 'nullable' => true],
        'active_to'      => ['type' => 'int', 'min' => -3000, 'max' => 2100, 'nullable' => true],
        'bio'            => ['type' => 'string', 'max' => 5000, 'nullable' => true],
        'photo_url'      => ['type' => 'url', 'max' => 500, 'nullable' => true],
        'website_url'    => ['type' => 'url', 'max' => 500, 'nullable' => true],
    ];

    public const SORTABLE = [
        'researcher_id', 'first_name', 'last_name', 'nationality', 'specialization',
        'birth_year', 'death_year', 'active_from', 'active_to',
    ];

    /**
     * @param array{name?: string, specialization?: string, nationality?: string, active_in?: int} $filters
     * @return array{0: array<int, array<string, mixed>>, 1: int} [rows, total]
     */
    public function findAll(array $filters, string $sortBy, string $order, Paginator $paginator): array
    {
        $where = [];
        $params = [];

        if (isset($filters['name'])) {
            $where[] = "CONCAT(first_name, ' ', last_name) LIKE :name";
            $params['name'] = '%' . $filters['name'] . '%';
        }
        if (isset($filters['specialization'])) {
            $where[] = 'specialization LIKE :specialization';
            $params['specialization'] = '%' . $filters['specialization'] . '%';
        }
        if (isset($filters['nationality'])) {
            $where[] = 'nationality = :nationality';
            $params['nationality'] = $filters['nationality'];
        }
        if (isset($filters['active_in'])) {
            // Active in a given year: started on/before it and not finished before it.
            $where[] = 'active_from <= :active_in_from AND (active_to IS NULL OR active_to >= :active_in_to)';
            $params['active_in_from'] = $filters['active_in'];
            $params['active_in_to'] = $filters['active_in'];
        }

        $whereSql = $where === [] ? '' : 'WHERE ' . implode(' AND ', $where);

        $countStmt = $this->db->prepare("SELECT COUNT(*) FROM researchers $whereSql");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        // $sortBy and $order are validated against whitelists in the controller.
        $sql = "SELECT * FROM researchers $whereSql
                ORDER BY `$sortBy` $order, researcher_id ASC
                LIMIT :limit OFFSET :offset";
        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->bindValue('limit', $paginator->pageSize, PDO::PARAM_INT);
        $stmt->bindValue('offset', $paginator->offset(), PDO::PARAM_INT);
        $stmt->execute();

        return [$stmt->fetchAll(), $total];
    }

    /** @return array<string, mixed>|null */
    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM researchers WHERE researcher_id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    public function exists(int $id): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM researchers WHERE researcher_id = :id');
        $stmt->execute(['id' => $id]);

        return $stmt->fetchColumn() !== false;
    }

    /** @param array<string, mixed> $data */
    public function create(array $data): int
    {
        $data = self::only($data, self::FIELDS);
        $cols = array_keys($data);
        $sql = sprintf(
            'INSERT INTO researchers (%s) VALUES (%s)',
            implode(', ', array_map(static fn ($c) => "`$c`", $cols)),
            implode(', ', array_map(static fn ($c) => ":$c", $cols))
        );
        $this->db->prepare($sql)->execute($data);

        return (int) $this->db->lastInsertId();
    }

    /** @param array<string, mixed> $data */
    public function update(int $id, array $data): void
    {
        $data = self::only($data, self::FIELDS);
        if ($data === []) {
            return;
        }
        $sql = 'UPDATE researchers SET ' . $this->setClause($data) . ' WHERE researcher_id = :researcher_id';
        $this->db->prepare($sql)->execute($data + ['researcher_id' => $id]);
    }

    /** Links in the join tables are removed by ON DELETE CASCADE; shared rows stay. */
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM researchers WHERE researcher_id = :id');
        $stmt->execute(['id' => $id]);

        return $stmt->rowCount() > 0;
    }
}
