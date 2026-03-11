<?php
/**
 * @package    RumahSakit
 * Halaman Manajemen Dokter
 */

require_once __DIR__ . '/autoload.php';

use RumahSakit\Helpers\{Session, Validator, Formatter, Response};
use RumahSakit\Models\DokterModel;

Session::requireLogin();

$model  = new DokterModel();
$action = $_GET['action'] ?? 'list';
$id     = (int)($_GET['id'] ?? 0);
$errors = [];
$data   = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';
    if ($act === 'delete') {
        $model->delete((int)$_POST['id']) 
            ? Response::redirect('dokter.php', 'success', 'Data dokter berhasil dihapus.')
            : Response::redirect('dokter.php', 'error', 'Gagal menghapus data dokter.');
    }
    $post = [
        'nama'         => Formatter::sanitize($_POST['nama'] ?? ''),
        'no_sip'       => Formatter::sanitize($_POST['no_sip'] ?? ''),
        'spesialisasi' => Formatter::sanitize($_POST['spesialisasi'] ?? ''),
        'no_telp'      => Formatter::sanitize($_POST['no_telp'] ?? ''),
        'jadwal'       => Formatter::sanitize($_POST['jadwal'] ?? ''),
        'status'       => $_POST['status'] ?? 'aktif',
    ];
    $v = new Validator($post);
    $v->required(['nama', 'no_sip', 'spesialisasi'])->phone('no_telp');
    if ($v->fails()) {
        $errors = $v->getErrors();
        $action = ($act === 'update') ? 'edit' : 'create';
        $data   = $post;
        if ($act === 'update') $id = (int)($_POST['id'] ?? 0);
    } else {
        if ($act === 'create') {
            $model->create($post)
                ? Response::redirect('dokter.php', 'success', 'Data dokter berhasil ditambahkan.')
                : Response::redirect('dokter.php', 'error', 'Gagal menyimpan data dokter.');
        } else {
            $model->update((int)$_POST['id'], $post)
                ? Response::redirect('dokter.php', 'success', 'Data dokter berhasil diperbarui.')
                : Response::redirect('dokter.php', 'error', 'Gagal memperbarui data dokter.');
        }
    }
}

if ($action === 'edit' && $id && empty($data)) {
    $found = $model->findById($id);
    if ($found) $data = $found;
    else Response::redirect('dokter.php', 'error', 'Data tidak ditemukan.');
}

$keyword    = Formatter::sanitize($_GET['q'] ?? '');
$dokterList = $keyword ? $model->search($keyword, ['nama', 'spesialisasi', 'no_sip']) : $model->findAll();
$flashMsg   = Session::get('flash_message', ''); $flashType = Session::get('flash_type', '');
Session::set('flash_message',''); Session::set('flash_type','');

// Array spesialisasi (poin f - array)
$spesialisasiList = [
    'Umum','Penyakit Dalam','Anak','Bedah','Kandungan','Jantung',
    'Saraf','Kulit','Mata','THT','Gigi','Psikiatri','Radiologi',
    'Anestesi','Ortopedi','Urologi','Onkologi','Paru'
];

include __DIR__ . '/views/layout_header.php';
?>
<div class="page-header">
    <div><h1>Data Dokter</h1><p>Kelola data dokter dan jadwal praktik</p></div>
    <?php if ($action === 'list'): ?>
    <a href="dokter.php?action=create" class="btn-primary"><i class="fas fa-plus"></i> Tambah Dokter</a>
    <?php endif; ?>
</div>
<?php if ($flashMsg): ?><div class="flash <?= $flashType ?>"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($flashMsg) ?></div><?php endif; ?>

