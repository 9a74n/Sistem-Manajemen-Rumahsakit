<?php
/**
 * @package    RumahSakit
 * Halaman Manajemen Obat
 */

require_once __DIR__ . '/autoload.php';

use RumahSakit\Helpers\{Session, Validator, Formatter, Response};
use RumahSakit\Models\ObatModel;

Session::requireLogin();

$model  = new ObatModel();
$action = $_GET['action'] ?? 'list';
$id     = (int)($_GET['id'] ?? 0);
$errors = [];
$data   = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';
    if ($act === 'delete') {
        $model->delete((int)$_POST['id'])
            ? Response::redirect('obat.php', 'success', 'Data obat berhasil dihapus.')
            : Response::redirect('obat.php', 'error', 'Gagal menghapus data obat.');
    }
    $post = [
        'nama_obat' => Formatter::sanitize($_POST['nama_obat'] ?? ''),
        'jenis'     => Formatter::sanitize($_POST['jenis'] ?? ''),
        'stok'      => (int)($_POST['stok'] ?? 0),
        'harga'     => (float)($_POST['harga'] ?? 0),
        'satuan'    => Formatter::sanitize($_POST['satuan'] ?? ''),
        'status'    => $_POST['status'] ?? 'tersedia',
    ];
    $v = new Validator($post);
    $v->required(['nama_obat', 'jenis', 'satuan'])->numeric('stok')->numeric('harga');
    if ($v->fails()) {
        $errors = $v->getErrors();
        $action = ($act === 'update') ? 'edit' : 'create';
        $data   = $post;
        if ($act === 'update') $id = (int)($_POST['id'] ?? 0);
    } else {
        if ($act === 'create') {
            $post['kode_obat'] = $model->generateKodeObat();
            $model->create($post)
                ? Response::redirect('obat.php', 'success', 'Obat berhasil ditambahkan.')
                : Response::redirect('obat.php', 'error', 'Gagal menyimpan data obat.');
        } else {
            $model->update((int)$_POST['id'], $post)
                ? Response::redirect('obat.php', 'success', 'Data obat berhasil diperbarui.')
                : Response::redirect('obat.php', 'error', 'Gagal memperbarui data obat.');
        }
    }
}

if ($action === 'edit' && $id && empty($data)) {
    $found = $model->findById($id);
    if ($found) $data = $found;
    else Response::redirect('obat.php', 'error', 'Data tidak ditemukan.');
}

$keyword  = Formatter::sanitize($_GET['q'] ?? '');
$obatList = $keyword ? $model->cariObat($keyword) : $model->findAll();
$stokRendah = $model->stokRendah();

$flashMsg  = Session::get('flash_message',''); $flashType = Session::get('flash_type','');
Session::set('flash_message',''); Session::set('flash_type','');

// Array jenis obat (poin f - array)
$jenisObat = ['Analgesik','Antibiotik','Antasida','Antihipertensi','Antihistamin',
    'Vitamin','Antidiabetik','Antiinflamasi','Antipiretik','Dekongestan','Lainnya'];
$satuanObat = ['Tablet','Kapsul','Sirup','Injeksi','Salep','Tetes','Inhaler','Suppositoria'];

include __DIR__ . '/views/layout_header.php';
?>
<div class="page-header">
    <div>
        <h1>Data Obat</h1>
        <p>Kelola inventaris dan stok obat rumah sakit</p>
    </div>
    <?php if ($action === 'list'): ?>
    <a href="obat.php?action=create" class="btn-primary"><i class="fas fa-plus"></i> Tambah Obat</a>
    <?php endif; ?>
</div>
<?php if ($flashMsg): ?><div class="flash <?= $flashType ?>"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($flashMsg) ?></div><?php endif; ?>

<?php if ($action === 'list' && !empty($stokRendah)): ?>
<div class="flash warning" style="flex-wrap:wrap;gap:6px;">
    <i class="fas fa-exclamation-triangle"></i>
    <strong>Peringatan Stok Rendah:</strong>
    <?php
    // Pengulangan for (poin d - pengulangan for)
    for ($i = 0; $i < count($stokRendah); $i++) {
        echo '<span style="background:rgba(0,0,0,0.08);padding:2px 8px;border-radius:4px;font-size:12px">'
           . htmlspecialchars($stokRendah[$i]['nama_obat'])
           . ' (' . $stokRendah[$i]['stok'] . ' ' . $stokRendah[$i]['satuan'] . ')</span>';
    }
    ?>
</div>
<?php endif; ?>

