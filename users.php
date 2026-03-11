<?php
/**
 * @package    RumahSakit
 * Manajemen User (Admin only)
 */

require_once __DIR__ . '/autoload.php';

use RumahSakit\Helpers\{Session, Validator, Formatter, Response};
use RumahSakit\Models\UserModel;

Session::requireLogin();
if (!Session::hasRole('admin')) {
    Response::redirect('dashboard.php', 'error', 'Akses ditolak. Hanya admin yang dapat mengakses halaman ini.');
}

$model  = new UserModel();
$action = $_GET['action'] ?? 'list';
$id     = (int)($_GET['id'] ?? 0);
$errors = [];
$data   = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';
    if ($act === 'delete') {
        $did = (int)$_POST['id'];
        if ($did === (int)Session::get('user_id')) {
            Response::redirect('users.php', 'error', 'Tidak dapat menghapus akun yang sedang login.');
        }
        $model->delete($did)
            ? Response::redirect('users.php', 'success', 'User berhasil dihapus.')
            : Response::redirect('users.php', 'error', 'Gagal menghapus user.');
    }
    $post = [
        'nama_lengkap' => Formatter::sanitize($_POST['nama_lengkap'] ?? ''),
        'username'     => Formatter::sanitize($_POST['username'] ?? ''),
        'role'         => $_POST['role'] ?? 'staff',
    ];
    $pwd = $_POST['password'] ?? '';
    $v = new Validator($post);
    $v->required(['nama_lengkap', 'username']);
    if ($act === 'create') {
        $vp = new Validator(['password' => $pwd]);
        $vp->required(['password'])->minLength('password', 6);
        if ($vp->fails()) $errors = array_merge($errors, $vp->getErrors());
    }
    if ($v->fails()) $errors = array_merge($errors, $v->getErrors());

    if (empty($errors)) {
        if ($act === 'create') {
            $post['password'] = password_hash($pwd, PASSWORD_DEFAULT);
            $model->create($post)
                ? Response::redirect('users.php', 'success', 'User baru berhasil ditambahkan.')
                : Response::redirect('users.php', 'error', 'Username sudah digunakan.');
        } else {
            if (!empty($pwd)) {
                $v2 = new Validator(['password' => $pwd]);
                $v2->minLength('password', 6);
                if ($v2->fails()) {
                    $errors = $v2->getErrors();
                    $action = 'edit'; $id = (int)$_POST['id']; $data = $post;
                    goto renderPage;
                }
                $post['password'] = password_hash($pwd, PASSWORD_DEFAULT);
            }
            $model->update((int)$_POST['id'], $post)
                ? Response::redirect('users.php', 'success', 'Data user berhasil diperbarui.')
                : Response::redirect('users.php', 'error', 'Gagal memperbarui data user.');
        }
    } else {
        $action = ($act === 'update') ? 'edit' : 'create';
        $data   = $post;
        if ($act === 'update') $id = (int)($_POST['id'] ?? 0);
    }
}
renderPage:

if ($action === 'edit' && $id && empty($data)) {
    $found = $model->findById($id);
    if ($found) $data = $found;
    else Response::redirect('users.php', 'error', 'User tidak ditemukan.');
}

$userList  = $model->findAll();
$flashMsg  = Session::get('flash_message',''); $flashType = Session::get('flash_type','');
Session::set('flash_message',''); Session::set('flash_type','');

include __DIR__ . '/views/layout_header.php';
?>
<div class="page-header">
    <div><h1>Manajemen User</h1><p>Kelola akun dan hak akses pengguna sistem</p></div>
    <?php if ($action === 'list'): ?>
    <a href="users.php?action=create" class="btn-primary"><i class="fas fa-plus"></i> Tambah User</a>
    <?php endif; ?>
</div>
<?php if ($flashMsg): ?><div class="flash <?= $flashType ?>"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($flashMsg) ?></div><?php endif; ?>

