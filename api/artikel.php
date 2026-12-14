<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

function jsonResponse(int $status, array $payload): void {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function isLoggedIn(): bool {
    return isset($_SESSION['user']) && !empty($_SESSION['user']);
}

function verifyCsrf(): bool {
    $sent = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    $saved = $_SESSION['csrf_token'] ?? '';
    return is_string($sent) && is_string($saved) && $saved !== ''
        && hash_equals($saved, $sent);
}

$configPath = dirname(__DIR__) . '/config.php';
if (!is_file($configPath)) {
    jsonResponse(500, ['success' => false, 'message' => 'File konfigurasi tidak ditemukan.']);
}
$config = require $configPath;
if (!is_array($config) || !isset($config['host'], $config['username'], $config['password'], $config['db_name'])) {
    jsonResponse(500, ['success' => false, 'message' => 'Konfigurasi database tidak lengkap.']);
}

try {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $conn = new mysqli(
        (string)$config['host'],
        (string)$config['username'],
        (string)$config['password'],
        (string)$config['db_name']
    );
    $conn->set_charset('utf8mb4');

    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

    if ($method === 'GET') {
        $result = $conn->query('SELECT id, judul, isi FROM artikel ORDER BY id DESC');
        $data = [];
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
        jsonResponse(200, ['success' => true, 'data' => $data]);
    }

    if (!in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
        header('Allow: GET, POST, PUT, PATCH, DELETE');
        jsonResponse(405, ['success' => false, 'message' => 'Method tidak diizinkan.']);
    }

    if (!isLoggedIn()) {
        jsonResponse(401, ['success' => false, 'message' => 'Silakan login terlebih dahulu.']);
    }
    if (!verifyCsrf()) {
        jsonResponse(403, ['success' => false, 'message' => 'Token CSRF tidak valid. Muat ulang halaman demo.']);
    }

    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    if ($method !== 'POST' && (!$id || $id < 1)) {
        jsonResponse(400, ['success' => false, 'message' => 'ID tidak valid.']);
    }

    if ($method === 'POST' || $method === 'PUT' || $method === 'PATCH') {
        $raw = file_get_contents('php://input');
        $input = json_decode($raw ?: '', true);
        if (!is_array($input)) {
            jsonResponse(400, ['success' => false, 'message' => 'Body harus berupa JSON yang valid.']);
        }

        $judul = trim((string)($input['judul'] ?? ''));
        $isi = trim((string)($input['isi'] ?? ''));

        if ($method === 'POST' || $method === 'PUT') {
            if ($judul === '' || $isi === '') {
                jsonResponse(400, ['success' => false, 'message' => 'Judul dan isi wajib diisi.']);
            }
        } elseif ($judul === '' && $isi === '') {
            jsonResponse(400, ['success' => false, 'message' => 'Isi minimal satu kolom yang akan diperbarui.']);
        }

        if ($method === 'POST') {
            $stmt = $conn->prepare('INSERT INTO artikel (judul, isi) VALUES (?, ?)');
            $stmt->bind_param('ss', $judul, $isi);
            $stmt->execute();
            jsonResponse(201, ['success' => true, 'message' => 'Artikel berhasil ditambahkan.', 'id' => $conn->insert_id]);
        }

        if ($method === 'PUT') {
            $stmt = $conn->prepare('UPDATE artikel SET judul = ?, isi = ? WHERE id = ?');
            $stmt->bind_param('ssi', $judul, $isi, $id);
            $stmt->execute();
            if ($stmt->affected_rows === 0) {
                $check = $conn->prepare('SELECT id FROM artikel WHERE id = ?');
                $check->bind_param('i', $id);
                $check->execute();
                if ($check->get_result()->num_rows === 0) {
                    jsonResponse(404, ['success' => false, 'message' => 'Artikel tidak ditemukan.']);
                }
            }
            jsonResponse(200, ['success' => true, 'message' => 'Artikel berhasil diperbarui.']);
        }

        if ($method === 'PATCH') {
            $fields = [];
            $types = '';
            $values = [];
            if ($judul !== '') { $fields[] = 'judul = ?'; $types .= 's'; $values[] = $judul; }
            if ($isi !== '') { $fields[] = 'isi = ?'; $types .= 's'; $values[] = $isi; }
            $types .= 'i';
            $values[] = $id;
            $sql = 'UPDATE artikel SET ' . implode(', ', $fields) . ' WHERE id = ?';
            $stmt = $conn->prepare($sql);
            $stmt->bind_param($types, ...$values);
            $stmt->execute();
            if ($stmt->affected_rows === 0) {
                $check = $conn->prepare('SELECT id FROM artikel WHERE id = ?');
                $check->bind_param('i', $id);
                $check->execute();
                if ($check->get_result()->num_rows === 0) {
                    jsonResponse(404, ['success' => false, 'message' => 'Artikel tidak ditemukan.']);
                }
            }
            jsonResponse(200, ['success' => true, 'message' => 'Artikel berhasil diperbarui sebagian.']);
        }
    }

    if ($method === 'DELETE') {
        $stmt = $conn->prepare('DELETE FROM artikel WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        if ($stmt->affected_rows === 0) {
            jsonResponse(404, ['success' => false, 'message' => 'Artikel tidak ditemukan.']);
        }
        jsonResponse(200, ['success' => true, 'message' => 'Artikel berhasil dihapus.']);
    }

    jsonResponse(405, ['success' => false, 'message' => 'Method tidak diizinkan.']);
} catch (Throwable $e) {
    error_log('API artikel: ' . $e->getMessage());
    jsonResponse(500, ['success' => false, 'message' => 'Terjadi kesalahan pada server. Periksa tabel dan koneksi database.']);
}
