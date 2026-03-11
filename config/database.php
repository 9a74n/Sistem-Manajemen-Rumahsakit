<?php
/**
 * @package    RumahSakit\Config
 * @author     Sistem Manajemen RS
 * @version    1.0.0
 */

namespace RumahSakit\Config;

/**
 * Kelas konfigurasi koneksi database SQLite
 */
class Database {
    private static ?Database $instance = null;
    private \PDO $connection;

    // Konstanta konfigurasi database
    private const DB_PATH = __DIR__ . '/../data/rumahsakit.db';

    private function __construct() {
        $this->connect();
    }

    /**
     * Singleton pattern - hanya satu koneksi database
     */
    public static function getInstance(): Database {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Membuat koneksi ke database SQLite
     */
    private function connect(): void {
        $dir = dirname(self::DB_PATH);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        try {
            $this->connection = new \PDO('sqlite:' . self::DB_PATH);
            $this->connection->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
            $this->connection->setAttribute(\PDO::ATTR_DEFAULT_FETCH_MODE, \PDO::FETCH_ASSOC);
            $this->initializeTables();
        } catch (\PDOException $e) {
            die("Koneksi database gagal: " . $e->getMessage());
        }
    }

    /**
     * Inisialisasi tabel-tabel database
     */
    private function initializeTables(): void {
        // Tabel users (autentikasi)
        $this->connection->exec("
            CREATE TABLE IF NOT EXISTS users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                username TEXT NOT NULL UNIQUE,
                password TEXT NOT NULL,
                role TEXT NOT NULL DEFAULT 'staff',
                nama_lengkap TEXT NOT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        ");

        // Tabel pasien
        $this->connection->exec("
            CREATE TABLE IF NOT EXISTS pasien (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                no_rm TEXT NOT NULL UNIQUE,
                nama TEXT NOT NULL,
                tanggal_lahir DATE NOT NULL,
                jenis_kelamin TEXT NOT NULL,
                alamat TEXT,
                no_telp TEXT,
                golongan_darah TEXT,
                status TEXT NOT NULL DEFAULT 'aktif',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        ");

        // Tabel dokter
        $this->connection->exec("
            CREATE TABLE IF NOT EXISTS dokter (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                no_sip TEXT NOT NULL UNIQUE,
                nama TEXT NOT NULL,
                spesialisasi TEXT NOT NULL,
                no_telp TEXT,
                jadwal TEXT,
                status TEXT NOT NULL DEFAULT 'aktif',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        ");

        // Tabel rekam medis
        $this->connection->exec("
            CREATE TABLE IF NOT EXISTS rekam_medis (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                pasien_id INTEGER NOT NULL,
                dokter_id INTEGER NOT NULL,
                tanggal_kunjungan DATETIME DEFAULT CURRENT_TIMESTAMP,
                keluhan TEXT NOT NULL,
                diagnosis TEXT,
                tindakan TEXT,
                resep TEXT,
                biaya REAL DEFAULT 0,
                status TEXT NOT NULL DEFAULT 'selesai',
                FOREIGN KEY (pasien_id) REFERENCES pasien(id),
                FOREIGN KEY (dokter_id) REFERENCES dokter(id)
            )
        ");

        // Tabel obat
        $this->connection->exec("
            CREATE TABLE IF NOT EXISTS obat (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                kode_obat TEXT NOT NULL UNIQUE,
                nama_obat TEXT NOT NULL,
                jenis TEXT NOT NULL,
                stok INTEGER NOT NULL DEFAULT 0,
                harga REAL NOT NULL DEFAULT 0,
                satuan TEXT NOT NULL,
                status TEXT NOT NULL DEFAULT 'tersedia',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        ");

        // Seed data awal jika kosong
        $this->seedInitialData();
    }

    /**
     * Seed data awal
     */
    private function seedInitialData(): void {
        $count = $this->connection->query("SELECT COUNT(*) as c FROM users")->fetch()['c'];
        if ($count == 0) {
            // Admin default
            $this->connection->exec("INSERT INTO users (username, password, role, nama_lengkap) VALUES 
                ('admin', '" . password_hash('admin123', PASSWORD_DEFAULT) . "', 'admin', 'Administrator'),
                ('staff1', '" . password_hash('staff123', PASSWORD_DEFAULT) . "', 'staff', 'Staff Pendaftaran')
            ");

            // Data dokter contoh
            $this->connection->exec("INSERT INTO dokter (no_sip, nama, spesialisasi, no_telp, jadwal) VALUES
                ('SIP-001', 'dr. Andi Wijaya, Sp.PD', 'Penyakit Dalam', '081234567890', 'Senin-Rabu 08:00-14:00'),
                ('SIP-002', 'dr. Sari Dewi, Sp.A', 'Anak', '081234567891', 'Selasa-Kamis 09:00-15:00'),
                ('SIP-003', 'dr. Budi Santoso, Sp.B', 'Bedah', '081234567892', 'Senin-Jumat 07:00-13:00')
            ");

            // Data pasien contoh
            $this->connection->exec("INSERT INTO pasien (no_rm, nama, tanggal_lahir, jenis_kelamin, alamat, no_telp, golongan_darah) VALUES
                ('RM-0001', 'Ahmad Fauzi', '1985-03-15', 'L', 'Jl. Merdeka No. 10, Jakarta', '08123456001', 'A'),
                ('RM-0002', 'Siti Rahayu', '1990-07-22', 'P', 'Jl. Sudirman No. 25, Bandung', '08123456002', 'B'),
                ('RM-0003', 'Hendra Gunawan', '1978-11-05', 'L', 'Jl. Diponegoro No. 8, Surabaya', '08123456003', 'O')
            ");

            // Data obat contoh
            $this->connection->exec("INSERT INTO obat (kode_obat, nama_obat, jenis, stok, harga, satuan) VALUES
                ('OBT-001', 'Paracetamol 500mg', 'Analgesik', 500, 2500, 'Tablet'),
                ('OBT-002', 'Amoxicillin 500mg', 'Antibiotik', 200, 8000, 'Kapsul'),
                ('OBT-003', 'Antasida Doen', 'Antasida', 150, 5000, 'Tablet'),
                ('OBT-004', 'Vitamin C 500mg', 'Vitamin', 300, 3000, 'Tablet')
            ");
        }
    }

    /**
     * Getter koneksi PDO
     */
    public function getConnection(): \PDO {
        return $this->connection;
    }
}
