<?php
/**
 * @package    RumahSakit
 * Halaman Rekam Medis
 */

require_once __DIR__ . '/autoload.php';

use RumahSakit\Helpers\{Session, Validator, Formatter, Response};
use RumahSakit\Models\{RekamMedisModel, PasienModel, DokterModel};

Session::requireLogin();

$model        = new RekamMedisModel();
$pasienModel  = new PasienModel();
$dokterModel  = new DokterModel();
$action       = $_GET['action'] ?? 'list';
$id           = (int)($_GET['id'] ?? 0);
$errors       = [];
$data         = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';
    if ($act === 'delete') {
        $model->delete((int)$_POST['id'])
            ? Response::redirect('rekam_medis.php', 'success', 'Rekam medis berhasil dihapus.')
            : Response::redirect('rekam_medis.php', 'error', 'Gagal menghapus rekam medis.');
    }
    $post = [
        'pasien_id'  => (int)($_POST['pasien_id'] ?? 0),
        'dokter_id'  => (int)($_POST['dokter_id'] ?? 0),
        'keluhan'    => Formatter::sanitize($_POST['keluhan'] ?? ''),
        'diagnosis'  => Formatter::sanitize($_POST['diagnosis'] ?? ''),
        'tindakan'   => Formatter::sanitize($_POST['tindakan'] ?? ''),
        'resep'      => Formatter::sanitize($_POST['resep'] ?? ''),
        'biaya'      => (float)($_POST['biaya'] ?? 0),
        'status'     => $_POST['status'] ?? 'selesai',
    ];
    $v = new Validator($post);
    $v->required(['keluhan'])->numeric('biaya');
    if ($post['pasien_id'] <= 0) $errors['pasien_id'] = 'Pilih pasien terlebih dahulu';
    if ($post['dokter_id'] <= 0) $errors['dokter_id'] = 'Pilih dokter terlebih dahulu';
    if ($v->fails()) $errors = array_merge($errors, $v->getErrors());

    // If-else percabangan (poin d)
    if (!empty($errors)) {
        $action = ($act === 'update') ? 'edit' : 'create';
        $data   = $post;
        if ($act === 'update') $id = (int)($_POST['id'] ?? 0);
    } else {
        if ($act === 'create') {
            $model->create($post)
                ? Response::redirect('rekam_medis.php', 'success', 'Rekam medis berhasil disimpan.')
                : Response::redirect('rekam_medis.php', 'error', 'Gagal menyimpan rekam medis.');
        } else {
            $model->update((int)$_POST['id'], $post)
                ? Response::redirect('rekam_medis.php', 'success', 'Rekam medis berhasil diperbarui.')
                : Response::redirect('rekam_medis.php', 'error', 'Gagal memperbarui rekam medis.');
        }
    }
}

if ($action === 'edit' && $id && empty($data)) {
    $found = $model->findById($id);
    if ($found) $data = $found;
    else Response::redirect('rekam_medis.php', 'error', 'Data tidak ditemukan.');
}

// Load semua pasien & dokter untuk dropdown
$semuaPasien = $pasienModel->findWhere('status', 'aktif');
$semuaDokter = $dokterModel->getDokterAktif();

$keyword = Formatter::sanitize($_GET['q'] ?? '');
$rmList  = $model->findAll();
// Filter pencarian secara manual pada array (poin f - array)
if ($keyword) {
    $rmList = array_filter($rmList, function($rm) use ($keyword) {
        return stripos($rm['nama_pasien'], $keyword) !== false
            || stripos($rm['no_rm'], $keyword) !== false
            || stripos($rm['nama_dokter'], $keyword) !== false;
    });
}

$flashMsg  = Session::get('flash_message',''); $flashType = Session::get('flash_type','');
Session::set('flash_message',''); Session::set('flash_type','');

include __DIR__ . '/views/layout_header.php';
?>
<div class="page-header">
    <div><h1>Rekam Medis</h1><p>Kelola data kunjungan dan rekam medis pasien</p></div>
    <?php if ($action === 'list'): ?>
    <a href="rekam_medis.php?action=create" class="btn-primary"><i class="fas fa-plus"></i> Tambah Rekam Medis</a>
    <?php endif; ?>
</div>
<?php if ($flashMsg): ?><div class="flash <?= $flashType ?>"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($flashMsg) ?></div><?php endif; ?>

