<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    requireAuth();

    $tglAmbil   = $_GET['tanggal_ambil'] ?? null;
    $tglKembali = $_GET['tanggal_kembali'] ?? null;

    if ($tglAmbil && $tglKembali) {
        if ($tglKembali < $tglAmbil) {
            jsonResponse(400, ['ok' => false, 'pesan' => 'Tanggal kembali tidak boleh lebih awal dari tanggal ambil.']);
        }

        $sql = "
            SELECT
                a.id,
                a.nama_alat,
                a.jenis,
                a.kapasitas,
                a.total_stok,
                COALESCE(terpakai.jumlah_terpakai, 0) AS terpakai,
                GREATEST(a.total_stok - COALESCE(terpakai.jumlah_terpakai, 0), 0) AS tersedia
            FROM alat a
            LEFT JOIN (
                SELECT
                    dp.alat_id,
                    SUM(dp.jumlah) AS jumlah_terpakai
                FROM detail_penyewaan dp
                JOIN penyewaan p ON p.id = dp.penyewaan_id
                WHERE p.status IN ('dipesan', 'diambil')
                  AND p.tanggal_ambil <= :tgl_kembali
                  AND p.tanggal_kembali >= :tgl_ambil
                GROUP BY dp.alat_id
            ) terpakai ON terpakai.alat_id = a.id
            ORDER BY a.jenis ASC, a.nama_alat ASC
        ";
        $stmt = getDb()->prepare($sql);
        $stmt->execute([
            ':tgl_ambil'   => $tglAmbil,
            ':tgl_kembali' => $tglKembali,
        ]);
    } else {
        $sql = "
            SELECT id, nama_alat, jenis, kapasitas, total_stok, total_stok AS tersedia
            FROM alat
            ORDER BY jenis ASC, nama_alat ASC
        ";
        $stmt = getDb()->query($sql);
    }

    jsonResponse(200, ['ok' => true, 'data' => $stmt->fetchAll()]);
}

if ($method === 'POST') {
    requireAuth();

    $data      = json_decode(file_get_contents('php://input'), true) ?? [];
    $namaAlat  = trim((string)($data['nama_alat'] ?? ''));
    $jenis     = trim((string)($data['jenis'] ?? ''));
    $kapasitas = isset($data['kapasitas']) && trim((string)$data['kapasitas']) !== ''
        ? trim((string)$data['kapasitas'])
        : null;
    $totalStok = filter_var($data['total_stok'] ?? null, FILTER_VALIDATE_INT);

    $jenisValid = ['tenda', 'tas', 'kompor', 'perlengkapan', 'lainnya'];
    if ($namaAlat === '' || !in_array($jenis, $jenisValid, true)) {
        jsonResponse(400, ['ok' => false, 'pesan' => 'Nama alat dan jenis alat valid wajib diisi.']);
    }
    if ($totalStok === false || $totalStok < 0) {
        jsonResponse(400, ['ok' => false, 'pesan' => 'Total stok harus berupa bilangan bulat >= 0.']);
    }
    if (in_array($jenis, ['tenda', 'tas'], true) && $kapasitas === null) {
        jsonResponse(400, ['ok' => false, 'pesan' => 'Kapasitas wajib diisi untuk jenis tenda atau tas.']);
    }

    $stmt = getDb()->prepare('INSERT INTO alat (nama_alat, jenis, kapasitas, total_stok) VALUES (:n, :j, :k, :s)');
    $stmt->execute([
        ':n' => $namaAlat,
        ':j' => $jenis,
        ':k' => $kapasitas,
        ':s' => $totalStok,
    ]);

    jsonResponse(201, [
        'ok'    => true,
        'pesan' => 'Alat berhasil ditambahkan.',
        'id'    => (int)getDb()->lastInsertId()
    ]);
}

jsonResponse(405, ['ok' => false, 'pesan' => 'Metode tidak diizinkan.']);