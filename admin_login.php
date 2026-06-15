<?php
session_start();
require_once 'admin_config.php';

if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    session_unset();
    session_destroy();
    header('Location: admin_login.php'); exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pw = $_POST['password'] ?? '';
    if ($pw === $ADMIN_PASSWORD) {
        $_SESSION['is_admin'] = true;
        header('Location: history.php'); exit;
    } else {
        $error = 'Password salah';
    }
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Admin Login</title>
    <link rel="stylesheet" href="stylenav.css">
    <style>body{font-family:Inter,system-ui,Arial;background:#f3f6fb;padding:3rem}</style>
    </head>
<body>
    <main class="main-page" style="max-width:420px;margin:0 auto">
        <h2 style="margin-bottom:1rem">Masuk sebagai Admin</h2>
        <?php if ($error): ?>
            <div style="background:#fee2e2;color:#991b1b;padding:.6rem;border-radius:8px;margin-bottom:1rem"><?=htmlspecialchars($error)?></div>
        <?php endif; ?>
        <form method="POST">
            <label style="display:block;margin-bottom:.5rem">Password</label>
            <input name="password" type="password" required style="width:100%;padding:.6rem;border-radius:8px;border:1px solid #cbd5e1;margin-bottom:1rem">
            <div style="text-align:right">
                <button type="submit" style="background:#1e2d5e;color:#fff;padding:.6rem 1rem;border-radius:8px;border:none">Masuk</button>
            </div>
        </form>
        <p style="margin-top:1rem;font-size:.85rem;color:#64748b">Password default disimpan di <code>admin_config.php</code>. Ganti sebelum produksi.</p>
        <?php if (isset($_SESSION['is_admin']) && $_SESSION['is_admin']): ?>
            <p style="margin-top:1rem"><a href="admin_login.php?action=logout">Logout</a></p>
        <?php endif; ?>
    </main>
</body>
</html>
