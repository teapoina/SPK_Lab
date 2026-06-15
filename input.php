<?php
require_once 'koneksi.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan'])) {
    $jenis_kelas = $koneksi->real_escape_string($_POST['jenis_kelas'] ?? '');
    $nama_lengkap = $koneksi->real_escape_string($_POST['nama_lengkap'] ?? '');
    $k1 = (int)($_POST['kriteria_1'] ?? 0);
    $k2 = (int)($_POST['kriteria_2'] ?? 0);
    $k3 = (int)($_POST['kriteria_3'] ?? 0);
    $k4 = (int)($_POST['kriteria_4'] ?? 0);
    $k5 = (int)($_POST['kriteria_5'] ?? 0);
    $k6 = (int)($_POST['kriteria_6'] ?? 0);

    $stmt = mysqli_prepare($koneksi, "INSERT INTO peserta (jenis_kelas, nama_lengkap, kriteria_1, kriteria_2, kriteria_3, kriteria_4, kriteria_5, kriteria_6) VALUES (?,?,?,?,?,?,?,?)");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'ssiiiiii', $jenis_kelas, $nama_lengkap, $k1, $k2, $k3, $k4, $k5, $k6);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        header('Location: history.php');
        exit;
    } else {
        $error_db = mysqli_error($koneksi);
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recruitment Basic Korean Class Participant</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="stylenav.css">
    <style>
        :root {
            --navy: #2b3990;
            --yellow: #f5c518;
            --bg: #e8eef8;
            --text: #1e2d5e;
            --muted: #64748b;
            --border: #dde3f0;
        }
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: var(--bg);
            color: var(--text);
        }
        .main-page {
            max-width: 64rem;
            margin: 0 auto;
            padding: 2.5rem 1rem 5rem;
        }
        .korean-text-shadow {
            text-shadow: 4px 4px 0px #1a237e;
        }
        .page-header { display:flex; align-items:flex-start; justify-content:space-between; margin-bottom:2rem; gap:1rem; }
        .page-header-text h1 { font-size:2rem; font-weight:800; color:var(--navy); letter-spacing:-.025em; }
        .page-header-text p { color:var(--muted); font-size:.9rem; margin-top:.3rem; }

    </style>
</head>
<body class="min-h-screen pb-16 antialiased">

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
                <a href="input.php" class="active">Input</a>
                <a href="history.php">History</a>
            </div>
        </nav>
