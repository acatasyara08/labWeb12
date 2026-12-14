<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
    <title>Demo REST API Artikel</title>
</head>
<body>
    <h2>Daftar Artikel dari API</h2>
    <div id="daftar-artikel" aria-live="polite">Data akan dimuat...</div>

    <h2>Tambah Artikel melalui Fetch</h2>
    <form id="form-artikel">
        <label for="judul">Judul</label><br>
        <input type="text" id="judul" required><br><br>

        <label for="isi">Isi</label><br>
        <textarea id="isi" required></textarea><br><br>

        <button type="submit">Simpan Artikel</button>
    </form>
    <p id="pesan-api" aria-live="polite"></p>

    <script src="/lab10_php_oop/assets/js/artikel-api.js" defer></script>
</body>
</html>
