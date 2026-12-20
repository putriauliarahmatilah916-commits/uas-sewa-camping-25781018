<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Sewa Alat Camping — Petugas</title>
<style>
  body { font-family: system-ui, sans-serif; margin: 0; background: #f3f6f4; color: #1b2420; }
  main { max-width: 980px; margin: 0 auto; padding: 1.5rem 1rem 3rem; }
  section { background: #fff; border: 1px solid #d5dfd9; border-radius: 8px; padding: 1rem 1.2rem; margin-bottom: 1rem; }
  h1, h2 { margin-top: 0; color: #1f4e3d; }
  label { display: block; font-size: .9rem; font-weight: 600; margin-top: .6rem; }
  input, select, textarea, button { font: inherit; padding: .45rem .65rem; border-radius: 6px; border: 1px solid #9aa8a0; }
  input, select, textarea { width: 100%; max-width: 420px; }
  textarea { max-width: 100%; }
  button { background: #1f4e3d; color: #fff; border-color: #1f4e3d; cursor: pointer; margin-top: .6rem; }
  button.sekunder { background: #eef3f0; color: #1f4e3d; }
  table { width: 100%; border-collapse: collapse; margin-top: .75rem; font-size: .92rem; }
  th, td { border-bottom: 1px solid #e1e8e4; padding: .5rem; text-align: left; }
  .alert { padding: .65rem .8rem; border-radius: 6px; margin-top: .6rem; background: #fff4e5; border: 1px solid #e6b87d; }
  .row { display: flex; gap: .75rem; flex-wrap: wrap; align-items: end; }
  .row > div { flex: 1 1 180px; }
  .hidden { display: none; }
</style>
</head>
<body>
<main>
  <h1>Sistem Penyewaan Alat Camping</h1>

  <section id="box-login">
    <h2>Login Petugas</h2>
    <form id="form-login">
      <label>Username <input type="text" name="username" required></label>
      <label>Password <input type="password" name="password" required></label>
      <button type="submit">Masuk</button>
    </form>
    <div id="pesan-login"></div>
  </section>

  <div id="app-konten" class="hidden">
    <section>
      <div class="row">
        <div><strong>Petugas aktif:</strong> <span id="info-petugas"></span></div>
        <div style="text-align:right;"><button type="button" class="sekunder" id="btn-logout">Keluar</button></div>
      </div>
    </section>

    <section>
      <h2>1. Data Alat</h2>
      <form id="form-alat">
        <div class="row">
          <div><label>Nama Alat <input type="text" name="nama_alat" required></label></div>
          <div>
            <label>Jenis
              <select name="jenis">
                <option value="tenda">Tenda</option>
                <option value="tas">Tas</option>
                <option value="kompor">Kompor</option>
                <option value="perlengkapan">Perlengkapan</option>
                <option value="lainnya">Lainnya</option>
              </select>
            </label>
          </div>
          <div><label>Kapasitas (wajib utk tenda/tas) <input type="text" name="kapasitas" placeholder="mis. 4 orang / 60 liter"></label></div>
          <div><label>Total Stok <input type="number" name="total_stok" min="0" required></label></div>
        </div>
        <button type="submit">Simpan Alat</button>
      </form>
      <table>
        <thead><tr><th>Nama</th><th>Jenis</th><th>Kapasitas</th><th>Total Stok</th></tr></thead>
        <tbody id="tbody-alat"></tbody>
      </table>
    </section>

    <section>
      <h2>2. Asisten Paket AI &amp; Input Penyewaan</h2>
      <div class="row">
        <div><label>Tanggal Ambil <input type="date" id="sewa-ambil" required></label></div>
        <div><label>Tanggal Kembali <input type="date" id="sewa-kembali" required></label></div>
        <div><button type="button" class="sekunder" id="btn-cek-stok">Cek Stok Tanggal</button></div>
      </div>

      <label>Cerita Kebutuhan Penyewa (untuk saran AI — wajib diperiksa/diedit sebelum simpan)</label>
      <textarea id="ai-cerita" rows="2" placeholder="Contoh: 3 orang, 2 malam, sering hujan"></textarea>
      <button type="button" class="sekunder" id="btn-saran-ai">Minta Saran Paket AI</button>
      <div id="ai-feedback"></div>
      <label>Catatan / Draft Saran AI (bisa diedit manual)
        <textarea id="sewa-catatan" rows="2"></textarea>
      </label>

      <form id="form-sewa">
        <div class="row">
          <div><label>Nama Penyewa <input type="text" name="nama_penyewa" required></label></div>
          <div><label>No. HP <input type="text" name="no_hp" required></label></div>
        </div>
        <div id="daftar-pilih-alat" style="margin-top:.75rem;"></div>
        <button type="submit">Simpan Penyewaan</button>
      </form>
      <div id="pesan-sewa"></div>
    </section>

    <section>
      <h2>3. Pantauan Belum Kembali (Terlambat Paling Atas)</h2>
      <button type="button" class="sekunder" id="btn-refresh-belum">Muat Ulang</button>
      <table>
        <thead><tr><th>Penyewa</th><th>No. HP</th><th>Ambil</th><th>Kembali</th><th>Alat</th><th>Aksi</th></tr></thead>
        <tbody id="tbody-belum"></tbody>
      </table>
    </section>

    <section>
      <h2>4. Riwayat per Penyewa (Cari No. HP)</h2>
      <div class="row">
        <div><label>Nomor HP <input type="text" id="cari-hp" placeholder="08..."></label></div>
        <div><button type="button" class="sekunder" id="btn-cari-hp">Cari Riwayat</button></div>
      </div>
      <table>
        <thead><tr><th>Tanggal</th><th>Penyewa</th><th>Alat</th><th>Status</th></tr></thead>
        <tbody id="tbody-riwayat"></tbody>
      </table>
    </section>
  </div>
</main>

<script>
const $ = (id) => document.getElementById(id);
let stokTanggal = [];

async function apiFetch(url, opts = {}) {
  const res = await fetch(url, {
    headers: { 'Content-Type': 'application/json' },
    ...opts
  });
  return { status: res.status, body: await res.json() };
}

function renderPilihAlat(list) {
  const wrap = $('daftar-pilih-alat');
  if (!list.length) {
    wrap.innerHTML = '<p>Klik "Cek Stok Tanggal" untuk memuat alat yang tersedia.</p>';
    return;
  }
  wrap.innerHTML = list.map((a) => {
    const maks = Number(a.tersedia ?? a.total_stok);
    const kap = a.kapasitas ? ` (${a.kapasitas})` : '';
    return `<div style="margin-bottom:.4rem;">
      <label style="display:inline-block;max-width:none;font-weight:400;">
        <input type="number" min="0" max="${maks}" value="0" data-alat-id="${a.id}" style="width:75px;">
        <strong>${a.nama_alat}</strong>${kap} — tersedia: ${maks}
      </label>
    </div>`;
  }).join('');
}

async function muatAlat() {
  const { body } = await apiFetch('api/alat.php');
  if (!body.ok) return;
  $('tbody-alat').innerHTML = (body.data || []).map((a) => `
    <tr>
      <td>${a.nama_alat}</td>
      <td>${a.jenis}</td>
      <td>${a.kapasitas || '-'}</td>
      <td>${a.total_stok}</td>
    </tr>
  `).join('');
  if (!stokTanggal.length) {
    stokTanggal = body.data || [];
    renderPilihAlat(stokTanggal);
  }
}

async function muatBelumKembali() {
  const { body } = await apiFetch('api/penyewaan.php');
  if (!body.ok) return;
  $('tbody-belum').innerHTML = (body.data || []).map((p) => {
    const labelTelat = Number(p.is_terlambat) === 1
      ? ` <strong>[TELAT ${p.hari_terlambat} hr]</strong>`
      : '';
    return `<tr>
      <td>${p.nama_penyewa}${labelTelat}</td>
      <td>${p.no_hp}</td>
      <td>${p.tanggal_ambil}</td>
      <td>${p.tanggal_kembali}</td>
      <td>${p.daftar_alat || '-'}</td>
      <td>
        <button type="button" class="sekunder" onclick="ubahStatus(${p.id}, 'kembali')">Kembali</button>
        <button type="button" class="sekunder" onclick="ubahStatus(${p.id}, 'batal')">Batal</button>
      </td>
    </tr>`;
  }).join('');
}

window.ubahStatus = async function(id, status) {
  const { body } = await apiFetch(`api/penyewaan.php?id=${id}`, {
    method: 'PATCH',
    body: JSON.stringify({ status })
  });
  alert(body.pesan || 'Selesai');
  muatBelumKembali();
  if ($('sewa-ambil').value && $('sewa-kembali').value) $('btn-cek-stok').click();
};

async function cekSesi() {
  const { body } = await apiFetch('api/login.php');
  if (body.ok && body.user) {
    $('box-login').classList.add('hidden');
    $('app-konten').classList.remove('hidden');
    $('info-petugas').textContent = `${body.user.nama_lengkap} (${body.user.username})`;
    muatAlat();
    muatBelumKembali();
  }
}

$('form-login').addEventListener('submit', async (e) => {
  e.preventDefault();
  const fd = new FormData(e.target);
  const { body } = await apiFetch('api/login.php', {
    method: 'POST',
    body: JSON.stringify(Object.fromEntries(fd.entries()))
  });
  $('pesan-login').innerHTML = `<div class="alert">${body.pesan}</div>`;
  if (body.ok) cekSesi();
});

$('btn-logout').addEventListener('click', async () => {
  await apiFetch('api/login.php', { method: 'POST', body: JSON.stringify({ action: 'logout' }) });
  location.reload();
});

$('form-alat').addEventListener('submit', async (e) => {
  e.preventDefault();
  const fd = new FormData(e.target);
  const { body } = await apiFetch('api/alat.php', {
    method: 'POST',
    body: JSON.stringify(Object.fromEntries(fd.entries()))
  });
  alert(body.pesan);
  if (body.ok) {
    e.target.reset();
    stokTanggal = [];
    muatAlat();
  }
});

$('btn-cek-stok').addEventListener('click', async () => {
  const ambil = $('sewa-ambil').value;
  const kembali = $('sewa-kembali').value;
  const { body } = await apiFetch(`api/alat.php?tanggal_ambil=${encodeURIComponent(ambil)}&tanggal_kembali=${encodeURIComponent(kembali)}`);
  if (!body.ok) {
    $('pesan-sewa').innerHTML = `<div class="alert">${body.pesan}</div>`;
    return;
  }
  stokTanggal = body.data || [];
  renderPilihAlat(stokTanggal);
});

$('btn-saran-ai').addEventListener('click', async () => {
  $('ai-feedback').innerHTML = '<div class="alert">Memproses saran AI...</div>';
  const { body } = await apiFetch('api/rekomendasi-ai.php', {
    method: 'POST',
    body: JSON.stringify({
      cerita: $('ai-cerita').value,
      tanggal_ambil: $('sewa-ambil').value,
      tanggal_kembali: $('sewa-kembali').value
    })
  });
  if (!body.ok) {
    $('ai-feedback').innerHTML = `<div class="alert">${body.pesan}</div>`;
    return;
  }
  $('ai-feedback').innerHTML = `<div class="alert">${body.catatan_review}</div>`;
  $('sewa-catatan').value = body.saran_teks;
});

$('form-sewa').addEventListener('submit', async (e) => {
  e.preventDefault();
  const fd = new FormData(e.target);
  const items = [];
  document.querySelectorAll('#daftar-pilih-alat input[data-alat-id]').forEach((inp) => {
    const jml = Number(inp.value);
    if (jml > 0) items.push({ alat_id: Number(inp.dataset.alatId), jumlah: jml });
  });

  const payload = {
    nama_penyewa: fd.get('nama_penyewa'),
    no_hp: fd.get('no_hp'),
    tanggal_ambil: $('sewa-ambil').value,
    tanggal_kembali: $('sewa-kembali').value,
    catatan: $('sewa-catatan').value,
    items
  };

  const { body } = await apiFetch('api/penyewaan.php', {
    method: 'POST',
    body: JSON.stringify(payload)
  });
  $('pesan-sewa').innerHTML = `<div class="alert">${body.pesan}</div>`;
  if (body.ok) {
    e.target.reset();
    $('sewa-catatan').value = '';
    muatBelumKembali();
    $('btn-cek-stok').click();
  }
});

$('btn-refresh-belum').addEventListener('click', muatBelumKembali);

$('btn-cari-hp').addEventListener('click', async () => {
  const hp = encodeURIComponent($('cari-hp').value.trim());
  const { body } = await apiFetch(`api/penyewaan.php?no_hp=${hp}`);
  if (!body.ok) return;
  $('tbody-riwayat').innerHTML = (body.data || []).map((r) => `
    <tr>
      <td>${r.tanggal_ambil} s.d. ${r.tanggal_kembali}</td>
      <td>${r.nama_penyewa} (${r.no_hp})</td>
      <td>${r.daftar_alat || '-'}</td>
      <td>${r.status}${Number(r.terlambat) === 1 ? ' (terlambat)' : ''}</td>
    </tr>
  `).join('');
});

cekSesi();
</script>
</body>
</html>