<?php if ($action === 'create' || $action === 'edit'): ?>
<div class="form-card">
    <div class="form-card-header">
        <h3><i class="fas fa-file-medical"></i> <?= $action==='create'?'Tambah Rekam Medis Baru':'Edit Rekam Medis' ?></h3>
    </div>
    <form method="POST" class="form-body">
        <input type="hidden" name="action" value="<?= $action==='edit'?'update':'create' ?>">
        <?php if ($action === 'edit'): ?><input type="hidden" name="id" value="<?= $id ?>"><?php endif; ?>

        <div class="form-row-2">
            <div class="form-group">
                <label>Pasien *</label>
                <select name="pasien_id" class="<?= isset($errors['pasien_id'])?'is-invalid':'' ?>">
                    <option value="">-- Pilih Pasien --</option>
                    <?php foreach ($semuaPasien as $p): ?>
                    <option value="<?= $p['id'] ?>" <?= (int)($data['pasien_id']??0)===$p['id']?'selected':'' ?>>
                        [<?= $p['no_rm'] ?>] <?= htmlspecialchars($p['nama']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['pasien_id'])): ?><span class="invalid-msg"><?= $errors['pasien_id'] ?></span><?php endif; ?>
            </div>
            <div class="form-group">
                <label>Dokter *</label>
                <select name="dokter_id" class="<?= isset($errors['dokter_id'])?'is-invalid':'' ?>">
                    <option value="">-- Pilih Dokter --</option>
                    <?php foreach ($semuaDokter as $d): ?>
                    <option value="<?= $d['id'] ?>" <?= (int)($data['dokter_id']??0)===$d['id']?'selected':'' ?>>
                        <?= htmlspecialchars($d['nama']) ?> (<?= $d['spesialisasi'] ?>)
                    </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['dokter_id'])): ?><span class="invalid-msg"><?= $errors['dokter_id'] ?></span><?php endif; ?>
            </div>
        </div>

        <div class="form-group" style="margin-bottom:18px">
            <label>Keluhan *</label>
            <textarea name="keluhan" rows="2" placeholder="Keluhan utama pasien" class="<?= isset($errors['keluhan'])?'is-invalid':'' ?>"><?= htmlspecialchars($data['keluhan']??'') ?></textarea>
            <?php if (isset($errors['keluhan'])): ?><span class="invalid-msg"><?= $errors['keluhan'] ?></span><?php endif; ?>
        </div>
        <div class="form-row-2">
            <div class="form-group">
                <label>Diagnosis</label>
                <textarea name="diagnosis" rows="2" placeholder="Diagnosis dokter"><?= htmlspecialchars($data['diagnosis']??'') ?></textarea>
            </div>
            <div class="form-group">
                <label>Tindakan</label>
                <textarea name="tindakan" rows="2" placeholder="Tindakan medis yang dilakukan"><?= htmlspecialchars($data['tindakan']??'') ?></textarea>
            </div>
        </div>
        <div class="form-row-3">
            <div class="form-group" style="grid-column:span 2">
                <label>Resep Obat</label>
                <input type="text" name="resep" value="<?= htmlspecialchars($data['resep']??'') ?>" placeholder="Nama obat dan dosis">
            </div>
            <div class="form-group">
                <label>Biaya (Rp)</label>
                <input type="number" name="biaya" value="<?= $data['biaya']??0 ?>" placeholder="0" min="0" step="1000" class="<?= isset($errors['biaya'])?'is-invalid':'' ?>">
            </div>
        </div>
        <div class="form-group" style="margin-bottom:18px">
            <label>Status</label>
            <select name="status" style="max-width:200px">
                <option value="selesai" <?= ($data['status']??'selesai')==='selesai'?'selected':'' ?>>Selesai</option>
                <option value="proses"  <?= ($data['status']??'')==='proses'?'selected':'' ?>>Dalam Proses</option>
                <option value="batal"   <?= ($data['status']??'')==='batal'?'selected':'' ?>>Dibatalkan</option>
            </select>
        </div>
        <div class="form-actions">
            <a href="rekam_medis.php" class="btn-secondary"><i class="fas fa-arrow-left"></i> Batal</a>
            <button type="submit" class="btn-primary"><i class="fas fa-save"></i> <?= $action==='create'?'Simpan Rekam Medis':'Simpan Perubahan' ?></button>
        </div>
    </form>
</div>

<?php else: ?>
<div class="card">
    <div class="card-toolbar">
        <form method="GET" class="search-form">
            <div class="search-wrap"><i class="fas fa-search"></i>
                <input type="text" name="q" value="<?= htmlspecialchars($keyword) ?>" placeholder="Cari nama pasien, No. RM, atau dokter…">
            </div>
            <button type="submit" class="btn-primary">Cari</button>
            <?php if ($keyword): ?><a href="rekam_medis.php" class="btn-secondary">Reset</a><?php endif; ?>
        </form>
        <div class="total-count"><strong><?= count($rmList) ?></strong> rekam medis</div>
    </div>
    <?php if (empty($rmList)): ?>
    <div class="empty-state"><i class="fas fa-folder-open"></i><p>Belum ada rekam medis.</p></div>
    <?php else: ?>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Pasien</th><th>Dokter</th><th>Keluhan</th><th>Diagnosis</th><th>Biaya</th><th>Tanggal</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php
            // Pengulangan foreach pada array (poin d - pengulangan)
            foreach ($rmList as $rm):
                $statusBadge = match($rm['status'] ?? 'selesai') {
                    'selesai' => 'badge-success',
                    'proses'  => 'badge-warning',
                    default   => 'badge-danger'
                };
            ?>
            <tr>
                <td><strong><?= htmlspecialchars($rm['nama_pasien']) ?></strong><div style="font-size:11px;color:#9aa"><?= $rm['no_rm'] ?></div></td>
                <td><?= htmlspecialchars(Formatter::truncate($rm['nama_dokter'],22)) ?><div style="font-size:11px;color:#9aa"><?= $rm['spesialisasi'] ?></div></td>
                <td style="max-width:160px;font-size:13px"><?= htmlspecialchars(Formatter::truncate($rm['keluhan'],40)) ?></td>
                <td style="max-width:160px;font-size:13px"><?= htmlspecialchars(Formatter::truncate($rm['diagnosis']??'-',40)) ?></td>
                <td style="font-weight:600;color:var(--teal-mid)"><?= Formatter::rupiah((float)$rm['biaya']) ?></td>
                <td style="font-size:12px;color:var(--text-light)"><?= Formatter::datetime($rm['tanggal_kunjungan']) ?></td>
                <td><span class="badge <?= $statusBadge ?>"><?= ucfirst($rm['status']) ?></span></td>
                <td>
                    <div class="action-btns">
                        <a href="rekam_medis.php?action=edit&id=<?= $rm['id'] ?>" class="btn-icon btn-edit" title="Edit"><i class="fas fa-pen"></i></a>
                        <form method="POST" style="display:inline" onsubmit="return confirm('Yakin hapus rekam medis ini?')">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $rm['id'] ?>">
                            <button type="submit" class="btn-icon btn-delete"><i class="fas fa-trash"></i></button>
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
