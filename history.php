<?php
// ── Koneksi database & sesi ──
session_start();
$is_admin = isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === true;

$host = "localhost";
$user = "root";
$pass = "";
$db   = "db_spk_korean";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) die("Koneksi gagal: " . $conn->connect_error);

// Tambahkan kolom manual_status bila belum ada
$colCheck = $conn->query("SHOW COLUMNS FROM peserta LIKE 'manual_status'");
if ($colCheck && $colCheck->num_rows === 0) {
    $conn->query("ALTER TABLE peserta ADD COLUMN manual_status VARCHAR(20) DEFAULT NULL");
}

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!empty($_POST['delete_id'])) {
        $id = (int)$_POST['delete_id'];
        $stmt = $conn->prepare("DELETE FROM peserta WHERE id_peserta = ?");
        if ($stmt) { $stmt->bind_param('i', $id); $stmt->execute(); $stmt->close(); }
        header('Location: history.php'); exit;
    }
    if (!empty($_POST['set_status_id'])) {
        if (!$is_admin) { header('Location: admin_login.php'); exit; }
        $id = (int)$_POST['set_status_id'];
        $status = $_POST['manual_status'] ?: null;
        $stmt = $conn->prepare("UPDATE peserta SET manual_status = ? WHERE id_peserta = ?");
        if ($stmt) { $stmt->bind_param('si', $status, $id); $stmt->execute(); $stmt->close(); }
        header('Location: history.php'); exit;
    }
}

// ─────────────────────────────────────────────
//  AHP — Matriks Perbandingan Berpasangan
//  Kriteria (6):
//   K1 = Tempat Tinggal & Kesanggupan Offline  (max 2)
//   K2 = Pernah Mengikuti Program Serupa        (max 2)
//   K3 = Motivasi & Minat                       (max 5)
//   K4 = Kesiapan & Pengetahuan Dasar           (max 10)
//   K5 = Pengalaman & Keterampilan              (max 8)
//   K6 = Komitmen Waktu                         (max 3)
//
//  Skala Saaty: 1=sama, 3=sedikit lebih, 5=lebih, 7=jauh lebih, 9=mutlak lebih
// ─────────────────────────────────────────────
$n = 6;

// Matriks perbandingan berpasangan (baris = kriteria ke-i lebih dari kolom ke-j)
// Urutan: K1, K2, K3, K4, K5, K6
$ahp_matrix = [
  //  K1     K2     K3     K4     K5     K6
    [1,     1,     1/3,   1/5,   1/4,   1/2],  // K1
    [1,     1,     1/3,   1/5,   1/4,   1/2],  // K2
    [3,     3,     1,     1/3,   1/2,   2  ],  // K3
    [5,     5,     3,     1,     2,     3  ],  // K4
    [4,     4,     2,     1/2,   1,     2  ],  // K5
    [2,     2,     1/2,   1/3,   1/2,   1  ],  // K6
];

// Hitung bobot AHP (normalized column)
$col_sum = array_fill(0, $n, 0.0);
for ($i = 0; $i < $n; $i++)
    for ($j = 0; $j < $n; $j++)
        $col_sum[$j] += $ahp_matrix[$i][$j];

$norm_matrix = [];
for ($i = 0; $i < $n; $i++)
    for ($j = 0; $j < $n; $j++)
        $norm_matrix[$i][$j] = $ahp_matrix[$i][$j] / $col_sum[$j];

$ahp_weights = [];
for ($i = 0; $i < $n; $i++) {
    $row_sum = 0;
    for ($j = 0; $j < $n; $j++) $row_sum += $norm_matrix[$i][$j];
    $ahp_weights[$i] = $row_sum / $n;
}

// Consistency Check (CI, CR)
// RI values for n=1..10: 0, 0, 0.58, 0.90, 1.12, 1.24, 1.32, 1.41, 1.45, 1.49
$RI = [0, 0, 0, 0.58, 0.90, 1.12, 1.24, 1.32, 1.41, 1.45, 1.49];

