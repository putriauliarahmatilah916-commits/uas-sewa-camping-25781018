<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/secret.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(405, ['ok' => false, 'pesan' => 'Metode tidak diizinkan.']);
}

requireAuth();

if (
    OMNI_API_KEY === '' ||
    OMNI_MODEL === '' ||
    str_starts_with(OMNI_API_KEY, 'ISI_') ||
    str_starts_with(OMNI_MODEL, 'ISI_')
) {
    jsonResponse(503, [
        'ok'    => false,
        'pesan' => 'Konfigurasi AI belum diatur. Silakan pilih alat dan isi data secara manual.'
    ]);
}

$data       = json_decode(file_get_contents('php://input'), true) ?? [];
$cerita     = trim((string)($data['cerita'] ?? ''));
$tglAmbil   = trim((string)($data['tanggal_ambil'] ?? ''));
$tglKembali = trim((string)($data['tanggal_kembali'] ?? ''));

if ($cerita === '' || $tglAmbil === '' || $tglKembali === '') {
    jsonResponse(400, ['ok' => false, 'pesan' => 'Cerita kebutuhan, tanggal ambil, dan tanggal kembali wajib diisi.']);
}
if ($tglKembali < $tglAmbil) {
    jsonResponse(400, ['ok' => false, 'pesan' => 'Tanggal kembali tidak boleh lebih awal dari tanggal ambil.']);
}

$stmt = getDb()->prepare("
    SELECT
        a.id,
        a.nama_alat,
        a.jenis,
        a.kapasitas,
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
    HAVING tersedia > 0
    ORDER BY a.jenis ASC, a.nama_alat ASC
");
$stmt->execute([
    ':tgl_ambil'   => $tglAmbil,
    ':tgl_kembali' => $tglKembali,
]);
$stokTersedia = $stmt->fetchAll();

$systemPrompt = implode("\n", [
    'Anda adalah asisten petugas penyewaan alat camping.',
    'Beri saran paket alat berdasarkan cerita penyewa dan daftar alat tersedia pada tanggal sewa.',
    'Aturan ketat:',
    '1. Hanya sarankan alat dari daftar alat tersedia dan jumlahnya tidak melebihi "tersedia".',
    '2. Jangan mengarang alat di luar daftar tersedia.',
    '3. Jangan pernah menilai aman atau tidak aman jalur pendakian (itu urusan pemandu).',
    '4. Gunakan bahasa Indonesia ringkas agar mudah diperiksa/diedit petugas sebelum disimpan.'
]);

$userPrompt = "Tanggal sewa: {$tglAmbil} s.d. {$tglKembali}\n"
    . "Alat tersedia (JSON): " . json_encode($stokTersedia, JSON_UNESCAPED_UNICODE) . "\n"
    . "Cerita penyewa: {$cerita}";

$payload = [
    'model' => OMNI_MODEL,
    'messages' => [
        ['role' => 'system', 'content' => $systemPrompt],
        ['role' => 'user', 'content' => $userPrompt],
    ],
];

$ch = curl_init(OMNI_ENDPOINT);
curl_setopt_array($ch, [
    CURLOPT_POST           => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 8,
    CURLOPT_TIMEOUT        => 20,
    CURLOPT_HTTPHEADER     => [
        'Content-Type: application/json',
        'Authorization: Bearer ' . OMNI_API_KEY,
    ],
    CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_UNICODE),
]);

$rawBody  = curl_exec($ch);
$curlErr  = curl_error($ch);
$httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($rawBody === false || $curlErr !== '' || $httpCode < 200 || $httpCode >= 300) {
    jsonResponse(502, [
        'ok'    => false,
        'pesan' => 'Layanan AI sedang lambat atau tidak merespons. Silakan pilih alat dan isi data secara manual.'
    ]);
}

$decoded = json_decode($rawBody, true);
$saran   = $decoded['choices'][0]['message']['content'] ?? null;

if (!is_string($saran) || trim($saran) === '') {
    jsonResponse(502, [
        'ok'    => false,
        'pesan' => 'Respons AI tidak dapat dibaca. Silakan pilih alat dan isi data secara manual.'
    ]);
}

jsonResponse(200, [
    'ok'             => true,
    'saran_teks'     => trim($saran),
    'stok_tersedia'  => $stokTersedia,
    'catatan_review' => 'Periksa dan sesuaikan pilihan alat sebelum menyimpan transaksi.'
]);