<?php if ($action === 'create' || $action === 'edit'): ?>
<div class="form-card">
    <div class="form-card-header">
        <h3><i class="fas fa-<?= $action==='create'?'plus-circle':'edit' ?>"></i> <?= $action==='create'?'Tambah Obat Baru':'Edit Data Obat' ?></h3>
    </div>
    <form method="POST" class="form-body">
        <input type="hidden" name="action" value="<?= $action==='edit'?'update':'create' ?>">
        <?php if ($action === 'edit'): ?><input type="hidden" name="id" value="<?= $id ?>"><?php endif; ?>

        <div class="form-row-2">
            <div class="form-group">
                <label>Nama Obat *</label>
                <input type="text" name="nama_obat" value="<?= htmlspecialchars($data['nama_obat']??'') ?>" placeholder="Nama obat dan kekuatan" class="<?= isset($errors['nama_obat'])?'is-invalid':'' ?>">
                <?php if (isset($errors['nama_obat'])): ?><span class="invalid-msg"><?= $errors['nama_obat'] ?></span><?php endif; ?>
            </div>
            <div class="form-group">
                <label>Jenis Obat *</label>
                <select name="jenis" class="<?= isset($errors['jenis'])?'is-invalid':'' ?>">
                    <option value="">-- Pilih Jenis --</option>
                    <?php foreach ($jenisObat as $j): ?>
                    <option value="<?= $j ?>" <?= ($data['jenis']??'')===$j?'selected':'' ?>><?= $j ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="form-row-3">
            <div class="form-group">
                <label>Stok *</label>
                <input type="number" name="stok" value="<?= $data['stok']??0 ?>" min="0" class="<?= isset($errors['stok'])?'is-invalid':'' ?>">
            </div>
            <div class="form-group">
                <label>Harga (Rp) *</label>
                <input type="number" name="harga" value="<?= $data['harga']??0 ?>" min="0" step="500" class="<?= isset($errors['harga'])?'is-invalid':'' ?>">
            </div>
            <div class="form-group">
                <label>Satuan *</label>
                <select name="satuan" class="<?= isset($errors['satuan'])?'is-invalid':'' ?>">
                    <option value="">-- Pilih --</option>
                    <?php foreach ($satuanObat as $s): ?>
                    <option value="<?= $s ?>" <?= ($data['satuan']??'')===$s?'selected':'' ?>><?= $s ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="form-group" style="margin-bottom:18px;max-width:200px">
            <label>Status</label>
            <select name="status">
                <option value="tersedia"   <?= ($data['status']??'tersedia')==='tersedia'?'selected':'' ?>>Tersedia</option>
                <option value="habis"      <?= ($data['status']??'')==='habis'?'selected':'' ?>>Habis</option>
                <option value="dihentikan" <?= ($data['status']??'')==='dihentikan'?'selected':'' ?>>Dihentikan</option>
            </select>
        </div>
        <div class="form-actions">
            <a href="obat.php" class="btn-secondary"><i class="fas fa-arrow-left"></i> Batal</a>
            <button type="submit" class="btn-primary"><i class="fas fa-save"></i> <?= $action==='create'?'Tambahkan':'Simpan Perubahan' ?></button>
        </div>
    </form>
</div>

<?php else: ?>
<div class="card">
    <div class="card-toolbar">
        <form method="GET" class="search-form">
            <div class="search-wrap"><i class="fas fa-search"></i>
                <input type="text" name="q" value="<?= htmlspecialchars($keyword) ?>" placeholder="Cari nama obat, kode, atau jenis…">
            </div>
            <button type="submit" class="btn-primary">Cari</button>
            <?php if ($keyword): ?><a href="obat.php" class="btn-secondary">Reset</a><?php endif; ?>
        </form>
        <div class="total-count"><strong><?= count($obatList) ?></strong> jenis obat</div>
    </div>
    <?php if (empty($obatList)): ?>
    <div class="empty-state"><i class="fas fa-pills"></i><p>Belum ada data obat.</p></div>
    <?php else: ?>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Kode Obat</th><th>Nama Obat</th><th>Jenis</th><th>Stok</th><th>Satuan</th><th>Harga</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php foreach ($obatList as $o):
                // If-else untuk cek stok (poin d)
                if ($o['stok'] < 20) {
                    $stokColor = 'color:var(--danger);font-weight:700';
                } elseif ($o['stok'] < 50) {
                    $stokColor = 'color:var(--warning);font-weight:700';
                } else {
                    $stokColor = 'color:var(--success);font-weight:700';
                }
            ?>
            <tr>
                <td><span class="rm-badge"><?= htmlspecialchars($o['kode_obat']) ?></span></td>
                <td><strong><?= htmlspecialchars($o['nama_obat']) ?></strong></td>
                <td><span class="badge badge-info"><?= htmlspecialchars($o['jenis']) ?></span></td>
                <td style="<?= $stokColor ?>"><?= $o['stok'] ?></td>
                <td style="font-size:13px;color:var(--text-light)"><?= $o['satuan'] ?></td>
                <td style="font-weight:600"><?= Formatter::rupiah((float)$o['harga']) ?></td>
                <td>
                    <?php
                    $stBadge = match($o['status']) {
                        'tersedia'   => 'badge-success',
                        'habis'      => 'badge-danger',
                        default      => 'badge-warning'
                    };
                    ?>
                    <span class="badge <?= $stBadge ?>"><?= ucfirst($o['status']) ?></span>
                </td>
                <td>
                    <div class="action-btns">
                        <a href="obat.php?action=edit&id=<?= $o['id'] ?>" class="btn-icon btn-edit"><i class="fas fa-pen"></i></a>
                        <form method="POST" style="display:inline" onsubmit="return confirm('Yakin hapus obat ini?')">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $o['id'] ?>">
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
