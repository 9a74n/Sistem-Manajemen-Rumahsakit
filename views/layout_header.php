<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIMRS Sehat Bersama</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        :root {
            --teal-dark:#0a3d3d; --teal-mid:#0d5e5e; --teal-light:#1a8a8a;
            --teal-pale:#e8f5f5; --gold:#c9a84c; --gold-light:#e8c96b;
            --cream:#f7f3ed; --white:#fff; --text-dark:#1a2525;
            --text-mid:#3d5050; --text-light:#7a9090; --sidebar-w:260px;
            --success:#27ae60; --warning:#e67e22; --danger:#e74c3c; --info:#2980b9;
        }
        * { margin:0; padding:0; box-sizing:border-box; }
        body { font-family:'DM Sans',sans-serif; background:#f0f4f4; color:var(--text-dark); display:flex; min-height:100vh; }

        /* SIDEBAR */
        .sidebar { width:var(--sidebar-w); background:var(--teal-dark); display:flex; flex-direction:column; position:fixed; top:0; left:0; height:100vh; z-index:100; }
        .sidebar-logo { padding:24px 20px 20px; border-bottom:1px solid rgba(255,255,255,0.08); }
        .logo-row { display:flex; align-items:center; gap:12px; }
        .logo-icon { width:40px; height:40px; border-radius:10px; background:rgba(201,168,76,0.2); border:1px solid var(--gold); display:flex; align-items:center; justify-content:center; color:var(--gold); font-size:18px; }
        .logo-text h2 { font-family:'Playfair Display',serif; font-size:16px; font-weight:900; color:white; line-height:1.2; }
        .logo-text span { font-size:11px; color:rgba(255,255,255,0.45); letter-spacing:1px; }
        .gold-line { height:1px; background:linear-gradient(90deg,var(--gold),transparent); margin-top:16px; }
        .sidebar-nav { padding:16px 12px; flex:1; overflow-y:auto; }
        .nav-section { margin-bottom:20px; }
        .nav-label { font-size:10px; text-transform:uppercase; letter-spacing:2px; color:rgba(255,255,255,0.3); padding:0 8px 8px; }
        .nav-item { display:flex; align-items:center; gap:12px; padding:11px 12px; border-radius:10px; color:rgba(255,255,255,0.65); font-size:14px; font-weight:500; text-decoration:none; transition:all 0.2s; margin-bottom:2px; }
        .nav-item:hover { background:rgba(255,255,255,0.08); color:white; }
        .nav-item.active { background:rgba(201,168,76,0.18); color:var(--gold-light); }
        .nav-item i { width:18px; text-align:center; font-size:14px; }
        .nav-badge { margin-left:auto; background:var(--danger); color:white; font-size:10px; font-weight:700; padding:2px 7px; border-radius:20px; }
        .sidebar-footer { padding:16px 20px; border-top:1px solid rgba(255,255,255,0.08); }
        .user-info { display:flex; align-items:center; gap:10px; }
        .user-avatar { width:36px; height:36px; border-radius:50%; background:rgba(201,168,76,0.2); border:1px solid var(--gold); display:flex; align-items:center; justify-content:center; color:var(--gold); font-size:14px; }
        .user-meta h4 { font-size:13px; font-weight:600; color:white; }
        .user-meta span { font-size:11px; color:rgba(255,255,255,0.4); text-transform:uppercase; letter-spacing:0.5px; }
        .btn-logout { margin-left:auto; color:rgba(255,255,255,0.35); font-size:16px; background:none; border:none; cursor:pointer; transition:color 0.2s; }
        .btn-logout:hover { color:var(--danger); }

        /* MAIN */
        .main { margin-left:var(--sidebar-w); flex:1; padding:28px; }
        .page-header { display:flex; align-items:center; justify-content:space-between; margin-bottom:24px; }
        .page-header h1 { font-family:'Playfair Display',serif; font-size:26px; font-weight:900; color:var(--teal-dark); }
        .page-header p { color:var(--text-light); margin-top:3px; font-size:13px; }

        /* Flash */
        .flash { padding:12px 18px; border-radius:10px; margin-bottom:20px; display:flex; align-items:center; gap:10px; font-size:14px; animation:fadeIn 0.3s ease; }
        @keyframes fadeIn { from{opacity:0;transform:translateY(-8px)} to{opacity:1;transform:translateY(0)} }
        .flash.success { background:#eafaf1; border:1px solid #a9dfbf; color:#1e8449; }
        .flash.error   { background:#fdedec; border:1px solid #f1948a; color:#c0392b; }
        .flash.warning { background:#fef9e7; border:1px solid #f9e79f; color:#9a7d0a; }

        /* CARD */
        .card { background:white; border-radius:16px; box-shadow:0 2px 12px rgba(0,0,0,0.06); overflow:hidden; margin-bottom:20px; }
        .card-toolbar { padding:16px 20px; border-bottom:1px solid #f0f0f0; display:flex; align-items:center; gap:12px; flex-wrap:wrap; }
        .search-form { display:flex; gap:8px; align-items:center; flex:1; }
        .search-wrap { position:relative; flex:1; max-width:380px; }
        .search-wrap i { position:absolute; left:12px; top:50%; transform:translateY(-50%); color:var(--text-light); font-size:13px; }
        .search-wrap input { width:100%; padding:9px 12px 9px 34px; border:1.5px solid #e0e0e0; border-radius:8px; font-size:13.5px; font-family:'DM Sans',sans-serif; color:var(--text-dark); }
        .search-wrap input:focus { outline:none; border-color:var(--teal-light); }
        .total-count { font-size:13px; color:var(--text-light); margin-left:auto; }

        /* BUTTONS */
        .btn-primary { display:inline-flex; align-items:center; gap:7px; padding:9px 18px; background:linear-gradient(135deg,var(--teal-mid),var(--teal-dark)); color:white; border:none; border-radius:9px; font-size:13.5px; font-weight:600; font-family:'DM Sans',sans-serif; cursor:pointer; text-decoration:none; transition:all 0.2s; }
        .btn-primary:hover { transform:translateY(-1px); box-shadow:0 4px 16px rgba(13,94,94,0.35); }
        .btn-secondary { display:inline-flex; align-items:center; gap:7px; padding:9px 16px; background:white; color:var(--text-mid); border:1.5px solid #ddd; border-radius:9px; font-size:13.5px; font-weight:500; font-family:'DM Sans',sans-serif; cursor:pointer; text-decoration:none; transition:all 0.2s; }
        .btn-secondary:hover { border-color:var(--teal-light); color:var(--teal-light); }

        /* TABLE */
        .table-wrap { overflow-x:auto; }
        table { width:100%; border-collapse:collapse; }
        thead th { padding:10px 16px; font-size:11px; font-weight:600; text-transform:uppercase; letter-spacing:1px; color:var(--text-light); background:#fafafa; border-bottom:1px solid #f0f0f0; text-align:left; white-space:nowrap; }
        tbody td { padding:13px 16px; font-size:13.5px; border-bottom:1px solid #f8f8f8; vertical-align:middle; }
        tbody tr:last-child td { border-bottom:none; }
        tbody tr:hover td { background:#fafef9; }

        /* BADGES */
        .badge { display:inline-block; padding:3px 10px; border-radius:20px; font-size:11px; font-weight:600; }
        .badge-success { background:#eafaf1; color:#1e8449; }
        .badge-warning { background:#fef9e7; color:#9a7d0a; }
        .badge-danger  { background:#fdedec; color:#c0392b; }
        .badge-info    { background:#ebf5fb; color:#1a5276; }
        .rm-badge { background:var(--teal-pale); color:var(--teal-mid); font-size:11px; font-weight:700; padding:3px 8px; border-radius:6px; font-family:monospace; letter-spacing:0.5px; }

        /* ACTIONS */
        .action-btns { display:flex; gap:6px; }
        .btn-icon { width:32px; height:32px; border-radius:8px; border:1px solid; display:flex; align-items:center; justify-content:center; font-size:12px; cursor:pointer; text-decoration:none; transition:all 0.2s; background:white; }
        .btn-edit  { border-color:#c8e6c9; color:#27ae60; }
        .btn-edit:hover  { background:#eafaf1; }
        .btn-delete { border-color:#ffcdd2; color:#e74c3c; }
        .btn-delete:hover { background:#fdedec; }
        .btn-view { border-color:#bbdefb; color:#1a5276; }
        .btn-view:hover { background:#ebf5fb; }

        /* FORM */
        .form-card { background:white; border-radius:16px; box-shadow:0 2px 12px rgba(0,0,0,0.06); overflow:hidden; margin-bottom:20px; }
        .form-card-header { padding:18px 24px; background:linear-gradient(135deg,var(--teal-dark),var(--teal-mid)); }
        .form-card-header h3 { color:white; font-size:16px; font-weight:600; display:flex; align-items:center; gap:10px; }
        .form-body { padding:28px 24px; }
        .form-row-2 { display:grid; grid-template-columns:1fr 1fr; gap:18px; margin-bottom:18px; }
        .form-row-3 { display:grid; grid-template-columns:1fr 1fr 1fr; gap:18px; margin-bottom:18px; }
        .form-group { display:flex; flex-direction:column; gap:6px; }
        .form-group label { font-size:12px; font-weight:600; color:var(--text-mid); text-transform:uppercase; letter-spacing:0.8px; }
        .form-group input, .form-group select, .form-group textarea { padding:10px 14px; border:1.5px solid #ddd; border-radius:9px; font-size:14px; font-family:'DM Sans',sans-serif; color:var(--text-dark); transition:all 0.2s; }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus { outline:none; border-color:var(--teal-light); box-shadow:0 0 0 3px rgba(26,138,138,0.1); }
        .form-group .is-invalid { border-color:var(--danger); }
        .invalid-msg { font-size:12px; color:var(--danger); }
        .form-actions { display:flex; gap:10px; justify-content:flex-end; padding-top:16px; border-top:1px solid #f0f0f0; margin-top:10px; }

        /* EMPTY STATE */
        .empty-state { padding:60px; text-align:center; color:var(--text-light); }
        .empty-state i { font-size:48px; opacity:0.2; display:block; margin-bottom:14px; }
        .empty-state p { font-size:15px; }

        @media(max-width:768px) {
            .sidebar { display:none; }
            .main { margin-left:0; padding:16px; }
            .form-row-2, .form-row-3 { grid-template-columns:1fr; }
        }
    </style>
</head>
<body>

<?php
use RumahSakit\Helpers\Session;
use RumahSakit\Models\ObatModel;
$_stokRendah = (new ObatModel())->stokRendah();
$_currentPage = basename($_SERVER['PHP_SELF'], '.php');

function navActive(string $page): string {
    global $_currentPage;
    return $_currentPage === $page ? 'active' : '';
}
?>

<nav class="sidebar">
    <div class="sidebar-logo">
        <div class="logo-row">
            <div class="logo-icon"><i class="fas fa-hospital-alt"></i></div>
            <div class="logo-text"><h2>Sehat Bersama</h2><span>Medical System</span></div>
        </div>
        <div class="gold-line"></div>
    </div>
    <div class="sidebar-nav">
        <div class="nav-section">
            <div class="nav-label">Menu Utama</div>
            <a href="dashboard.php" class="nav-item <?= navActive('dashboard') ?>"><i class="fas fa-th-large"></i> Dashboard</a>
            <a href="pasien.php"    class="nav-item <?= navActive('pasien') ?>"><i class="fas fa-users"></i> Data Pasien</a>
            <a href="dokter.php"    class="nav-item <?= navActive('dokter') ?>"><i class="fas fa-user-md"></i> Data Dokter</a>
            <a href="rekam_medis.php" class="nav-item <?= navActive('rekam_medis') ?>"><i class="fas fa-file-medical"></i> Rekam Medis</a>
            <a href="obat.php"      class="nav-item <?= navActive('obat') ?>">
                <i class="fas fa-pills"></i> Data Obat
                <?php if (count($_stokRendah) > 0): ?>
                <span class="nav-badge"><?= count($_stokRendah) ?></span>
                <?php endif; ?>
            </a>
        </div>
        <?php if (Session::hasRole('admin')): ?>
        <div class="nav-section">
            <div class="nav-label">Administrasi</div>
            <a href="users.php" class="nav-item <?= navActive('users') ?>"><i class="fas fa-user-shield"></i> Manajemen User</a>
        </div>
        <?php endif; ?>
    </div>
    <div class="sidebar-footer">
        <div class="user-info">
            <div class="user-avatar"><i class="fas fa-user"></i></div>
            <div class="user-meta">
                <h4><?= htmlspecialchars(Session::get('user_name','User')) ?></h4>
                <span><?= htmlspecialchars(Session::get('user_role','')) ?></span>
            </div>
            <a href="logout.php" class="btn-logout" title="Logout"><i class="fas fa-sign-out-alt"></i></a>
        </div>
    </div>
</nav>

<main class="main">
