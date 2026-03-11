<?php
/**
 * @package    RumahSakit
 * Halaman Dashboard
 */

require_once __DIR__ . '/autoload.php';

use RumahSakit\Helpers\{Session, Formatter};
use RumahSakit\Models\{PasienModel, DokterModel, RekamMedisModel, ObatModel};

Session::requireLogin();

// Ambil data statistik
$pasienModel    = new PasienModel();
$dokterModel    = new DokterModel();
$rmModel        = new RekamMedisModel();
$obatModel      = new ObatModel();

$totalPasien    = $pasienModel->count();
$totalDokter    = $dokterModel->count();
$totalRM        = $rmModel->count();
$totalObat      = $obatModel->count();
$pendapatan     = $rmModel->totalPendapatan();
$stokRendah     = $obatModel->stokRendah();
$kunjunganTerbaru = array_slice($rmModel->findAll(), 0, 5);
$statJK         = $pasienModel->statistikJenisKelamin();

// Flash message
$flashMsg  = Session::get('flash_message', '');
$flashType = Session::get('flash_type', '');
Session::set('flash_message', '');
Session::set('flash_type', '');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — SIMRS Sehat Bersama</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:ital,wght@0,300;0,400;0,500;0,600;1,400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        :root {
            --teal-dark: #0a3d3d;
            --teal-mid: #0d5e5e;
            --teal-light: #1a8a8a;
            --teal-pale: #e8f5f5;
            --gold: #c9a84c;
            --gold-light: #e8c96b;
            --cream: #f7f3ed;
            --white: #ffffff;
            --text-dark: #1a2525;
            --text-mid: #3d5050;
            --text-light: #7a9090;
            --sidebar-w: 260px;
            --success: #27ae60;
            --warning: #e67e22;
            --danger: #e74c3c;
            --info: #2980b9;
        }
        * { margin:0; padding:0; box-sizing:border-box; }
        body { font-family:'DM Sans',sans-serif; background:#f0f4f4; color:var(--text-dark); display:flex; min-height:100vh; }

        /* ── SIDEBAR ── */
        .sidebar {
            width: var(--sidebar-w); background: var(--teal-dark);
            display: flex; flex-direction: column;
            position: fixed; top:0; left:0; height:100vh;
            z-index: 100; transition: transform 0.3s;
        }
        .sidebar-logo {
            padding: 24px 20px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.08);
        }
        .sidebar-logo .logo-row { display:flex; align-items:center; gap:12px; }
        .logo-icon {
            width:40px; height:40px; border-radius:10px;
            background: rgba(201,168,76,0.2); border:1px solid var(--gold);
            display:flex; align-items:center; justify-content:center;
            color:var(--gold); font-size:18px;
        }
        .logo-text h2 {
            font-family:'Playfair Display',serif; font-size:16px;
            font-weight:900; color:white; line-height:1.2;
        }
        .logo-text span { font-size:11px; color:rgba(255,255,255,0.45); letter-spacing:1px; }
        .gold-line { height:1px; background:linear-gradient(90deg,var(--gold),transparent); margin-top:16px; }

        .sidebar-nav { padding:16px 12px; flex:1; overflow-y:auto; }
        .nav-section { margin-bottom:20px; }
        .nav-label { font-size:10px; text-transform:uppercase; letter-spacing:2px; color:rgba(255,255,255,0.3); padding:0 8px 8px; }
        .nav-item {
            display:flex; align-items:center; gap:12px;
            padding:11px 12px; border-radius:10px;
            color:rgba(255,255,255,0.65); font-size:14px; font-weight:500;
            text-decoration:none; transition:all 0.2s; margin-bottom:2px;
        }
        .nav-item:hover { background:rgba(255,255,255,0.08); color:white; }
        .nav-item.active { background:rgba(201,168,76,0.18); color:var(--gold-light); }
        .nav-item i { width:18px; text-align:center; font-size:14px; }
        .nav-item .badge {
            margin-left:auto; background:var(--danger);
            color:white; font-size:10px; font-weight:700;
            padding:2px 7px; border-radius:20px;
        }

        .sidebar-footer {
            padding:16px 20px;
            border-top:1px solid rgba(255,255,255,0.08);
        }
        .user-info { display:flex; align-items:center; gap:10px; }
        .user-avatar {
            width:36px; height:36px; border-radius:50%;
            background:rgba(201,168,76,0.2); border:1px solid var(--gold);
            display:flex; align-items:center; justify-content:center;
            color:var(--gold); font-size:14px;
        }
        .user-meta h4 { font-size:13px; font-weight:600; color:white; }
        .user-meta span { font-size:11px; color:rgba(255,255,255,0.4); text-transform:uppercase; letter-spacing:0.5px; }
        .btn-logout {
            margin-left:auto; color:rgba(255,255,255,0.35); font-size:16px;
            background:none; border:none; cursor:pointer; transition:color 0.2s;
        }
        .btn-logout:hover { color:var(--danger); }

        /* ── MAIN ── */
        .main { margin-left:var(--sidebar-w); flex:1; padding:28px; min-height:100vh; }
        .page-header { margin-bottom:28px; }
        .page-header h1 {
            font-family:'Playfair Display',serif; font-size:28px; font-weight:900;
            color:var(--teal-dark);
        }
        .page-header p { color:var(--text-light); margin-top:4px; font-size:14px; }

        /* Flash */
        .flash {
            padding:12px 18px; border-radius:10px; margin-bottom:20px;
            display:flex; align-items:center; gap:10px; font-size:14px;
            animation:fadeIn 0.3s ease;
        }
        @keyframes fadeIn { from{opacity:0;transform:translateY(-8px)} to{opacity:1;transform:translateY(0)} }
        .flash.success { background:#eafaf1; border:1px solid #a9dfbf; color:#1e8449; }
        .flash.error   { background:#fdedec; border:1px solid #f1948a; color:#c0392b; }
        .flash.warning { background:#fef9e7; border:1px solid #f9e79f; color:#9a7d0a; }

        /* Stats grid */
        .stats-grid { display:grid; grid-template-columns:repeat(4,1fr); gap:18px; margin-bottom:24px; }
        .stat-card {
            background:white; border-radius:16px; padding:22px;
            box-shadow:0 2px 12px rgba(0,0,0,0.06);
            display:flex; align-items:center; gap:16px;
            transition:transform 0.2s, box-shadow 0.2s;
            animation:slideUp 0.5s ease both;
        }
        .stat-card:hover { transform:translateY(-2px); box-shadow:0 8px 24px rgba(0,0,0,0.1); }
        .stat-card:nth-child(1){animation-delay:0.05s}
        .stat-card:nth-child(2){animation-delay:0.1s}
        .stat-card:nth-child(3){animation-delay:0.15s}
        .stat-card:nth-child(4){animation-delay:0.2s}
        @keyframes slideUp { from{opacity:0;transform:translateY(16px)} to{opacity:1;transform:translateY(0)} }
        .stat-icon {
            width:52px; height:52px; border-radius:14px;
            display:flex; align-items:center; justify-content:center;
            font-size:22px; flex-shrink:0;
        }
        .si-teal  { background:rgba(13,94,94,0.1);  color:var(--teal-mid); }
        .si-gold  { background:rgba(201,168,76,0.1); color:var(--gold); }
        .si-green { background:rgba(39,174,96,0.1);  color:var(--success); }
        .si-blue  { background:rgba(41,128,185,0.1); color:var(--info); }
        .stat-info h3 { font-size:28px; font-weight:700; color:var(--text-dark); line-height:1; }
        .stat-info p { font-size:12px; color:var(--text-light); margin-top:4px; }

        /* Content grid */
        .content-grid { display:grid; grid-template-columns:1fr 340px; gap:20px; }
        .card {
            background:white; border-radius:16px;
            box-shadow:0 2px 12px rgba(0,0,0,0.06); overflow:hidden;
        }
        .card-header {
            padding:18px 22px; border-bottom:1px solid #f0f0f0;
            display:flex; align-items:center; justify-content:space-between;
        }
        .card-header h3 { font-size:15px; font-weight:600; color:var(--text-dark); }
        .card-header a { font-size:13px; color:var(--teal-light); text-decoration:none; font-weight:500; }
        .card-body { padding:0; }

        /* Table */
        table { width:100%; border-collapse:collapse; }
        thead th {
            padding:10px 16px; font-size:11px; font-weight:600;
            text-transform:uppercase; letter-spacing:1px;
            color:var(--text-light); background:#fafafa;
            border-bottom:1px solid #f0f0f0; text-align:left;
        }
        tbody td { padding:13px 16px; font-size:13.5px; border-bottom:1px solid #f8f8f8; }
        tbody tr:last-child td { border-bottom:none; }
        tbody tr:hover td { background:#fafef9; }

        /* Badge */
        .badge {
            display:inline-block; padding:3px 10px; border-radius:20px;
            font-size:11px; font-weight:600; letter-spacing:0.3px;
        }
        .badge-success { background:#eafaf1; color:#1e8449; }
        .badge-warning { background:#fef9e7; color:#9a7d0a; }
        .badge-danger  { background:#fdedec; color:#c0392b; }
        .badge-info    { background:#ebf5fb; color:#1a5276; }

        /* Alert card */
        .alert-item {
            display:flex; align-items:center; gap:14px;
            padding:14px 18px; border-bottom:1px solid #f5f5f5;
        }
        .alert-item:last-child { border-bottom:none; }
        .alert-dot {
            width:10px; height:10px; border-radius:50%; flex-shrink:0;
        }
        .alert-dot.red { background:var(--danger); }
        .alert-dot.orange { background:var(--warning); }
        .alert-info h4 { font-size:13px; font-weight:600; }
        .alert-info p { font-size:12px; color:var(--text-light); margin-top:2px; }
        .alert-stok { font-size:13px; font-weight:700; color:var(--danger); margin-left:auto; }

        /* Donut chart mini */
        .gender-stats { padding:20px; display:flex; align-items:center; gap:20px; }
        .donut-wrap { position:relative; width:90px; height:90px; }
        .donut-wrap svg { transform:rotate(-90deg); }
        .donut-label {
            position:absolute; top:50%; left:50%; transform:translate(-50%,-50%);
            font-size:11px; font-weight:600; color:var(--text-mid); text-align:center;
            line-height:1.3;
        }
        .gender-legend { font-size:13px; }
        .legend-row { display:flex; align-items:center; gap:8px; margin-bottom:8px; }
        .legend-dot { width:10px; height:10px; border-radius:50%; }
        .legend-dot.blue { background:var(--teal-mid); }
        .legend-dot.pink { background:#e91e8c; }

        .income-card { padding:20px; }
        .income-big { font-size:26px; font-weight:700; color:var(--teal-dark); }
        .income-sub { font-size:12px; color:var(--text-light); margin-top:4px; }

        @media(max-width:1100px) {
            .stats-grid { grid-template-columns:repeat(2,1fr); }
            .content-grid { grid-template-columns:1fr; }
        }
        @media(max-width:768px) {
            .sidebar { transform:translateX(-100%); }
            .main { margin-left:0; padding:16px; }
        }
    </style>
</head>
<body>

<!-- ── SIDEBAR ── -->
<nav class="sidebar">
    <div class="sidebar-logo">
        <div class="logo-row">
            <div class="logo-icon"><i class="fas fa-hospital-alt"></i></div>
            <div class="logo-text">
                <h2>Sehat Bersama</h2>
                <span>Medical System</span>
            </div>
        </div>
        <div class="gold-line"></div>
    </div>

    <div class="sidebar-nav">
        <div class="nav-section">
            <div class="nav-label">Menu Utama</div>
            <a href="dashboard.php" class="nav-item active">
                <i class="fas fa-th-large"></i> Dashboard
            </a>
            <a href="pasien.php" class="nav-item">
                <i class="fas fa-users"></i> Data Pasien
            </a>
            <a href="dokter.php" class="nav-item">
                <i class="fas fa-user-md"></i> Data Dokter
            </a>
            <a href="rekam_medis.php" class="nav-item">
                <i class="fas fa-file-medical"></i> Rekam Medis
            </a>
            <a href="obat.php" class="nav-item">
                <i class="fas fa-pills"></i> Data Obat
                <?php if (count($stokRendah) > 0): ?>
                <span class="badge"><?= count($stokRendah) ?></span>
                <?php endif; ?>
            </a>
        </div>
        <?php if (Session::hasRole('admin')): ?>
        <div class="nav-section">
            <div class="nav-label">Administrasi</div>
            <a href="users.php" class="nav-item">
                <i class="fas fa-user-shield"></i> Manajemen User
            </a>
        </div>
        <?php endif; ?>
    </div>

    <div class="sidebar-footer">
        <div class="user-info">
            <div class="user-avatar"><i class="fas fa-user"></i></div>
            <div class="user-meta">
                <h4><?= htmlspecialchars(Session::get('user_name', 'User')) ?></h4>
                <span><?= htmlspecialchars(Session::get('user_role', '')) ?></span>
            </div>
            <a href="logout.php" class="btn-logout" title="Logout"><i class="fas fa-sign-out-alt"></i></a>
        </div>
    </div>
</nav>

<!-- ── MAIN CONTENT ── -->
<main class="main">
    <div class="page-header">
        <h1>Dashboard</h1>
        <p>Selamat datang kembali, <strong><?= htmlspecialchars(Session::get('user_name')) ?></strong> — <?= date('l, d F Y') ?></p>
    </div>

    <?php if ($flashMsg): ?>
    <div class="flash <?= $flashType ?>"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($flashMsg) ?></div>
    <?php endif; ?>

    <!-- Stats -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon si-teal"><i class="fas fa-users"></i></div>
            <div class="stat-info">
                <h3><?= $totalPasien ?></h3>
                <p>Total Pasien</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon si-gold"><i class="fas fa-user-md"></i></div>
            <div class="stat-info">
                <h3><?= $totalDokter ?></h3>
                <p>Total Dokter</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon si-green"><i class="fas fa-file-medical"></i></div>
            <div class="stat-info">
                <h3><?= $totalRM ?></h3>
                <p>Rekam Medis</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon si-blue"><i class="fas fa-pills"></i></div>
            <div class="stat-info">
                <h3><?= $totalObat ?></h3>
                <p>Jenis Obat</p>
            </div>
        </div>
    </div>

    <!-- Content grid -->
    <div class="content-grid">
        <!-- Kunjungan terbaru -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-clock" style="color:var(--teal-light);margin-right:8px"></i>Kunjungan Terbaru</h3>
                <a href="rekam_medis.php">Lihat Semua →</a>
            </div>
            <div class="card-body">
                <?php if (empty($kunjunganTerbaru)): ?>
                <div style="padding:30px;text-align:center;color:var(--text-light);font-size:14px;">
                    <i class="fas fa-folder-open" style="font-size:32px;margin-bottom:10px;display:block;opacity:0.3"></i>
                    Belum ada data kunjungan
                </div>
                <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Pasien</th>
                            <th>Dokter</th>
                            <th>Tanggal</th>
                            <th>Biaya</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($kunjunganTerbaru as $rm): ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($rm['nama_pasien']) ?></strong>
                                <div style="font-size:11px;color:var(--text-light)"><?= htmlspecialchars($rm['no_rm']) ?></div>
                            </td>
                            <td>
                                <?= htmlspecialchars(Formatter::truncate($rm['nama_dokter'], 25)) ?>
                                <div style="font-size:11px;color:var(--text-light)"><?= htmlspecialchars($rm['spesialisasi']) ?></div>
                            </td>
                            <td style="font-size:12px;color:var(--text-light)"><?= Formatter::datetime($rm['tanggal_kunjungan']) ?></td>
                            <td style="font-weight:600;color:var(--teal-mid)"><?= Formatter::rupiah((float)$rm['biaya']) ?></td>
                            <td><span class="badge badge-success">Selesai</span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>

        <!-- Panel kanan -->
        <div style="display:flex;flex-direction:column;gap:20px;">
            <!-- Pendapatan -->
            <div class="card">
                <div class="card-header"><h3><i class="fas fa-wallet" style="color:var(--gold);margin-right:8px"></i>Total Pendapatan</h3></div>
                <div class="income-card">
                    <div class="income-big"><?= Formatter::rupiah($pendapatan) ?></div>
                    <div class="income-sub">Akumulasi semua kunjungan selesai</div>
                </div>
            </div>

            <!-- Gender chart -->
            <div class="card">
                <div class="card-header"><h3><i class="fas fa-chart-pie" style="color:var(--teal-light);margin-right:8px"></i>Pasien per Gender</h3></div>
                <?php
                $totalP = $statJK['L'] + $statJK['P'];
                $pL = $totalP > 0 ? round($statJK['L']/$totalP*100) : 0;
                $pP = 100 - $pL;
                $r = 30; $circ = 2 * pi() * $r;
                $dashL = round($circ * $pL / 100, 1);
                $dashP = round($circ * $pP / 100, 1);
                ?>
                <div class="gender-stats">
                    <div class="donut-wrap">
                        <svg width="90" height="90" viewBox="0 0 80 80">
                            <circle cx="40" cy="40" r="<?=$r?>" fill="none" stroke="#f0f0f0" stroke-width="12"/>
                            <circle cx="40" cy="40" r="<?=$r?>" fill="none" stroke="var(--teal-mid)" stroke-width="12"
                                stroke-dasharray="<?=$dashL?> <?=$circ?>" stroke-linecap="round"/>
                            <circle cx="40" cy="40" r="<?=$r?>" fill="none" stroke="#e91e8c" stroke-width="12"
                                stroke-dasharray="<?=$dashP?> <?=$circ?>" stroke-dashoffset="-<?=$dashL?>"
                                stroke-linecap="round"/>
                        </svg>
                        <div class="donut-label"><?=$pL?>%<br>L</div>
                    </div>
                    <div class="gender-legend">
                        <div class="legend-row">
                            <div class="legend-dot blue"></div>
                            <span>Laki-laki: <strong><?= $statJK['L'] ?></strong></span>
                        </div>
                        <div class="legend-row">
                            <div class="legend-dot pink"></div>
                            <span>Perempuan: <strong><?= $statJK['P'] ?></strong></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Stok rendah alert -->
            <?php if (!empty($stokRendah)): ?>
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-exclamation-triangle" style="color:var(--warning);margin-right:8px"></i>Stok Rendah</h3>
                    <a href="obat.php">Kelola →</a>
                </div>
                <?php foreach (array_slice($stokRendah, 0, 4) as $obat): ?>
                <div class="alert-item">
                    <div class="alert-dot <?= $obat['stok'] < 20 ? 'red' : 'orange' ?>"></div>
                    <div class="alert-info">
                        <h4><?= htmlspecialchars($obat['nama_obat']) ?></h4>
                        <p><?= htmlspecialchars($obat['kode_obat']) ?></p>
                    </div>
                    <div class="alert-stok"><?= $obat['stok'] ?> <?= $obat['satuan'] ?></div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</main>

</body>
</html>