$lambda_max = 0;
for ($j = 0; $j < $n; $j++) {
    $weighted_sum = 0;
    for ($i = 0; $i < $n; $i++)
        $weighted_sum += $ahp_matrix[$i][$j] * $ahp_weights[$i];
    $lambda_max += $weighted_sum / $ahp_weights[$j];
}
$lambda_max /= $n;

$CI = ($lambda_max - $n) / ($n - 1);
$CR = ($RI[$n] > 0) ? $CI / $RI[$n] : 0;
$cr_ok = $CR <= 0.1;

// ─────────────────────────────────────────────
//  Ambil data peserta
// ─────────────────────────────────────────────
$fields = ['kriteria_1','kriteria_2','kriteria_3','kriteria_4','kriteria_5','kriteria_6'];
$max_values = [2, 2, 5, 10, 8, 3]; // skor maksimal per kriteria

$peserta_query = $conn->query("SELECT * FROM peserta ORDER BY jenis_kelas ASC");
$all_peserta = [];
while ($row = $peserta_query->fetch_assoc()) $all_peserta[] = $row;

// Nama label kriteria
$kriteria_labels = [
    'K1' => 'Tempat Tinggal & Kesanggupan Offline',
    'K2' => 'Pernah Mengikuti Program Serupa',
    'K3' => 'Motivasi & Minat',
    'K4' => 'Kesiapan & Pengetahuan Dasar',
    'K5' => 'Pengalaman & Keterampilan',
    'K6' => 'Komitmen Waktu',
];

// Hitung skor AHP setiap peserta (normalisasi linear: nilai/max)
foreach ($all_peserta as &$p) {
    $skor_ahp = 0;
    $skor_raw = 0;
    foreach ($fields as $i => $f) {
        $norm = ($max_values[$i] > 0) ? ($p[$f] / $max_values[$i]) : 0;
        $skor_ahp += $norm * $ahp_weights[$i];
        $skor_raw += (int)$p[$f];
    }
    $p['skor_ahp'] = round($skor_ahp, 5);
    $p['skor_raw'] = $skor_raw;
}
unset($p);

// Kelompok per kelas & ranking
$kelas_groups = [];
foreach ($all_peserta as $p) $kelas_groups[$p['jenis_kelas']][] = $p;

foreach ($kelas_groups as $kelas => &$group) {
    usort($group, fn($a, $b) => $b['skor_ahp'] <=> $a['skor_ahp']);
    $kuota = 30;
    foreach ($group as $i => &$p) {
        $p['rank']   = $i + 1;
        $p['status'] = ($i < $kuota) ? 'Lolos' : 'Tidak Lolos';
        if (!empty($p['manual_status'])) $p['status'] = $p['manual_status'];
    }
    unset($p);
}
unset($group);

$sorted_peserta = [];
foreach ($kelas_groups as $group) foreach ($group as $p) $sorted_peserta[] = $p;

$total_lolos = 0; $max_skor_raw = 0; $total_peserta = count($sorted_peserta);
foreach ($sorted_peserta as $p) {
    if ($p['status'] === 'Lolos') $total_lolos++;
    if ($p['skor_raw'] > $max_skor_raw) $max_skor_raw = $p['skor_raw'];
}

$conn->close();

