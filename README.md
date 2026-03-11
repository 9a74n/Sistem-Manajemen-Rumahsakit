# SIMRS Sehat Bersama
## Sistem Informasi Manajemen Rumah Sakit
**Bahasa: PHP 8.x | Database: SQLite (via PDO) | External Library: Font Awesome, Google Fonts**

---

## 📁 Struktur Folder

```
rumahsakit/
├── index.php              ← Halaman Login
├── dashboard.php          ← Dashboard statistik
├── pasien.php             ← CRUD Data Pasien
├── dokter.php             ← CRUD Data Dokter
├── rekam_medis.php        ← CRUD Rekam Medis
├── obat.php               ← CRUD Data Obat
├── users.php              ← CRUD Manajemen User (admin only)
├── logout.php             ← Proses logout
├── autoload.php           ← PSR-4 Autoloader
│
├── config/
│   └── database.php       ← Konfigurasi database SQLite (Namespace: RumahSakit\Config)
│
├── models/
│   ├── BaseModel.php      ← Abstract class + Interface CrudInterface
│   └── Models.php         ← PasienModel, DokterModel, RekamMedisModel, ObatModel, UserModel
│
├── helpers/
│   └── Helpers.php        ← Session, Validator, Formatter, Response (Namespace: RumahSakit\Helpers)
│
├── views/
│   ├── layout_header.php  ← Template header + sidebar
│   └── layout_footer.php  ← Template footer
│
└── data/
    └── rumahsakit.db      ← File database SQLite (auto-generated)
```

---

## 🚀 Cara Menjalankan

### Persyaratan
- PHP >= 8.0
- Ekstensi PHP: PDO, PDO_SQLite, json

### Langkah Instalasi

1. **Copy folder** `rumahsakit/` ke direktori web server (htdocs / www)

2. **Jalankan server:**
   ```bash
   # Menggunakan PHP built-in server (dari folder rumahsakit)
   php -S localhost:8080
   ```

3. **Buka browser:** `http://localhost:8080`

4. **Login dengan akun default:**
   - Admin: `admin` / `admin123`
   - Staff: `staff1` / `staff123`

> Database SQLite (`data/rumahsakit.db`) akan otomatis dibuat beserta data sample.

---

## ✅ Pemenuhan Kriteria

| No | Kriteria | Implementasi |
|----|----------|-------------|
| a  | CRUD + Database | CRUD lengkap untuk Pasien, Dokter, Rekam Medis, Obat, User menggunakan SQLite via PDO |
| b  | Coding Guidelines | PSR-4 namespace, PHPDoc, penamaan konsisten, file terstruktur |
| c  | Interface I/O | Tampilan web lengkap dengan form input, tabel output, flash message |
| d  | Tipe data, syntax, percabangan, pengulangan | if/else, foreach, for, match, array di setiap file |
| e  | Prosedur/Fungsi/Method | `hitungUmur()`, `generateNoRM()`, `login()`, `stokRendah()`, dll |
| f  | Array | `$golonganDarah[]`, `$jenisObat[]`, `$spesialisasiList[]`, `statistikJenisKelamin()`, dll |
| g  | Simpan & baca file | SQLite database, data persisten di `data/rumahsakit.db` |
| h  | OOP: Hak akses, properties, inheritance, polymorphism, overloading, interface | `CrudInterface`, `BaseModel` (abstract), `PasienModel extends BaseModel`, override `findAll()`, `Session::hasRole()` |
| i  | 2+ Namespace/Package | `RumahSakit\Config`, `RumahSakit\Models`, `RumahSakit\Helpers` |
| j  | External Library | Font Awesome 6.5 (CDN), Google Fonts (DM Sans, Playfair Display) |
| k  | Basis Data | SQLite dengan 5 tabel: users, pasien, dokter, rekam_medis, obat |

---

## 🗄️ Skema Database

### Tabel `pasien`
| Kolom | Tipe | Keterangan |
|-------|------|-----------|
| id | INTEGER PK | Auto increment |
| no_rm | TEXT UNIQUE | Nomor rekam medis |
| nama | TEXT | Nama lengkap |
| tanggal_lahir | DATE | Tanggal lahir |
| jenis_kelamin | TEXT | L / P |
| alamat | TEXT | Alamat lengkap |
| no_telp | TEXT | Nomor telepon |
| golongan_darah | TEXT | A/B/AB/O |
| status | TEXT | aktif / nonaktif |

### Tabel `dokter`
| Kolom | Tipe | Keterangan |
|-------|------|-----------|
| id | INTEGER PK | Auto increment |
| no_sip | TEXT UNIQUE | Nomor Surat Izin Praktik |
| nama | TEXT | Nama dokter |
| spesialisasi | TEXT | Bidang spesialisasi |
| no_telp | TEXT | Nomor telepon |
| jadwal | TEXT | Jadwal praktik |
| status | TEXT | aktif / nonaktif |

### Tabel `rekam_medis`
| Kolom | Tipe | Keterangan |
|-------|------|-----------|
| id | INTEGER PK | Auto increment |
| pasien_id | INTEGER FK | Referensi ke pasien |
| dokter_id | INTEGER FK | Referensi ke dokter |
| tanggal_kunjungan | DATETIME | Waktu kunjungan |
| keluhan | TEXT | Keluhan pasien |
| diagnosis | TEXT | Diagnosis dokter |
| tindakan | TEXT | Tindakan medis |
| resep | TEXT | Resep obat |
| biaya | REAL | Biaya pengobatan |
| status | TEXT | selesai / proses / batal |

### Tabel `obat`
| Kolom | Tipe | Keterangan |
|-------|------|-----------|
| id | INTEGER PK | Auto increment |
| kode_obat | TEXT UNIQUE | Kode identifikasi |
| nama_obat | TEXT | Nama obat |
| jenis | TEXT | Jenis/kategori |
| stok | INTEGER | Jumlah stok |
| harga | REAL | Harga per satuan |
| satuan | TEXT | Tablet/Kapsul/dll |
| status | TEXT | tersedia / habis |

---

## 🔐 Sistem Hak Akses

- **Admin**: Akses penuh ke semua fitur termasuk Manajemen User
- **Staff**: Akses ke Pasien, Dokter, Rekam Medis, Obat (tanpa manajemen user)

---

*SIMRS Sehat Bersama — Program Praktik Pemrograman PHP*
