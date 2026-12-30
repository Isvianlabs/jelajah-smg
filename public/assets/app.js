(() => {
  const $ = (s, p = document) => p.querySelector(s);
  const cfg = document.body.dataset;
  let token = cfg.token;
  if ('serviceWorker' in navigator) navigator.serviceWorker.register(cfg.base + 'sw.js').catch(() => {});

  const toast = $('.toast'); if (toast) setTimeout(() => toast.remove(), 6000);

  $('#tema')?.addEventListener('click', () => {
    const r = document.documentElement;
    const gelap = r.dataset.tema ? r.dataset.tema === 'gelap' : matchMedia('(prefers-color-scheme: dark)').matches;
    r.dataset.tema = gelap ? 'terang' : 'gelap';
    try { localStorage.tema = r.dataset.tema } catch {}
  });

  document.addEventListener('submit', async e => {
    const f = e.target;
    if (f.dataset.konfirmasi && !confirm(f.dataset.konfirmasi)) return e.preventDefault();
    if (!f.matches('.f-cinta') || cfg.masuk !== '1') return;
    e.preventDefault();
    const b = f.querySelector('button');
    try {
      const r = await (await fetch(f.action, { method: 'POST', body: new FormData(f), headers: { 'X-Requested-With': 'XMLHttpRequest' } })).json();
      b.classList.toggle('on', r.favorit); b.setAttribute('aria-pressed', r.favorit);
    } catch { f.submit() }
  });

  // ---- Chat Si Warak ----
  const chat = $('#chat'), log = $('#log'), saran = $('#saran'), form = $('#fchat'), fab = $('#fab');
  const el = (tag, cls, teks, induk = log) => { const e = document.createElement(tag); if (cls) e.className = cls; e.textContent = teks; induk.append(e); return e };
  const chips = list => { saran.textContent = ''; list.forEach(t => { const b = el('button', 'chip', t, saran); b.type = 'button'; b.onclick = () => kirim(t) }) };
  const awal = () => {
    log.textContent = '';
    el('div', 'msg', 'Sugeng rawuh! Aku Si Warak. Mau ke mana hari ini?');
    chips(['Itinerary 2 hari', 'Kuliner khas', 'Wisata gratis', 'Hotel di bawah 800 ribu', 'Event terdekat']);
  };
  let riwayat = [];
  const simpan = () => { try { sessionStorage.warak = JSON.stringify(riwayat.slice(-8)) } catch {} };
  const buka = ya => { chat.hidden = !ya; fab.hidden = ya; if (ya) { log.scrollTop = log.scrollHeight; if (innerWidth > 900) form.pesan.focus() } };
  fab.onclick = () => buka(true);
  $('#tutup').onclick = () => buka(false);
  addEventListener('keydown', e => e.key === 'Escape' && !chat.hidden && buka(false));
  document.addEventListener('click', e => { const t = e.target.closest('[data-tanya]'); if (t) { e.preventDefault(); buka(true); kirim(t.dataset.tanya) } });
  $('#ulang').onclick = () => { riwayat = []; simpan(); awal(); post('chat/reset', new FormData()).catch(() => {}) };

  const post = async (url, data) => {
    data.append(cfg.csrf, token);
    const r = await fetch(cfg.base + url, { method: 'POST', body: data, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
    return r.json();
  };

  const tampil = r => {
    el('div', 'msg', r.teks);
    (r.blok || []).forEach(b => {
      if (b.judul) el('h4', '', b.judul);
      b.daftar.forEach(x => {
        if (x.kaki) { const k = el('a', 'kaki', '↓ ' + x.kaki.teks); k.href = x.kaki.rute; k.target = '_blank'; k.rel = 'noopener' }
        const a = el(x.url ? 'a' : 'div', 'hasil', ''); if (x.url) a.href = x.url;
        const m = el('span', 'mini', x.foto ? '' : x.nama[0], a);
        if (x.foto) { const g = el('img', '', '', m); g.src = x.foto; g.alt = '' }
        const s = el('span', '', '', a);
        el('b', '', (x.jam ? x.jam + ' · ' : '') + x.nama, s); if (x.info) el('small', '', x.info, s);
      });
    });
    Object.entries(r.tautan || {}).forEach(([t, u]) => { const a = el('a', 'btn alt sm', t); a.href = u; a.target = '_blank'; a.rel = 'noopener' });
    if (r.hari) {
      if (cfg.masuk !== '1') { const a = el('a', 'btn alt sm', 'Masuk untuk menyimpan itinerary'); a.href = cfg.base + 'login' }
      else el('button', 'btn sm', 'Simpan ke Rencana Saya').onclick = () => {
        const g = document.createElement('form'); g.method = 'post'; g.action = cfg.base + 'rencana/simpanchat';
        for (const [n, v] of [[cfg.csrf, token], ['kode', r.simpan || '']]) { const i = el('input', '', '', g); i.type = 'hidden'; i.name = n; i.value = v }
        document.body.append(g); g.submit();
      };
    }
  };

  let sibuk = false;
  async function kirim(pesan) {
    if (sibuk) return; sibuk = true;
    el('div', 'msg me', pesan);
    const tunggu = el('div', 'msg titik', 'Si Warak lagi mikir'); log.scrollTop = log.scrollHeight;
    const d = new FormData(); d.append('pesan', pesan);
    try {
      const r = await post('chat', d);
      tunggu.remove();
      const mulai = log.lastElementChild;
      tampil(r);
      if (r.saran) chips(r.saran);
      riwayat.push({ p: pesan, r }); simpan();
      log.scrollTo({ top: mulai.offsetTop - log.offsetTop - 8 });
    } catch { tunggu.classList.remove('titik'); tunggu.textContent = 'Gagal terhubung. Periksa internet lalu muat ulang halaman.' }
    sibuk = false;
  }
  form.onsubmit = e => { e.preventDefault(); const p = form.pesan.value.trim(); if (p) { form.reset(); kirim(p) } };
  awal();
  try { riwayat = JSON.parse(sessionStorage.warak || '[]') } catch {}
  riwayat.forEach(x => { el('div', 'msg me', x.p); tampil(x.r) });

  // ---- Peta ----
  const peta = $('#petaBesar') || $('#petaKecil');
  if (peta && window.L) {
    const data = JSON.parse(peta.dataset.titik);
    const map = L.map(peta, { scrollWheelZoom: false }).setView([-6.99, 110.42], 12);
    L.Icon.Default.imagePath = cfg.base + 'assets/vendor/leaflet/images/';
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, referrerPolicy: 'strict-origin-when-cross-origin', attribution: '&copy; OpenStreetMap' }).addTo(map);
    const warna = { destinasi: '#0f4c4a', kuliner: '#b14a2f', penginapan: '#1d3557' };
    const lapisan = L.layerGroup().addTo(map);
    const gambar = jenis => {
      lapisan.clearLayers();
      const t = data.filter(d => !jenis || d.jenis === jenis);
      t.forEach(d => {
        const isi = document.createElement('div'); const a = document.createElement('a'); a.href = cfg.base + 'detail/' + d.id; a.textContent = d.nama; isi.append(a);
        L.circleMarker([d.lat, d.lng], { radius: 9, color: '#fff', weight: 2, fillColor: warna[d.jenis] || '#000', fillOpacity: 1 }).bindPopup(isi).addTo(lapisan);
      });
      if (t.length > 1) map.fitBounds(t.map(d => [d.lat, d.lng]), { padding: [30, 30] });
      else if (t.length) map.setView([t[0].lat, t[0].lng], 16);
    };
    gambar('');
    document.querySelectorAll('[data-lapis]').forEach(b => b.onclick = () => {
      document.querySelectorAll('[data-lapis]').forEach(x => x.classList.toggle('on', x === b)); gambar(b.dataset.lapis);
    });
    $('#posisiku')?.addEventListener('click', () => {
      if (!navigator.geolocation) return alert('Perangkat ini tidak mendukung lokasi.');
      navigator.geolocation.getCurrentPosition(p => {
        const saya = L.latLng(p.coords.latitude, p.coords.longitude);
        L.circleMarker(saya, { radius: 8, color: '#fff', fillColor: '#2563eb', fillOpacity: 1 }).addTo(map).bindPopup('Kamu di sini').openPopup();
        const urut = data.map(d => ({ ...d, m: saya.distanceTo([d.lat, d.lng]) })).sort((a, b) => a.m - b.m).slice(0, 6);
        const box = $('#terdekat'); box.textContent = '';
        urut.forEach(d => { const a = el('a', 'chip', `${d.nama} · ${(d.m / 1000).toFixed(1)} km`, box); a.href = cfg.base + 'detail/' + d.id });
        map.setView(saya, 14);
      }, () => alert('Lokasi tidak bisa diakses. Izinkan akses lokasi di browser.'));
    });
  }
})();

// Tutup menu akun saat klik di luar atau tekan Esc
const akun = document.getElementById('akun');
if (akun) {
  document.addEventListener('click', e => { if (!akun.contains(e.target)) akun.open = false; });
  document.addEventListener('keydown', e => { if (e.key === 'Escape') akun.open = false; });
}