// Siapkan data bobot untuk modal
$bobot_display = [];
$kode_list = array_keys($kriteria_labels);
foreach ($ahp_weights as $i => $w) {
    $bobot_display[] = [
        'kode'   => $kode_list[$i],
        'nama'   => array_values($kriteria_labels)[$i],
        'bobot'  => round($w * 100, 2),
        'bobot_raw' => round($w, 5),
    ];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hasil Seleksi AHP – Basic Korean Class</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="stylenav.css">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --navy: #2b3990;
            --navy2: #1e2d5e;
            --yellow: #f5c518;
            --bg: #e8eef8;
            --card: #ffffff;
            --text: #1e2d5e;
            --muted: #64748b;
            --border: #dde3f0;
            --green: #16a34a;
            --red: #ef4444;
            --blue: #3b82f6;
        }

        body { font-family: 'Plus Jakarta Sans', sans-serif; background: var(--bg); color: var(--text); min-height: 100vh; }

        .page-header { display:flex; align-items:flex-start; justify-content:space-between; margin-bottom:2rem; gap:1rem; }
        .page-header-text h1 { font-size:2rem; font-weight:800; color:var(--navy); letter-spacing:-.025em; }
        .page-header-text p { color:var(--muted); font-size:.9rem; margin-top:.3rem; }

        .stats { display:flex; gap:1rem; margin-bottom:1.5rem; flex-wrap:wrap; }
        .stat-card { background:var(--card); border-radius:16px; padding:1.25rem 1.5rem; display:flex; align-items:center; gap:1rem; flex:1; min-width:160px; box-shadow:0 2px 8px rgba(0,0,0,.06); border:1px solid var(--border); }
        .stat-icon { width:50px; height:50px; border-radius:14px; display:flex; align-items:center; justify-content:center; font-size:1.4rem; flex-shrink:0; }
        .si-yellow { background:#fef9c3; } .si-blue { background:#dbeafe; } .si-green { background:#dcfce7; } .si-red { background:#fee2e2; }
        .stat-val { font-size:1.6rem; font-weight:800; color:var(--navy); line-height:1.1; }
        .stat-label { font-size:.78rem; color:var(--muted); margin-top:.2rem; }

        /* AHP info bar */
        .ahp-bar { display:flex; align-items:center; gap:.75rem; background:var(--card); border:1px solid var(--border); border-radius:14px; padding:.85rem 1.25rem; margin-bottom:1.25rem; font-size:.82rem; flex-wrap:wrap; box-shadow:0 1px 4px rgba(0,0,0,.05); }
        .ahp-tag { display:inline-flex; align-items:center; gap:.35rem; background:#eff6ff; color:#1d4ed8; border-radius:99px; padding:.2rem .7rem; font-weight:700; font-size:.78rem; }
        .ahp-cr-ok { background:#dcfce7; color:#15803d; }
        .ahp-cr-warn { background:#fee2e2; color:#dc2626; }
        .ahp-bar .sep { color:var(--border); font-size:1.1rem; }
        .btn-info { background:var(--navy); color:#fff; border:none; border-radius:9px; padding:.35rem .9rem; font-size:.78rem; font-weight:600; cursor:pointer; transition:.15s; }
        .btn-info:hover { background:var(--navy2); }

        /* Filter */
        .filter-bar { background:var(--card); border-radius:14px; border:1px solid var(--border); padding:1rem 1.25rem; display:flex; align-items:center; gap:1rem; flex-wrap:wrap; margin-bottom:.75rem; box-shadow:0 1px 4px rgba(0,0,0,.05); }
        .filter-group { display:flex; align-items:center; gap:.5rem; }
        .filter-group label { font-size:.8rem; font-weight:600; color:var(--muted); white-space:nowrap; }
        .filter-group select, .filter-group input[type="text"] { padding:.45rem .75rem; border:1.5px solid var(--border); border-radius:9px; font-family:inherit; font-size:.845rem; background:var(--bg); color:var(--text); }

        .tab-nav { display:flex; gap:.4rem; margin-bottom:1rem; border-bottom:2px solid var(--border); }
        .tab-btn { background:none; border:none; cursor:pointer; padding:.65rem 1.2rem; font-family:inherit; font-size:.875rem; font-weight:600; color:var(--muted); border-bottom:3px solid transparent; margin-bottom:-2px; }
        .tab-btn.active { color:var(--navy); border-bottom-color:var(--yellow); }

        .table-card { background:var(--card); border-radius:16px; border:1px solid var(--border); box-shadow:0 2px 8px rgba(0,0,0,.06); overflow:hidden; }
        table { width:100%; border-collapse:collapse; font-size:.825rem; }
        thead tr { background: linear-gradient(135deg, var(--navy) 0%, var(--navy2) 100%); }
        thead th { color:rgba(255,255,255,.9); font-weight:600; padding:.9rem .75rem; text-align:center; white-space:nowrap; font-size:.78rem; }
        thead th:nth-child(2) { text-align:left; min-width:155px; }
        tbody tr:nth-child(even) { background:#f7f9fd; }
        td { padding:.72rem .75rem; border-bottom:1px solid var(--border); text-align:center; }
        td:nth-child(2) { text-align:left; font-weight:500; }

        .rank-badge { display:inline-flex; align-items:center; justify-content:center; width:28px; height:28px; border-radius:50%; font-weight:700; font-size:.8rem; }
        .rank-1{background:#fef9c3;color:#a16207}.rank-2{background:#e2e8f0;color:#475569}.rank-3{background:#fed7aa;color:#c2410c}.rank-n{background:#f1f5f9;color:var(--muted)}
        .kelas-badge{display:inline-block;padding:.15rem .6rem;border-radius:99px;font-size:.75rem;font-weight:700;background:#dbeafe;color:#1d4ed8;}
        .status-badge{display:inline-flex;align-items:center;gap:.3rem;padding:.25rem .75rem;border-radius:99px;font-size:.775rem;font-weight:600;}
        .s-lolos{background:#dcfce7;color:#16a34a}.s-tidak{background:#fee2e2;color:#dc2626}
        .skor-val{font-family:monospace;font-size:.82rem;color:#1e2d5e;font-weight:600;}

        .pagination{display:flex;align-items:center;justify-content:space-between;padding:1rem 1.25rem;border-top:1px solid var(--border);font-size:.825rem;color:var(--muted);}
        .page-btns{display:flex;gap:.35rem;}
        .page-btns button{padding:.3rem .65rem;border:1.5px solid var(--border);border-radius:7px;background:var(--bg);font-size:.8rem;cursor:pointer;font-family:inherit;}
        .page-btns button.active{background:var(--navy);color:#fff;border-color:var(--navy);}
        .trash-btn{background:none;border:none;cursor:pointer;color:#ef4444;font-size:1.1rem;padding:.15rem;border-radius:8px;}
        .trash-btn:hover{background:rgba(239,68,68,.1);}

        /* Modal */
        .modal-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:1000;align-items:center;justify-content:center;}
        .modal-overlay.open{display:flex;}
        .modal{background:#fff;border-radius:20px;padding:2rem;max-width:640px;width:90%;max-height:88vh;overflow-y:auto;box-shadow:0 25px 60px rgba(0,0,0,.2);}
        .modal h2{font-size:1.25rem;font-weight:800;color:var(--navy);margin-bottom:1rem;}
        .modal table{font-size:.82rem;} .modal thead th{padding:.6rem .75rem;} .modal td{padding:.55rem .75rem;}
        .modal .close-btn{background:var(--navy);color:#fff;border:none;border-radius:9px;padding:.5rem 1.2rem;font-size:.85rem;font-weight:600;cursor:pointer;margin-top:1.25rem;}
        .cr-row{display:flex;gap:1rem;flex-wrap:wrap;margin-bottom:1rem;}
        .cr-item{background:var(--bg);border-radius:10px;padding:.6rem 1rem;font-size:.82rem;}
        .cr-item strong{display:block;font-size:1rem;font-weight:800;color:var(--navy);}

        .progress-bar-wrap{background:#e2e8f0;border-radius:99px;height:8px;flex:1;}
        .progress-bar-fill{height:8px;border-radius:99px;background:linear-gradient(90deg,#1e2d5e,#3b82f6);}

        @media(max-width:720px){table{font-size:.72rem}td,th{padding:.55rem .45rem}.page-header{flex-direction:column}.stats{flex-direction:column}}
    </style>
</head>
<body>

<header class="navbar-wrap">
    <nav class="navbar">
        <a class="navbar-brand" href="index.php">
            <img src="logo.jpg" alt="Logo KKN" class="navbar-logo">
            <div class="navbar-title">
                <span class="line1">Recruitment Basic Korean</span>
                <span class="line2">Class Participant</span>
            </div>
        </a>
        <div class="navbar-links">
            <a href="index.php">Homepage</a>
            <a href="input.php">Input</a>
            <a href="history.php" class="active">History</a>
        </div>
    </nav>
</header>

<main class="main-page">

    <div class="page-header">
        <div class="page-header-text">
            <h1>Hasil Seleksi</h1>
            <p>Ranking peserta berdasarkan metode AHP (Analytic Hierarchy Process) — maks. 30 per kelas</p>
        </div>
        <div style="font-size:2.5rem;font-weight:900;color:var(--yellow);text-shadow:3px 3px 0 #1a237e;line-height:1;user-select:none">기초 한국어</div>
    </div>

    <!-- Stat Cards -->
    <div class="stats">
        <div class="stat-card">
            <div class="stat-icon si-yellow">🏆</div>
            <div><div class="stat-val"><?= $total_lolos ?></div><div class="stat-label">Peserta Lolos</div></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon si-red">❌</div>
            <div><div class="stat-val"><?= $total_peserta - $total_lolos ?></div><div class="stat-label">Tidak Lolos</div></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon si-green">👥</div>
            <div><div class="stat-val"><?= $total_peserta ?></div><div class="stat-label">Total Pendaftar</div></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon si-blue">🏫</div>
            <div><div class="stat-val"><?= count($kelas_groups) ?></div><div class="stat-label">Kelas Tersedia</div></div>
        </div>
    </div>

    <!-- AHP Info Bar -->
    <div class="ahp-bar">
        <span style="font-weight:700;color:var(--navy);font-size:.85rem;">⚖️ Metode: AHP</span>
        <span class="sep">|</span>
        <span class="ahp-tag">λ<sub>max</sub> = <?= round($lambda_max, 4) ?></span>
        <span class="ahp-tag">CI = <?= round($CI, 4) ?></span>
        <span class="ahp-tag <?= $cr_ok ? 'ahp-cr-ok' : 'ahp-cr-warn' ?>">
            CR = <?= round($CR, 4) ?> <?= $cr_ok ? '✓ Konsisten' : '⚠ Tidak Konsisten' ?>
        </span>
        <span class="sep">|</span>
        <button class="btn-info" onclick="document.getElementById('modalAHP').classList.add('open')">Lihat Detail Bobot</button>
    </div>

    <!-- Filter -->
    <div class="filter-bar">
        <div class="filter-group">
            <label>Kelas</label>
            <select id="filterKelas" onchange="applyFilter()">
                <option value="">Semua Kelas</option>
                <?php foreach (array_keys($kelas_groups) as $k): ?>
                    <option value="<?= htmlspecialchars($k) ?>">Kelas <?= htmlspecialchars($k) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-group">
            <label>Status</label>
            <select id="filterStatus" onchange="applyFilter()">
                <option value="">Semua</option>
                <option value="Lolos">Lolos</option>
                <option value="Tidak Lolos">Tidak Lolos</option>
            </select>
        </div>
        <div class="filter-group">
            <label>Cari</label>
            <input type="text" id="searchName" placeholder="Nama peserta..." oninput="applyFilter()">
        </div>
    </div>

    <div class="tab-nav">
        <button class="tab-btn active" onclick="switchTab('semua',this)">Semua</button>
        <?php foreach (array_keys($kelas_groups) as $k): ?>
            <button class="tab-btn" onclick="switchTab('<?= htmlspecialchars($k) ?>',this)">Kelas <?= htmlspecialchars($k) ?></button>
        <?php endforeach; ?>
    </div>

    <div class="table-card">
        <table>
            <thead>
                <tr>
                    <th>Rank</th>
                    <th>Nama Peserta</th>
                    <th>Kelas</th>
                    <?php foreach ($kriteria_labels as $kode => $nama): ?>
                        <th title="<?= htmlspecialchars($nama) ?>"><?= $kode ?></th>
                    <?php endforeach; ?>
                    <th>Skor AHP</th>
                    <th>Skor Raw</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody id="tableBody">
                <?php foreach ($sorted_peserta as $p): ?>
                <tr data-kelas="<?= htmlspecialchars($p['jenis_kelas']) ?>"
                    data-status="<?= htmlspecialchars($p['status']) ?>"
                    data-nama="<?= strtolower(htmlspecialchars($p['nama_lengkap'])) ?>">
                    <td><span class="rank-badge <?= match($p['rank']) { 1=>'rank-1', 2=>'rank-2', 3=>'rank-3', default=>'rank-n' } ?>"><?= $p['rank'] ?></span></td>
                    <td><?= htmlspecialchars($p['nama_lengkap']) ?></td>
                    <td><span class="kelas-badge"><?= htmlspecialchars($p['jenis_kelas']) ?></span></td>
                    <?php foreach ($fields as $f): ?>
                        <td><?= (int)$p[$f] ?></td>
                    <?php endforeach; ?>
                    <td class="skor-val"><?= number_format($p['skor_ahp'], 5) ?></td>
                    <td class="skor-val"><?= (int)$p['skor_raw'] ?></td>
                    <td><span class="status-badge <?= $p['status']==='Lolos' ? 's-lolos' : 's-tidak' ?>">
                        <?= $p['status']==='Lolos' ? '✓' : '✗' ?> <?= htmlspecialchars($p['status']) ?>
                    </span></td>
                    <td>
                        <?php if ($is_admin): ?>
                        <form method="POST" style="display:inline-block;margin-right:.4rem">
                            <input type="hidden" name="set_status_id" value="<?= (int)($p['id_peserta'] ?? 0) ?>">
                            <select name="manual_status" onchange="this.form.submit()" style="font-size:.78rem;padding:.2rem .4rem">
                                <option value="" <?= empty($p['manual_status']) ? 'selected' : '' ?>>Default</option>
                                <option value="Lolos" <?= ($p['manual_status']==='Lolos') ? 'selected' : '' ?>>Lolos</option>
                                <option value="Tidak Lolos" <?= ($p['manual_status']==='Tidak Lolos') ? 'selected' : '' ?>>Tidak Lolos</option>
                            </select>
                        </form>
                        <?php endif; ?>
                        <form method="POST" onsubmit="return confirm('Hapus peserta ini?')" style="display:inline-block">
                            <input type="hidden" name="delete_id" value="<?= (int)($p['id_peserta'] ?? 0) ?>">
                            <button type="submit" class="trash-btn" aria-label="Hapus">🗑️</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <div class="pagination">
            <span id="pageInfo">–</span>
            <div class="page-btns" id="pageBtns"></div>
        </div>
    </div>

</main>

<!-- ── Modal Detail Bobot AHP ── -->
<div class="modal-overlay" id="modalAHP">
    <div class="modal">
        <h2>⚖️ Detail Perhitungan AHP</h2>

        <div class="cr-row">
            <div class="cr-item"><strong><?= round($lambda_max, 4) ?></strong>λ<sub>max</sub></div>
            <div class="cr-item"><strong><?= round($CI, 4) ?></strong>Consistency Index (CI)</div>
            <div class="cr-item"><strong>1.24</strong>Random Index (RI, n=6)</div>
            <div class="cr-item" style="<?= $cr_ok ? 'color:#15803d' : 'color:#dc2626' ?>">
                <strong><?= round($CR, 4) ?></strong>CR <?= $cr_ok ? '✓ ≤ 0.10 (Konsisten)' : '⚠ > 0.10' ?>
            </div>
        </div>

        <p style="font-size:.82rem;color:var(--muted);margin-bottom:1rem;">
            Bobot dihitung dari matriks perbandingan berpasangan skala Saaty. CR ≤ 0.10 berarti matriks konsisten dan bobot valid.
        </p>

        <table>
            <thead>
                <tr>
                    <th style="text-align:left">Kode</th>
                    <th style="text-align:left">Kriteria</th>
                    <th>Bobot</th>
                    <th style="min-width:120px">Proporsi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($bobot_display as $b): ?>
                <tr>
                    <td style="font-weight:700;color:var(--navy)"><?= $b['kode'] ?></td>
                    <td style="text-align:left;font-size:.8rem"><?= htmlspecialchars($b['nama']) ?></td>
                    <td style="font-family:monospace;font-weight:600"><?= $b['bobot'] ?>%</td>
                    <td style="padding:.4rem .75rem">
                        <div style="display:flex;align-items:center;gap:.5rem">
                            <div class="progress-bar-wrap">
                                <div class="progress-bar-fill" style="width:<?= $b['bobot'] ?>%"></div>
                            </div>
                            <span style="font-size:.75rem;color:var(--muted);white-space:nowrap"><?= $b['bobot'] ?>%</span>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <p style="font-size:.78rem;color:var(--muted);margin-top:1rem;">
            <strong>Cara baca:</strong> Skor AHP peserta = Σ (nilai kriteria / nilai maks kriteria) × bobot AHP. Peserta dengan skor tertinggi di tiap kelas mendapat status <strong>Lolos</strong> (maks 30 per kelas).
        </p>

        <button class="close-btn" onclick="document.getElementById('modalAHP').classList.remove('open')">Tutup</button>
    </div>
</div>

<script>
const PER_PAGE = 20;
let curPage = 1, activeTab = 'semua';

const allRows = () => [...document.querySelectorAll('#tableBody tr')];

function visibleRows() {
    const kelas  = document.getElementById('filterKelas').value;
    const status = document.getElementById('filterStatus').value;
    const nama   = document.getElementById('searchName').value.toLowerCase();
    return allRows().filter(tr =>
        (!kelas  || tr.dataset.kelas  === kelas)  &&
        (!status || tr.dataset.status === status) &&
        (!nama   || tr.dataset.nama.includes(nama)) &&
        (activeTab === 'semua' || tr.dataset.kelas === activeTab)
    );
}

function render() {
    const vis = visibleRows();
    const total = vis.length;
    const start = (curPage - 1) * PER_PAGE;
    const end   = Math.min(start + PER_PAGE, total);

    allRows().forEach(tr => tr.style.display = 'none');
    vis.slice(start, end).forEach(tr => tr.style.display = '');

    document.getElementById('pageInfo').textContent =
        total === 0 ? 'Tidak ada data' :
        `Menampilkan ${start + 1}–${end} dari ${total} peserta`;

    const pages  = Math.ceil(total / PER_PAGE);
    const btnsEl = document.getElementById('pageBtns');
    btnsEl.innerHTML = '';
    if (pages > 1) {
        for (let i = 1; i <= pages; i++) {
            const b = document.createElement('button');
            b.textContent = i;
            if (i === curPage) b.classList.add('active');
            b.onclick = () => { curPage = i; render(); };
            btnsEl.appendChild(b);
        }
    }
}

function applyFilter() { curPage = 1; render(); }

function switchTab(tab, btn) {
    activeTab = tab;
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    document.getElementById('filterKelas').value = tab === 'semua' ? '' : tab;
    curPage = 1; render();
}

// Tutup modal klik di luar
document.getElementById('modalAHP').addEventListener('click', function(e) {
    if (e.target === this) this.classList.remove('open');
});

render();
</script>
</body>
</html>