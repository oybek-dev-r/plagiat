<?php

namespace App\Core;

/**
 * Base active-record-ish model. Subclasses set $table and optionally $fillable.
 */
abstract class Model
{
    protected string $table;
    protected string $primaryKey = 'id';
    protected array $fillable = [];
    protected Database $db;

    public function __construct()
    {
        $this->db = Database::instance();
    }

    public function db(): Database
    {
        return $this->db;
    }

    public function all(string $orderBy = 'id', string $dir = 'DESC'): array
    {
        return $this->db->fetchAll("SELECT * FROM `{$this->table}` ORDER BY {$orderBy} {$dir}");
    }

    public function find(int $id): ?array
    {
        return $this->db->fetch(
            "SELECT * FROM `{$this->table}` WHERE {$this->primaryKey} = ? LIMIT 1",
            [$id]
        );
    }

    public function findBy(string $column, mixed $value): ?array
    {
        return $this->db->fetch(
            "SELECT * FROM `{$this->table}` WHERE {$column} = ? LIMIT 1",
            [$value]
        );
    }

    public function where(string $column, mixed $value, string $orderBy = 'id', string $dir = 'DESC'): array
    {
        return $this->db->fetchAll(
            "SELECT * FROM `{$this->table}` WHERE {$column} = ? ORDER BY {$orderBy} {$dir}",
            [$value]
        );
    }

    public function count(string $where = '', array $params = []): int
    {
        $sql = "SELECT COUNT(*) FROM `{$this->table}`";
        if ($where !== '') {
            $sql .= " WHERE {$where}";
        }
        return (int) $this->db->fetchColumn($sql, $params);
    }

    public function create(array $data): int
    {
        $data = $this->filterFillable($data);
        $columns = array_keys($data);
        $placeholders = array_map(fn($c) => ":$c", $columns);

        $sql = sprintf(
            'INSERT INTO `%s` (%s) VALUES (%s)',
            $this->table,
            implode(', ', $columns),
            implode(', ', $placeholders)
        );
        return $this->db->insert($sql, $data);
    }

    public function update(int $id, array $data): bool
    {
        $data = $this->filterFillable($data);
        if (empty($data)) {
            return false;
        }
        $set = implode(', ', array_map(fn($c) => "$c = :$c", array_keys($data)));
        $data[$this->primaryKey] = $id;

        $sql = "UPDATE `{$this->table}` SET {$set} WHERE {$this->primaryKey} = :{$this->primaryKey}";
        $this->db->run($sql, $data);
        return true;
    }

    public function delete(int $id): bool
    {
        $this->db->run("DELETE FROM `{$this->table}` WHERE {$this->primaryKey} = ?", [$id]);
        return true;
    }

    protected function filterFillable(array $data): array
    {
        if (empty($this->fillable)) {
            return $data;
        }
        return array_intersect_key($data, array_flip($this->fillable));
    }

    public function table(): string
    {
        return $this->table;
    }
}
