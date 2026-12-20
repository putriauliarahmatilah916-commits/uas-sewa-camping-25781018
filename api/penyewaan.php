<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    requireAuth();

    $noHp = trim((string)($_GET['no_hp'] ?? ''));

    if ($noHp !== '') {
        $stmt = getDb()->prepare("
            SELECT
                p.id,
                p.nama_penyewa,
                p.no_hp,
                p.tanggal_ambil,
                p.tanggal_kembali,
                p.status,
                p.catatan,
                CASE
                    WHEN p.status = 'diambil' AND CURDATE() > p.tanggal_kembali THEN 1
                    ELSE 0
                END AS terlambat,
                GROUP_CONCAT(CONCAT(a.nama_alat, ' (', dp.jumlah, ')') SEPARATOR ', ') AS daftar_alat
            FROM penyewaan p
            LEFT JOIN detail_penyewaan dp ON dp.penyewaan_id = p.id
            LEFT JOIN alat a ON a.id = dp.alat_id
            WHERE p.no_hp LIKE :hp
            GROUP BY p.id
            ORDER BY p.tanggal_ambil DESC, p.id DESC
        ");
        $stmt->execute([':hp' => '%' . $noHp . '%']);
        jsonResponse(200, ['ok' => true, 'mode' => 'riwayat', 'data' => $stmt->fetchAll()]);
    }

    $stmt = getDb()->query("
        SELECT
            p.id,
            p.nama_penyewa,
            p.no_hp,
            p.tanggal_ambil,
            p.tanggal_kembali,
            p.status,
            p.catatan,
            GREATEST(DATEDIFF(CURDATE(), p.tanggal_kembali), 0) AS hari_terlambat,
            CASE WHEN CURDATE() > p.tanggal_kembali THEN 1 ELSE 0 END AS is_terlambat,
            GROUP_CONCAT(CONCAT(a.nama_alat, ' (', dp.jumlah, ')') SEPARATOR ', ') AS daftar_alat
        FROM penyewaan p
        LEFT JOIN detail_penyewaan dp ON dp.penyewaan_id = p.id
        LEFT JOIN alat a ON a.id = dp.alat_id
        WHERE p.status = 'diambil'
        GROUP BY p.id
        ORDER BY is_terlambat DESC, p.tanggal_kembali ASC, p.id ASC
    ");

    jsonResponse(200, ['ok' => true, 'mode' => 'belum_kembali', 'data' => $stmt->fetchAll()]);
}

if ($method === 'POST') {
    requireAuth();

    $data       = json_decode(file_get_contents('php://input'), true) ?? [];
    $namaSewa   = trim((string)($data['nama_penyewa'] ?? ''));
    $noHp       = trim((string)($data['no_hp'] ?? ''));
    $tglAmbil   = trim((string)($data['tanggal_ambil'] ?? ''));
    $tglKembali = trim((string)($data['tanggal_kembali'] ?? ''));
    $catatan    = isset($data['catatan']) ? trim((string)$data['catatan']) : null;
    $items      = $data['items'] ?? [];

    if ($namaSewa === '' || $noHp === '' || $tglAmbil === '' || $tglKembali === '') {
        jsonResponse(400, ['ok' => false, 'pesan' => 'Nama penyewa, no HP, tanggal ambil, dan tanggal kembali wajib diisi.']);
    }
    if ($tglKembali < $tglAmbil) {
        jsonResponse(400, ['ok' => false, 'pesan' => 'Tanggal kembali tidak boleh lebih awal dari tanggal ambil.']);
    }
    if (!is_array($items) || count($items) === 0) {
        jsonResponse(400, ['ok' => false, 'pesan' => 'Pilih minimal satu alat yang disewa.']);
    }

    $pdo = getDb();
    try {
        $pdo->beginTransaction();

        foreach ($items as $item) {
            $alatId = filter_var($item['alat_id'] ?? null, FILTER_VALIDATE_INT);
            $jumlah = filter_var($item['jumlah'] ?? null, FILTER_VALIDATE_INT);

            if ($alatId === false || $jumlah === false || $jumlah <= 0) {
                throw new RuntimeException('Data alat atau jumlah sewa tidak valid.');
            }

            $stmtAlat = $pdo->prepare('SELECT id, nama_alat, total_stok FROM alat WHERE id = :id FOR UPDATE');
            $stmtAlat->execute([':id' => $alatId]);
            $alat = $stmtAlat->fetch();
            if (!$alat) {
                throw new RuntimeException("Alat dengan ID {$alatId} tidak ditemukan.");
            }

            $stmtPakai = $pdo->prepare("
                SELECT COALESCE(SUM(dp.jumlah), 0) AS terpakai
                FROM detail_penyewaan dp
                JOIN penyewaan p ON p.id = dp.penyewaan_id
                WHERE dp.alat_id = :alat_id
                  AND p.status IN ('dipesan', 'diambil')
                  AND p.tanggal_ambil <= :tgl_kembali
                  AND p.tanggal_kembali >= :tgl_ambil
            ");
            $stmtPakai->execute([
                ':alat_id'     => $alatId,
                ':tgl_kembali' => $tglKembali,
                ':tgl_ambil'   => $tglAmbil,
            ]);
            $terpakai = (int)$stmtPakai->fetchColumn();
            $tersedia = (int)$alat['total_stok'] - $terpakai;

            if ($jumlah > $tersedia) {
                throw new RuntimeException("Stok {$alat['nama_alat']} tidak cukup. Tersedia: {$tersedia}, diminta: {$jumlah}.");
            }
        }

        $stmtSewa = $pdo->prepare("
            INSERT INTO penyewaan (nama_penyewa, no_hp, tanggal_ambil, tanggal_kembali, status, catatan)
            VALUES (:nama, :hp, :ambil, :kembali, 'dipesan', :catatan)
        ");
        $stmtSewa->execute([
            ':nama'    => $namaSewa,
            ':hp'      => $noHp,
            ':ambil'   => $tglAmbil,
            ':kembali' => $tglKembali,
            ':catatan' => $catatan,
        ]);
        $penyewaanId = (int)$pdo->lastInsertId();

        $stmtDetail = $pdo->prepare('INSERT INTO detail_penyewaan (penyewaan_id, alat_id, jumlah) VALUES (:pid, :aid, :jml)');
        foreach ($items as $item) {
            $stmtDetail->execute([
                ':pid' => $penyewaanId,
                ':aid' => (int)$item['alat_id'],
                ':jml' => (int)$item['jumlah'],
            ]);
        }

        $pdo->commit();
        jsonResponse(201, [
            'ok'    => true,
            'pesan' => 'Penyewaan berhasil dicatat.',
            'id'    => $penyewaanId
        ]);
    } catch (RuntimeException $e) {
        $pdo->rollBack();
        jsonResponse(400, ['ok' => false, 'pesan' => $e->getMessage()]);
    } catch (Throwable $e) {
        $pdo->rollBack();
        jsonResponse(500, ['ok' => false, 'pesan' => 'Gagal menyimpan penyewaan.']);
    }
}

if ($method === 'PATCH') {
    requireAuth();

    $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
    if ($id === false || $id <= 0) {
        jsonResponse(400, ['ok' => false, 'pesan' => 'ID penyewaan tidak valid.']);
    }

    $data        = json_decode(file_get_contents('php://input'), true) ?? [];
    $statusBaru  = trim((string)($data['status'] ?? ''));
    $statusValid = ['dipesan', 'diambil', 'kembali', 'batal'];

    if (!in_array($statusBaru, $statusValid, true)) {
        jsonResponse(400, ['ok' => false, 'pesan' => 'Status tidak valid.']);
    }

    $stmt = getDb()->prepare('UPDATE penyewaan SET status = :status WHERE id = :id');
    $stmt->execute([':status' => $statusBaru, ':id' => $id]);

    if ($stmt->rowCount() === 0) {
        jsonResponse(404, ['ok' => false, 'pesan' => 'Data penyewaan tidak ditemukan.']);
    }

    jsonResponse(200, [
        'ok'    => true,
        'pesan' => "Status penyewaan diubah menjadi '{$statusBaru}'. Data tetap tersimpan."
    ]);
}

jsonResponse(405, ['ok' => false, 'pesan' => 'Metode tidak diizinkan.']);