<?php if ($action === 'create' || $action === 'edit'): ?>
<div class="form-card">
    <div class="form-card-header">
        <h3><i class="fas fa-<?= $action==='create'?'user-plus':'user-edit' ?>"></i> <?= $action==='create'?'Tambah Dokter Baru':'Edit Data Dokter' ?></h3>
    </div>
    <form method="POST" class="form-body">
        <input type="hidden" name="action" value="<?= $action==='edit'?'update':'create' ?>">
        <?php if ($action === 'edit'): ?><input type="hidden" name="id" value="<?= $id ?>"><?php endif; ?>
        <div class="form-row-2">
            <div class="form-group">
                <label>Nama Dokter *</label>
                <input type="text" name="nama" value="<?= htmlspecialchars($data['nama']??'') ?>" placeholder="dr. Nama Lengkap, Sp.XX" class="<?= isset($errors['nama'])?'is-invalid':'' ?>">
                <?php if (isset($errors['nama'])): ?><span class="invalid-msg"><?= $errors['nama'] ?></span><?php endif; ?>
            </div>
            <div class="form-group">
                <label>No. SIP *</label>
                <input type="text" name="no_sip" value="<?= htmlspecialchars($data['no_sip']??'') ?>" placeholder="SIP-XXX" class="<?= isset($errors['no_sip'])?'is-invalid':'' ?>">
                <?php if (isset($errors['no_sip'])): ?><span class="invalid-msg"><?= $errors['no_sip'] ?></span><?php endif; ?>
            </div>
        </div>
        <div class="form-row-3">
            <div class="form-group">
                <label>Spesialisasi *</label>
                <select name="spesialisasi" class="<?= isset($errors['spesialisasi'])?'is-invalid':'' ?>">
                    <option value="">-- Pilih Spesialisasi --</option>
                    <?php foreach ($spesialisasiList as $sp): ?>
                    <option value="<?= $sp ?>" <?= ($data['spesialisasi']??'')===$sp?'selected':'' ?>><?= $sp ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>No. Telepon</label>
                <input type="text" name="no_telp" value="<?= htmlspecialchars($data['no_telp']??'') ?>" placeholder="08xxxxxxxxxx" class="<?= isset($errors['no_telp'])?'is-invalid':'' ?>">
            </div>
            <div class="form-group">
                <label>Status</label>
                <select name="status">
                    <option value="aktif"    <?= ($data['status']??'aktif')==='aktif'?'selected':'' ?>>Aktif</option>
                    <option value="nonaktif" <?= ($data['status']??'')==='nonaktif'?'selected':'' ?>>Non-Aktif</option>
                </select>
            </div>
        </div>
        <div class="form-group" style="margin-bottom:18px">
            <label>Jadwal Praktik</label>
            <input type="text" name="jadwal" value="<?= htmlspecialchars($data['jadwal']??'') ?>" placeholder="Contoh: Senin-Rabu 08:00-14:00">
        </div>
        <div class="form-actions">
            <a href="dokter.php" class="btn-secondary"><i class="fas fa-arrow-left"></i> Batal</a>
            <button type="submit" class="btn-primary"><i class="fas fa-save"></i> <?= $action==='create'?'Tambahkan':'Simpan Perubahan' ?></button>
        </div>
    </form>
</div>

<?php else: ?>
<div class="card">
    <div class="card-toolbar">
        <form method="GET" class="search-form">
            <div class="search-wrap"><i class="fas fa-search"></i>
                <input type="text" name="q" value="<?= htmlspecialchars($keyword) ?>" placeholder="Cari nama, spesialisasi, atau No. SIP…">
            </div>
            <button type="submit" class="btn-primary">Cari</button>
            <?php if ($keyword): ?><a href="dokter.php" class="btn-secondary">Reset</a><?php endif; ?>
        </form>
        <div class="total-count"><strong><?= count($dokterList) ?></strong> dokter</div>
    </div>
    <?php if (empty($dokterList)): ?>
    <div class="empty-state"><i class="fas fa-user-md"></i><p>Belum ada data dokter.</p></div>
    <?php else: ?>
    <div class="table-wrap">
        <table>
            <thead><tr><th>No. SIP</th><th>Nama Dokter</th><th>Spesialisasi</th><th>Jadwal Praktik</th><th>Total Pasien</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php foreach ($dokterList as $d): ?>
            <tr>
                <td><span class="rm-badge"><?= htmlspecialchars($d['no_sip']) ?></span></td>
                <td><strong><?= htmlspecialchars($d['nama']) ?></strong><div style="font-size:11px;color:#9aa"><?= htmlspecialchars($d['no_telp']??'-') ?></div></td>
                <td><span class="badge badge-info"><?= htmlspecialchars($d['spesialisasi']) ?></span></td>
                <td style="font-size:12px;color:var(--text-light)"><?= htmlspecialchars($d['jadwal']??'-') ?></td>
                <td style="text-align:center;font-weight:700;color:var(--teal-mid)"><?= $d['total_pasien'] ?? 0 ?></td>
                <td><?= $d['status']==='aktif' ? '<span class="badge badge-success">Aktif</span>' : '<span class="badge badge-warning">Non-Aktif</span>' ?></td>
                <td>
                    <div class="action-btns">
                        <a href="dokter.php?action=edit&id=<?= $d['id'] ?>" class="btn-icon btn-edit" title="Edit"><i class="fas fa-pen"></i></a>
                        <form method="POST" style="display:inline" onsubmit="return confirm('Yakin hapus dokter ini?')">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $d['id'] ?>">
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
