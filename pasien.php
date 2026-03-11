<?php
/**
 * @package    RumahSakit
 * Halaman Manajemen Pasien - CRUD lengkap
 */

require_once __DIR__ . '/autoload.php';

use RumahSakit\Helpers\{Session, Validator, Formatter, Response};
use RumahSakit\Models\PasienModel;

Session::requireLogin();

$model  = new PasienModel();
$action = $_GET['action'] ?? 'list';
$id     = (int)($_GET['id'] ?? 0);
$errors = [];
$data   = [];

// ── PROSES POST (Create / Update / Delete) ──
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';

    // DELETE
    if ($act === 'delete') {
        $did = (int)($_POST['id'] ?? 0);
        if ($model->delete($did)) {
            Response::redirect('pasien.php', 'success', 'Data pasien berhasil dihapus.');
        } else {
            Response::redirect('pasien.php', 'error', 'Gagal menghapus data pasien.');
        }
    }

    // CREATE / UPDATE
    $post = [
        'nama'           => Formatter::sanitize($_POST['nama'] ?? ''),
        'tanggal_lahir'  => $_POST['tanggal_lahir'] ?? '',
        'jenis_kelamin'  => $_POST['jenis_kelamin'] ?? '',
        'alamat'         => Formatter::sanitize($_POST['alamat'] ?? ''),
        'no_telp'        => Formatter::sanitize($_POST['no_telp'] ?? ''),
        'golongan_darah' => $_POST['golongan_darah'] ?? '',
        'status'         => $_POST['status'] ?? 'aktif',
    ];

    $validator = new Validator($post);
    $validator->required(['nama', 'tanggal_lahir', 'jenis_kelamin'])
              ->phone('no_telp');

    if ($validator->fails()) {
        $errors = $validator->getErrors();
        $action = ($act === 'update') ? 'edit' : 'create';
        $data   = $post;
        if ($act === 'update') $id = (int)($_POST['id'] ?? 0);
    } else {
        if ($act === 'create') {
            $post['no_rm'] = $model->generateNoRM();
            if ($model->create($post)) {
                Response::redirect('pasien.php', 'success', 'Pasien baru berhasil didaftarkan.');
            }
        } else {
            $editId = (int)($_POST['id'] ?? 0);
            if ($model->update($editId, $post)) {
                Response::redirect('pasien.php', 'success', 'Data pasien berhasil diperbarui.');
            }
        }
    }
}

// ── LOAD DATA untuk EDIT ──
if ($action === 'edit' && $id && empty($data)) {
    $found = $model->findById($id);
    if ($found) $data = $found;
    else Response::redirect('pasien.php', 'error', 'Data tidak ditemukan.');
}

// ── LIST dengan pencarian ──
$keyword = Formatter::sanitize($_GET['q'] ?? '');
$pasienList = $keyword ? $model->cariPasien($keyword) : $model->findAll();

// Flash
$flashMsg  = Session::get('flash_message', '');
$flashType = Session::get('flash_type', '');
Session::set('flash_message', ''); Session::set('flash_type', '');

