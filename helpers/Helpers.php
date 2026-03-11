<?php
/**
 * @package    RumahSakit\Helpers
 * Namespace kedua untuk helper dan utility (poin i)
 */

namespace RumahSakit\Helpers;

/**
 * Kelas Session - mengelola sesi pengguna
 */
class Session {
    /**
     * Mulai session
     */
    public static function start(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    /**
     * Set nilai session
     */
    public static function set(string $key, mixed $value): void {
        self::start();
        $_SESSION[$key] = $value;
    }

    /**
     * Get nilai session
     */
    public static function get(string $key, mixed $default = null): mixed {
        self::start();
        return $_SESSION[$key] ?? $default;
    }

    /**
     * Hapus session
     */
    public static function destroy(): void {
        self::start();
        session_destroy();
    }

    /**
     * Cek apakah user sudah login
     */
    public static function isLoggedIn(): bool {
        self::start();
        return isset($_SESSION['user_id']);
    }

    /**
     * Redirect jika belum login
     */
    public static function requireLogin(): void {
        if (!self::isLoggedIn()) {
            header('Location: index.php');
            exit;
        }
    }

    /**
     * Cek role user
     */
    public static function hasRole(string $role): bool {
        return self::get('user_role') === $role;
    }
}

/**
 * Kelas Validator - validasi input data
 */
class Validator {
    private array $errors = [];
    private array $data = [];

    public function __construct(array $data) {
        $this->data = $data;
    }

    /**
     * Validasi field wajib diisi
     */
    public function required(array $fields): self {
        // Pengulangan foreach (poin d)
        foreach ($fields as $field) {
            if (empty($this->data[$field])) {
                $this->errors[$field] = ucfirst(str_replace('_', ' ', $field)) . ' wajib diisi';
            }
        }
        return $this;
    }

    /**
     * Validasi panjang minimum
     */
    public function minLength(string $field, int $min): self {
        if (!empty($this->data[$field]) && strlen($this->data[$field]) < $min) {
            $this->errors[$field] = ucfirst($field) . " minimal $min karakter";
        }
        return $this;
    }

    /**
     * Validasi format nomor telepon
     */
    public function phone(string $field): self {
        if (!empty($this->data[$field])) {
            $phone = preg_replace('/[^0-9]/', '', $this->data[$field]);
            // If-else percabangan (poin d)
            if (strlen($phone) < 10 || strlen($phone) > 13) {
                $this->errors[$field] = 'Format nomor telepon tidak valid';
            }
        }
        return $this;
    }

    /**
     * Validasi angka positif
     */
    public function numeric(string $field): self {
        if (!empty($this->data[$field]) && !is_numeric($this->data[$field])) {
            $this->errors[$field] = ucfirst($field) . ' harus berupa angka';
        }
        return $this;
    }

    public function passes(): bool { return empty($this->errors); }
    public function fails(): bool { return !empty($this->errors); }
    public function getErrors(): array { return $this->errors; }
    public function firstError(): string { return reset($this->errors) ?: ''; }
}

/**
 * Kelas Formatter - format tampilan data
 */
class Formatter {
    /**
     * Format mata uang Rupiah
     */
    public static function rupiah(float $amount): string {
        return 'Rp ' . number_format($amount, 0, ',', '.');
    }

    /**
     * Format tanggal ke format Indonesia
     */
    public static function tanggal(string $date): string {
        if (empty($date)) return '-';
        $bulan = [
            1=>'Januari', 2=>'Februari', 3=>'Maret', 4=>'April',
            5=>'Mei', 6=>'Juni', 7=>'Juli', 8=>'Agustus',
            9=>'September', 10=>'Oktober', 11=>'November', 12=>'Desember'
        ];
        $d = date_create($date);
        if (!$d) return $date;
        $tgl = date_format($d, 'j');
        $bln = (int) date_format($d, 'n');
        $thn = date_format($d, 'Y');
        return "$tgl {$bulan[$bln]} $thn";
    }

    /**
     * Format datetime
     */
    public static function datetime(string $datetime): string {
        if (empty($datetime)) return '-';
        $d = date_create($datetime);
        return $d ? date_format($d, 'd/m/Y H:i') : $datetime;
    }

    /**
     * Sanitasi input untuk keamanan (mencegah XSS)
     */
    public static function sanitize(string $input): string {
        return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
    }

    /**
     * Fungsi hitung umur dari tanggal lahir (poin e - fungsi)
     */
    public static function hitungUmur(string $tanggalLahir): int {
        $lahir = new \DateTime($tanggalLahir);
        $sekarang = new \DateTime();
        $interval = $lahir->diff($sekarang);
        return $interval->y;
    }

    /**
     * Truncate teks panjang
     */
    public static function truncate(string $text, int $length = 50): string {
        if (strlen($text) <= $length) return $text;
        return substr($text, 0, $length) . '...';
    }
}

/**
 * Kelas Response - mengelola response JSON (untuk AJAX)
 */
class Response {
    /**
     * Kirim response sukses
     */
    public static function success(string $message, array $data = []): void {
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'message' => $message, 'data' => $data]);
        exit;
    }

    /**
     * Kirim response error
     */
    public static function error(string $message, int $code = 400): void {
        header('Content-Type: application/json');
        http_response_code($code);
        echo json_encode(['success' => false, 'message' => $message]);
        exit;
    }

    /**
     * Redirect dengan pesan flash
     */
    public static function redirect(string $url, string $type = 'success', string $message = ''): void {
        if ($message) {
            Session::set('flash_type', $type);
            Session::set('flash_message', $message);
        }
        header("Location: $url");
        exit;
    }
}