</header>

    <main class="main-page">
        
        <div class="page-header">
        <div class="page-header-text">
                <h1>Input Data Peserta</h1>
                <p>Masukkan data peserta serta nilai setiap kategorinya.</p>
            </div>
            <div style="font-size:2.5rem;font-weight:900;color:var(--yellow);text-shadow:3px 3px 0 #1a237e;line-height:1;user-select:none">기초 한국어</div>
        </div>

        <form action="" method="POST" class="space-y-6">
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                
                <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-[0_2px_8px_rgba(0,0,0,0.06)] hover:shadow-[0_8px_30px_rgb(0,0,0,0.04)] transition-shadow duration-300">
                    <div class="flex items-center space-x-3 mb-5">
                        <div class="w-10 h-10 bg-amber-400/10 text-amber-500 rounded-xl flex items-center justify-center shadow-inner">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>
                        </div>
                        <h3 class="text-base font-bold text-slate-800">Kelas</h3>
                    </div>
                    <div class="space-y-1.5">
                            <label class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Jenis Kelas</label>
                            <select name="jenis_kelas" required class="w-full px-4 py-2.5 text-xs font-medium bg-[#e8eef8]/50 border border-slate-200 rounded-xl focus:outline-none focus:ring-4 focus:ring-[#2b3990]/12 focus:border-[#3b82f6] focus:bg-white transition-all duration-200 placeholder:text-slate-400">
                                <option value="A">Kelas A</option>
                                <option value="B">Kelas B</option>
                            </select>
                        </div>
                </div>

                <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-[0_2px_8px_rgba(0,0,0,0.06)] hover:shadow-[0_8px_30px_rgb(0,0,0,0.04)] transition-shadow duration-300">
                    <div class="flex items-center space-x-3 mb-5">
                        <div class="w-10 h-10 bg-amber-400/10 text-amber-500 rounded-xl flex items-center justify-center shadow-inner">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                        </div>
                        <h3 class="text-base font-bold text-slate-800">Data Peserta</h3>
                    </div>
                    <div class="space-y-1.5">
                        <label class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Nama Lengkap</label>
                        <input type="text" name="nama_lengkap" placeholder="Masukkan nama peserta..." required
                               class="w-full px-4 py-2.5 text-xs font-medium bg-[#e8eef8]/50 border border-slate-200 rounded-xl focus:outline-none focus:ring-4 focus:ring-[#2b3990]/12 focus:border-[#3b82f6] focus:bg-white transition-all duration-200 placeholder:text-slate-400">
                    </div>
                </div>

            </div>

            <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-[0_2px_8px_rgba(0,0,0,0.06)]">
                <div class="flex items-center space-x-3 mb-6 border-b border-slate-100 pb-4">
                    <div class="w-10 h-10 bg-[#f5c518] text-[#1e2d5e] rounded-xl flex items-center justify-center shadow-md shadow-amber-400/20">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"></path></svg>
                    </div>
                    <h3 class="text-lg font-extrabold text-slate-800 tracking-tight">Kriteria Penilaian</h3>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-5">
                    
                    <div class="space-y-1.5">
                        <label class="text-[11px] font-bold text-slate-600">Tempat Tinggal & Kesanggupan Offline</label>
                           <input type="number" name="kriteria_1" placeholder="0-2" min="0" max="2" required
                               class="w-full px-4 py-2.5 text-xs font-medium bg-[#e8eef8]/50 border border-slate-200 rounded-xl focus:outline-none focus:ring-4 focus:ring-[#2b3990]/12 focus:border-[#3b82f6] focus:bg-white transition-all duration-200 placeholder:text-slate-400">
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-[11px] font-bold text-slate-600">Pernah Mengikuti Program Serupa</label>
                           <input type="number" name="kriteria_2" placeholder="0-2" min="0" max="2" required
                               class="w-full px-4 py-2.5 text-xs font-medium bg-[#e8eef8]/50 border border-slate-200 rounded-xl focus:outline-none focus:ring-4 focus:ring-[#2b3990]/12 focus:border-[#3b82f6] focus:bg-white transition-all duration-200 placeholder:text-slate-400">
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-[11px] font-bold text-slate-600">Motivasi & Minat</label>
                           <input type="number" name="kriteria_3" placeholder="0-5" min="0" max="5" required
                               class="w-full px-4 py-2.5 text-xs font-medium bg-[#e8eef8]/50 border border-slate-200 rounded-xl focus:outline-none focus:ring-4 focus:ring-[#2b3990]/12 focus:border-[#3b82f6] focus:bg-white transition-all duration-200 placeholder:text-slate-400">
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-[11px] font-bold text-slate-600">Kesiapan & Pengetahuan Dasar</label>
                           <input type="number" name="kriteria_4" placeholder="0-10" min="0" max="10" required
                               class="w-full px-4 py-2.5 text-xs font-medium bg-[#e8eef8]/50 border border-slate-200 rounded-xl focus:outline-none focus:ring-4 focus:ring-[#2b3990]/12 focus:border-[#3b82f6] focus:bg-white transition-all duration-200 placeholder:text-slate-400">
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-[11px] font-bold text-slate-600">Pengalaman & Keterampilan</label>
                           <input type="number" name="kriteria_5" placeholder="0-8" min="0" max="8" required
                               class="w-full px-4 py-2.5 text-xs font-medium bg-[#e8eef8]/50 border border-slate-200 rounded-xl focus:outline-none focus:ring-4 focus:ring-[#2b3990]/12 focus:border-[#3b82f6] focus:bg-white transition-all duration-200 placeholder:text-slate-400">
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-[11px] font-bold text-slate-600">Komitmen Waktu</label>
                           <input type="number" name="kriteria_6" placeholder="0-3" min="0" max="3" required
                               class="w-full px-4 py-2.5 text-xs font-medium bg-[#e8eef8]/50 border border-slate-200 rounded-xl focus:outline-none focus:ring-4 focus:ring-[#2b3990]/12 focus:border-[#3b82f6] focus:bg-white transition-all duration-200 placeholder:text-slate-400">
                    </div>

                </div>
            </div>

            <div class="text-center pt-4">
                <button type="submit" name="simpan" class="bg-[#1e2d5e] hover:bg-[#2a3f7e] text-white px-10 py-3.5 rounded-xl font-bold text-xs tracking-wider uppercase shadow-[0_6px_20px_rgba(30,45,94,0.25)] hover:shadow-[0_6px_25px_rgba(30,45,94,0.4)] transition-all duration-200 transform hover:-translate-y-0.5 active:translate-y-0 cursor-pointer">
                    Simpan Data Peserta
                </button>
            </div>

        </form>

        <?php
        if (isset($_POST['simpan'])) {
            $nama_lengkap  = $_POST['nama_lengkap'] ?? '';
            
            echo "
            <div class='mt-6 p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl text-xs text-center font-semibold shadow-sm flex items-center justify-center space-x-2'>
                <span>✨ Data peserta <strong>[ " . htmlspecialchars($nama_lengkap) . " ]</strong> berhasil tersimpan ke sistem!</span>
            </div>
            ";
        }
        ?>

    </main>

</body>
</html>