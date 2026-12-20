<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    jsonResponse(200, [
        'ok'   => true,
        'user' => $_SESSION['user'] ?? null
    ]);
}

if ($method === 'POST') {
    $data   = json_decode(file_get_contents('php://input'), true) ?? [];
    $action = $data['action'] ?? 'login';

    if ($action === 'logout') {
        $_SESSION = [];
        session_destroy();
        jsonResponse(200, ['ok' => true, 'pesan' => 'Berhasil keluar.']);
    }

    $username = trim((string)($data['username'] ?? ''));
    $password = (string)($data['password'] ?? '');

    if ($username === '' || $password === '') {
        jsonResponse(400, ['ok' => false, 'pesan' => 'Username dan password wajib diisi.']);
    }

    $stmt = getDb()->prepare('SELECT id, username, nama_lengkap, password_hash FROM users WHERE username = :u LIMIT 1');
    $stmt->execute([':u' => $username]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        jsonResponse(401, ['ok' => false, 'pesan' => 'Username atau password salah.']);
    }

    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id'           => (int)$user['id'],
        'username'     => $user['username'],
        'nama_lengkap' => $user['nama_lengkap'],
    ];

    jsonResponse(200, [
        'ok'   => true,
        'pesan' => 'Login berhasil.',
        'user' => $_SESSION['user']
    ]);
}

jsonResponse(405, ['ok' => false, 'pesan' => 'Metode tidak diizinkan.']);