// Array golongan darah (poin f - penggunaan array)
$golonganDarah = ['A', 'B', 'AB', 'O', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
$statusOptions = ['aktif' => 'Aktif', 'nonaktif' => 'Non-Aktif'];

include __DIR__ . '/views/layout_header.php';
?>

<div class="page-header">
    <div>
        <h1>Data Pasien</h1>
        <p>Kelola data registrasi dan informasi pasien</p>
    </div>
    <?php if ($action === 'list'): ?>
    <a href="pasien.php?action=create" class="btn-primary"><i class="fas fa-plus"></i> Daftar Pasien Baru</a>
    <?php endif; ?>
</div>

<?php if ($flashMsg): ?>
<div class="flash <?= $flashType ?>"><i class="fas fa-<?= $flashType==='success'?'check':'times' ?>-circle"></i> <?= htmlspecialchars($flashMsg) ?></div>
<?php endif; ?>

<!-- ── FORM CREATE / EDIT ── -->
<?php if ($action === 'create' || $action === 'edit'): ?>
<div class="form-card">
    <div class="form-card-header">
        <h3><i class="fas fa-<?= $action==='create'?'user-plus':'user-edit' ?>"></i>
            <?= $action==='create' ? 'Daftarkan Pasien Baru' : 'Edit Data Pasien' ?>
        </h3>
    </div>
    <form method="POST" class="form-body">
        <input type="hidden" name="action" value="<?= $action==='edit'?'update':'create' ?>">
        <?php if ($action === 'edit'): ?>
        <input type="hidden" name="id" value="<?= $id ?>">
        <?php endif; ?>

        <div class="form-row-2">
            <div class="form-group">
                <label>Nama Lengkap *</label>
                <input type="text" name="nama" value="<?= htmlspecialchars($data['nama']??'') ?>" placeholder="Nama lengkap pasien" class="<?= isset($errors['nama'])?'is-invalid':'' ?>">
                <?php if (isset($errors['nama'])): ?><span class="invalid-msg"><?= $errors['nama'] ?></span><?php endif; ?>
            </div>
            <div class="form-group">
                <label>Tanggal Lahir *</label>
                <input type="date" name="tanggal_lahir" value="<?= htmlspecialchars($data['tanggal_lahir']??'') ?>" class="<?= isset($errors['tanggal_lahir'])?'is-invalid':'' ?>">
                <?php if (isset($errors['tanggal_lahir'])): ?><span class="invalid-msg"><?= $errors['tanggal_lahir'] ?></span><?php endif; ?>
            </div>
        </div>

        <div class="form-row-3">
            <div class="form-group">
                <label>Jenis Kelamin *</label>
                <select name="jenis_kelamin" class="<?= isset($errors['jenis_kelamin'])?'is-invalid':'' ?>">
                    <option value="">-- Pilih --</option>
                    <option value="L" <?= ($data['jenis_kelamin']??'')==='L'?'selected':'' ?>>Laki-laki</option>
                    <option value="P" <?= ($data['jenis_kelamin']??'')==='P'?'selected':'' ?>>Perempuan</option>
                </select>
            </div>
            <div class="form-group">
                <label>Golongan Darah</label>
                <select name="golongan_darah">
                    <option value="">-- Pilih --</option>
                    <?php foreach ($golonganDarah as $gd): ?>
                    <option value="<?= $gd ?>" <?= ($data['golongan_darah']??'')===$gd?'selected':'' ?>><?= $gd ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>No. Telepon</label>
                <input type="text" name="no_telp" value="<?= htmlspecialchars($data['no_telp']??'') ?>" placeholder="08xxxxxxxxxx" class="<?= isset($errors['no_telp'])?'is-invalid':'' ?>">
                <?php if (isset($errors['no_telp'])): ?><span class="invalid-msg"><?= $errors['no_telp'] ?></span><?php endif; ?>
            </div>
        </div>

        <div class="form-row-2">
            <div class="form-group" style="grid-column:span 1">
                <label>Alamat</label>
                <textarea name="alamat" rows="3" placeholder="Alamat lengkap"><?= htmlspecialchars($data['alamat']??'') ?></textarea>
            </div>
            <div class="form-group">
                <label>Status</label>
                <select name="status">
                    <?php foreach ($statusOptions as $val => $lbl): ?>
                    <option value="<?= $val ?>" <?= ($data['status']??'aktif')===$val?'selected':'' ?>><?= $lbl ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="form-actions">
            <a href="pasien.php" class="btn-secondary"><i class="fas fa-arrow-left"></i> Batal</a>
            <button type="submit" class="btn-primary"><i class="fas fa-save"></i> <?= $action==='create'?'Daftarkan':'Simpan Perubahan' ?></button>
        </div>
    </form>
</div>

<!-- ── LIST ── -->
<?php else: ?>
<div class="card">
    <div class="card-toolbar">
        <form method="GET" class="search-form">
            <div class="search-wrap">
                <i class="fas fa-search"></i>
                <input type="text" name="q" value="<?= htmlspecialchars($keyword) ?>" placeholder="Cari nama, No. RM, atau telepon…">
            </div>
            <button type="submit" class="btn-primary">Cari</button>
            <?php if ($keyword): ?><a href="pasien.php" class="btn-secondary">Reset</a><?php endif; ?>
        </form>
        <div class="total-count"><strong><?= count($pasienList) ?></strong> pasien ditemukan</div>
    </div>

    <?php if (empty($pasienList)): ?>
    <div class="empty-state">
        <i class="fas fa-user-slash"></i>
        <p><?= $keyword ? 'Tidak ada hasil untuk "'.htmlspecialchars($keyword).'"' : 'Belum ada data pasien.' ?></p>
    </div>
    <?php else: ?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>No. RM</th>
                    <th>Nama Pasien</th>
                    <th>Umur / JK</th>
                    <th>Goldar</th>
                    <th>No. Telepon</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($pasienList as $p):
                // Penggunaan fungsi Formatter::hitungUmur (poin e)
                $umur = Formatter::hitungUmur($p['tanggal_lahir']);
            ?>
                <tr>
                    <td><span class="rm-badge"><?= htmlspecialchars($p['no_rm']) ?></span></td>
                    <td><strong><?= htmlspecialchars($p['nama']) ?></strong>
                        <div style="font-size:11px;color:#9aa"><?= Formatter::tanggal($p['tanggal_lahir']) ?></div>
                    </td>
                    <td><?= $umur ?> th / <?= $p['jenis_kelamin']==='L'?'<span style="color:#2980b9">L</span>':'<span style="color:#e91e8c">P</span>' ?></td>
                    <td><?= $p['golongan_darah'] ?: '-' ?></td>
                    <td><?= htmlspecialchars($p['no_telp'] ?: '-') ?></td>
                    <td>
                        <?php if ($p['status'] === 'aktif'): ?>
                        <span class="badge badge-success">Aktif</span>
                        <?php else: ?>
                        <span class="badge badge-warning">Non-Aktif</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="action-btns">
                            <a href="pasien.php?action=edit&id=<?= $p['id'] ?>" class="btn-icon btn-edit" title="Edit"><i class="fas fa-pen"></i></a>
                            <form method="POST" style="display:inline" onsubmit="return confirm('Yakin hapus pasien ini?')">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= $p['id'] ?>">
                                <button type="submit" class="btn-icon btn-delete" title="Hapus"><i class="fas fa-trash"></i></button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php include __DIR__ . '/views/layout_footer.php'; ?>
