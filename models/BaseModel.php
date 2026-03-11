<?php
/**
 * @package    RumahSakit\Models
 */

namespace RumahSakit\Models;

use RumahSakit\Config\Database;

/**
 * Interface untuk operasi CRUD
 * Menerapkan interface (poin h)
 */
interface CrudInterface {
    public function findAll(): array;
    public function findById(int $id): ?array;
    public function create(array $data): bool;
    public function update(int $id, array $data): bool;
    public function delete(int $id): bool;
}

/**
 * Abstract Base Model - menerapkan inheritance (poin h)
 * Semua model mewarisi kelas ini
 */
abstract class BaseModel implements CrudInterface {
    protected \PDO $db;
    protected string $table;
    protected array $fillable = [];

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Mengambil semua data dari tabel
     * @return array
     */
    public function findAll(): array {
        $stmt = $this->db->query("SELECT * FROM {$this->table} ORDER BY id DESC");
        return $stmt->fetchAll();
    }

    /**
     * Mencari data berdasarkan ID
     * @param int $id
     * @return array|null
     */
    public function findById(int $id): ?array {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Membuat data baru (overloading via array data - poin h)
     * @param array $data
     * @return bool
     */
    public function create(array $data): bool {
        // Filter hanya kolom yang diizinkan (fillable)
        $filtered = array_intersect_key($data, array_flip($this->fillable));
        if (empty($filtered)) return false;

        $columns = implode(', ', array_keys($filtered));
        $placeholders = ':' . implode(', :', array_keys($filtered));
        $params = [];
        foreach ($filtered as $key => $value) {
            $params[":$key"] = $value;
        }

        $stmt = $this->db->prepare("INSERT INTO {$this->table} ($columns) VALUES ($placeholders)");
        return $stmt->execute($params);
    }

    /**
     * Update data berdasarkan ID
     * @param int $id
     * @param array $data
     * @return bool
     */
    public function update(int $id, array $data): bool {
        $filtered = array_intersect_key($data, array_flip($this->fillable));
        if (empty($filtered)) return false;

        $sets = [];
        $params = [':id' => $id];
        foreach ($filtered as $key => $value) {
            $sets[] = "$key = :$key";
            $params[":$key"] = $value;
        }
        $setStr = implode(', ', $sets);

        // Update timestamp jika ada kolom updated_at
        $cols = $this->db->query("PRAGMA table_info({$this->table})")->fetchAll();
        $colNames = array_column($cols, 'name');
        if (in_array('updated_at', $colNames)) {
            $setStr .= ", updated_at = CURRENT_TIMESTAMP";
        }

        $stmt = $this->db->prepare("UPDATE {$this->table} SET $setStr WHERE id = :id");
        return $stmt->execute($params);
    }

    /**
     * Hapus data berdasarkan ID
     * @param int $id
     * @return bool
     */
    public function delete(int $id): bool {
        $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    /**
     * Cari data dengan kondisi tertentu
     * @param string $column
     * @param mixed $value
     * @return array
     */
    public function findWhere(string $column, mixed $value): array {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE $column = :value ORDER BY id DESC");
        $stmt->execute([':value' => $value]);
        return $stmt->fetchAll();
    }

    /**
     * Hitung total data
     * @return int
     */
    public function count(): int {
        $stmt = $this->db->query("SELECT COUNT(*) as total FROM {$this->table}");
        return (int) $stmt->fetch()['total'];
    }

    /**
     * Pencarian data berdasarkan kata kunci
     * @param string $keyword
     * @param array $columns
     * @return array
     */
    public function search(string $keyword, array $columns): array {
        $conditions = [];
        $params = [];
        foreach ($columns as $i => $col) {
            $conditions[] = "$col LIKE :kw$i";
            $params[":kw$i"] = "%$keyword%";
        }
        $whereStr = implode(' OR ', $conditions);
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE $whereStr ORDER BY id DESC");
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Mendapatkan ID terakhir yang diinsert
     */
    public function lastInsertId(): string {
        return $this->db->lastInsertId();
    }
}
