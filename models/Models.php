<?php
/**
 * @package    RumahSakit\Models
 * Model-model yang mewarisi BaseModel (inheritance & polymorphism)
 */

namespace RumahSakit\Models;

/**
 * Model Pasien - mewarisi BaseModel (inheritance poin h)
 */
class PasienModel extends BaseModel {
    protected string $table = 'pasien';
    protected array $fillable = [
        'no_rm', 'nama', 'tanggal_lahir', 'jenis_kelamin',
        'alamat', 'no_telp', 'golongan_darah', 'status'
    ];

    /**
     * Polymorphism: override findAll() untuk menambah info umur
     */
    public function findAll(): array {
        $stmt = $this->db->query("
            SELECT *, 
            CAST((julianday('now') - julianday(tanggal_lahir)) / 365 AS INTEGER) as umur
            FROM {$this->table} ORDER BY id DESC
        ");
        return $stmt->fetchAll();
    }

    /**
     * Generate nomor RM otomatis
     */
    public function generateNoRM(): string {
        $count = $this->count();
        return 'RM-' . str_pad($count + 1, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Cari pasien berdasarkan keyword (nama atau no_rm)
     */
    public function cariPasien(string $keyword): array {
        return $this->search($keyword, ['nama', 'no_rm', 'no_telp']);
    }

    /**
     * Statistik pasien per jenis kelamin
     * Menggunakan array (poin f)
     */
    public function statistikJenisKelamin(): array {
        $result = ['L' => 0, 'P' => 0];
        $stmt = $this->db->query("SELECT jenis_kelamin, COUNT(*) as total FROM pasien GROUP BY jenis_kelamin");
        foreach ($stmt->fetchAll() as $row) {
            $result[$row['jenis_kelamin']] = (int)$row['total'];
        }
        return $result;
    }
}

/**
 * Model Dokter - mewarisi BaseModel (inheritance poin h)
 */
class DokterModel extends BaseModel {
    protected string $table = 'dokter';
    protected array $fillable = [
        'no_sip', 'nama', 'spesialisasi', 'no_telp', 'jadwal', 'status'
    ];

    /**
     * Polymorphism: override findAll() untuk tampilan lebih lengkap
     */
    public function findAll(): array {
        $stmt = $this->db->query("
            SELECT d.*, COUNT(rm.id) as total_pasien
            FROM dokter d
            LEFT JOIN rekam_medis rm ON d.id = rm.dokter_id
            GROUP BY d.id
            ORDER BY d.id DESC
        ");
        return $stmt->fetchAll();
    }

    /**
     * Dapatkan daftar spesialisasi unik
     * @return array
     */
    public function getSpesialisasi(): array {
        $stmt = $this->db->query("SELECT DISTINCT spesialisasi FROM dokter WHERE status='aktif' ORDER BY spesialisasi");
        return array_column($stmt->fetchAll(), 'spesialisasi');
    }

    /**
     * Cari dokter aktif
     */
    public function getDokterAktif(): array {
        return $this->findWhere('status', 'aktif');
    }
}

/**
 * Model Rekam Medis - mewarisi BaseModel (inheritance poin h)
 */
class RekamMedisModel extends BaseModel {
    protected string $table = 'rekam_medis';
    protected array $fillable = [
        'pasien_id', 'dokter_id', 'keluhan', 'diagnosis',
        'tindakan', 'resep', 'biaya', 'status'
    ];

    /**
     * Polymorphism: override findAll() dengan JOIN
     */
    public function findAll(): array {
        $stmt = $this->db->query("
            SELECT rm.*, p.nama as nama_pasien, p.no_rm,
                   d.nama as nama_dokter, d.spesialisasi
            FROM rekam_medis rm
            JOIN pasien p ON rm.pasien_id = p.id
            JOIN dokter d ON rm.dokter_id = d.id
            ORDER BY rm.id DESC
        ");
        return $stmt->fetchAll();
    }

    /**
     * Rekam medis berdasarkan pasien
     */
    public function getByPasien(int $pasienId): array {
        $stmt = $this->db->prepare("
            SELECT rm.*, d.nama as nama_dokter, d.spesialisasi
            FROM rekam_medis rm
            JOIN dokter d ON rm.dokter_id = d.id
            WHERE rm.pasien_id = :id
            ORDER BY rm.tanggal_kunjungan DESC
        ");
        $stmt->execute([':id' => $pasienId]);
        return $stmt->fetchAll();
    }

    /**
     * Total pendapatan
     */
    public function totalPendapatan(): float {
        $stmt = $this->db->query("SELECT SUM(biaya) as total FROM rekam_medis WHERE status='selesai'");
        return (float)($stmt->fetch()['total'] ?? 0);
    }

    /**
     * Statistik kunjungan 7 hari terakhir
     * Mengembalikan array (poin f)
     */
    public function statistikMingguan(): array {
        $stmt = $this->db->query("
            SELECT DATE(tanggal_kunjungan) as tanggal, COUNT(*) as total
            FROM rekam_medis
            WHERE tanggal_kunjungan >= DATE('now', '-7 days')
            GROUP BY DATE(tanggal_kunjungan)
            ORDER BY tanggal ASC
        ");
        return $stmt->fetchAll();
    }
}

/**
 * Model Obat - mewarisi BaseModel (inheritance poin h)
 */
class ObatModel extends BaseModel {
    protected string $table = 'obat';
    protected array $fillable = [
        'kode_obat', 'nama_obat', 'jenis', 'stok', 'harga', 'satuan', 'status'
    ];

    /**
     * Generate kode obat otomatis
     */
    public function generateKodeObat(): string {
        $count = $this->count();
        return 'OBT-' . str_pad($count + 1, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Obat dengan stok rendah (di bawah 50)
     * Menggunakan array (poin f)
     */
    public function stokRendah(): array {
        $stmt = $this->db->query("SELECT * FROM obat WHERE stok < 50 AND status='tersedia' ORDER BY stok ASC");
        return $stmt->fetchAll();
    }

    /**
     * Cari obat berdasarkan nama atau kode
     */
    public function cariObat(string $keyword): array {
        return $this->search($keyword, ['nama_obat', 'kode_obat', 'jenis']);
    }
}

/**
 * Model User - mewarisi BaseModel (inheritance poin h)
 */
class UserModel extends BaseModel {
    protected string $table = 'users';
    protected array $fillable = ['username', 'password', 'role', 'nama_lengkap'];

    /**
     * Login user - autentikasi
     * @param string $username
     * @param string $password
     * @return array|null
     */
    public function login(string $username, string $password): ?array {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE username = :username");
        $stmt->execute([':username' => $username]);
        $user = $stmt->fetch();

        // Percabangan if-else untuk validasi login (poin d)
        if ($user && password_verify($password, $user['password'])) {
            return $user;
        } else {
            return null;
        }
    }
}