<?php if ($action === 'create' || $action === 'edit'): ?>
<div class="form-card">
    <div class="form-card-header">
        <h3><i class="fas fa-user-shield"></i> <?= $action==='create'?'Tambah User Baru':'Edit User' ?></h3>
    </div>
    <form method="POST" class="form-body">
        <input type="hidden" name="action" value="<?= $action==='edit'?'update':'create' ?>">
        <?php if ($action === 'edit'): ?><input type="hidden" name="id" value="<?= $id ?>"><?php endif; ?>
        <div class="form-row-2">
            <div class="form-group">
                <label>Nama Lengkap *</label>
                <input type="text" name="nama_lengkap" value="<?= htmlspecialchars($data['nama_lengkap']??'') ?>" placeholder="Nama lengkap pengguna" class="<?= isset($errors['nama_lengkap'])?'is-invalid':'' ?>">
                <?php if (isset($errors['nama_lengkap'])): ?><span class="invalid-msg"><?= $errors['nama_lengkap'] ?></span><?php endif; ?>
            </div>
            <div class="form-group">
                <label>Username *</label>
                <input type="text" name="username" value="<?= htmlspecialchars($data['username']??'') ?>" placeholder="Username unik" class="<?= isset($errors['username'])?'is-invalid':'' ?>">
                <?php if (isset($errors['username'])): ?><span class="invalid-msg"><?= $errors['username'] ?></span><?php endif; ?>
            </div>
        </div>
        <div class="form-row-2">
            <div class="form-group">
                <label>Password <?= $action==='edit'?'(Kosongkan jika tidak diubah)':'*' ?></label>
                <input type="password" name="password" placeholder="Min. 6 karakter" class="<?= isset($errors['password'])?'is-invalid':'' ?>">
                <?php if (isset($errors['password'])): ?><span class="invalid-msg"><?= $errors['password'] ?></span><?php endif; ?>
            </div>
            <div class="form-group">
                <label>Role / Hak Akses</label>
                <select name="role">
                    <option value="staff" <?= ($data['role']??'staff')==='staff'?'selected':'' ?>>Staff</option>
                    <option value="admin" <?= ($data['role']??'')==='admin'?'selected':'' ?>>Admin</option>
                </select>
            </div>
        </div>
        <div class="form-actions">
            <a href="users.php" class="btn-secondary"><i class="fas fa-arrow-left"></i> Batal</a>
            <button type="submit" class="btn-primary"><i class="fas fa-save"></i> <?= $action==='create'?'Tambahkan User':'Simpan Perubahan' ?></button>
        </div>
    </form>
</div>

<?php else: ?>
<div class="card">
    <div class="card-toolbar">
        <span style="font-size:14px;font-weight:500;color:var(--text-mid)"><i class="fas fa-users" style="margin-right:6px"></i>Daftar Pengguna Sistem</span>
        <div class="total-count"><strong><?= count($userList) ?></strong> user terdaftar</div>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Nama Lengkap</th><th>Username</th><th>Role</th><th>Terdaftar</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php foreach ($userList as $u): ?>
            <tr>
                <td><strong><?= htmlspecialchars($u['nama_lengkap']) ?></strong></td>
                <td><code style="background:#f5f5f5;padding:2px 8px;border-radius:4px;font-size:13px"><?= htmlspecialchars($u['username']) ?></code></td>
                <td>
                    <?php if ($u['role'] === 'admin'): ?>
                    <span class="badge" style="background:rgba(201,168,76,0.15);color:var(--gold)"><i class="fas fa-crown" style="margin-right:4px"></i>Admin</span>
                    <?php else: ?>
                    <span class="badge badge-info">Staff</span>
                    <?php endif; ?>
                </td>
                <td style="font-size:12px;color:var(--text-light)"><?= Formatter::datetime($u['created_at']) ?></td>
                <td>
                    <div class="action-btns">
                        <a href="users.php?action=edit&id=<?= $u['id'] ?>" class="btn-icon btn-edit"><i class="fas fa-pen"></i></a>
                        <?php if ($u['id'] != Session::get('user_id')): ?>
                        <form method="POST" style="display:inline" onsubmit="return confirm('Yakin hapus user ini?')">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $u['id'] ?>">
                            <button type="submit" class="btn-icon btn-delete"><i class="fas fa-trash"></i></button>
                        </form>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>
<?php include __DIR__ . '/views/layout_footer.php'; ?>
