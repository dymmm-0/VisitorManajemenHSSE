/* =====================================================================
   Klien prototipe — Sistem Visitor Management Digital HSSE
   Data dari api.php (MySQL). Ada login ringan + peran.
   Berisi juga teks antarmuka terpusat (Bab 10).
   ===================================================================== */

const API = 'api.php';

/* STATE diisi oleh muatData() */
const STATE = {
  visitors: [], kartu: [], keperluan: [], hosts: [], areas: [],
  pengguna: null, pengaturan: {}, ditolak: [], blacklist: [], materi: [], kartuTersedia: null,
  kunjungan: null   /* kunjungan aktif tamu di halaman check-in visitor */
};

/* --------------------------------------------------- Bab 10: teks antarmuka */

const KAMUS = {
  id: {
    nav_dashboard: 'Dashboard', nav_checkin: 'Check-in Visitor', nav_admin: 'Panel Admin',
    nav_laporan: 'Laporan', nav_materi: 'Materi Induction', nav_masuk: 'Masuk', nav_keluar: 'Keluar',
    brand_sub: 'Sistem Digital HSSE / Security',
    dash_judul: 'Dashboard Security',
    dash_sub: 'Pemantauan visitor di area perusahaan — otomatis diperbarui tiap 10 detik.',
    dash_tombol_checkin: '+ Check-in Visitor', dash_muster: 'Mode darurat / daftar muster',
    dash_cari_ph: 'Cari nama, instansi, atau nomor ID card...',
    kolom_nama: 'Nama', kolom_masuk: 'Masuk',
    kolom_durasi: 'Durasi', kolom_induction: 'Status Induction', kolom_kartu: 'No. ID Card', kolom_aksi: 'Aksi',
    dash_didalam: 'Visitor Di Dalam Area',
    dash_daftar_kartu: 'Status ID Card', dash_baru_keluar: 'Baru Keluar', dash_ditolak: 'Percobaan Check-in Ditolak',
    dash_hero_ket: 'orang visitor sedang berada di area. Angka ini dipakai untuk daftar muster saat evakuasi.',
    kartu_belum_ind: 'belum induction atau perlu dicek',
    kartu_keluar: 'sudah keluar hari ini',
    dash_kode_harian: 'Kode harian gerbang', dash_catatan: 'Durasi oranye = melebihi batas waktu kunjungan. Nomor ID card ditukar dengan KTP oleh security. Nama petugas induction yang tidak dikenali menjadi status Perlu dicek dan ditindaklanjuti tim safety.',
    btn_checkout: 'Check-out', btn_ganti: 'Ganti nomor', btn_induction: 'Induction', btn_tindak: 'Tindak lanjut',
    btn_simpan: 'Simpan', btn_batal: 'Batal', btn_hapus: 'Hapus', btn_tutup: 'Tutup',
    chk_judul: 'Form Check-in Visitor', chk_sub: 'Diisi tamu sendiri di HP — tanpa login, tanpa instal aplikasi.',
    chk_ttd: 'Tanda Tangan Digital',
    chk_setuju1: 'Saya menyetujui pernyataan aturan keselamatan (HSSE) selama berada di area perusahaan.',
    chk_setuju2: 'Saya menyetujui penggunaan data pribadi (NIK, alamat, tanda tangan) untuk pencatatan kunjungan.',
    chk_kirim: 'Selesai & Ambil Nomor ID Card', chk_bersihkan: 'Bersihkan Form',
    chk_berhasil: 'Check-in Berhasil', chk_buka_materi: 'Buka materi induction',
    lap_judul: 'Laporan Kunjungan', lap_sub: 'Rekap harian, mingguan, atau bulanan — ekspor ke Excel/CSV atau cetak PDF.',
    adm_judul: 'Panel Admin HSSE', adm_sub: 'Kelola keperluan, petugas safety, kartu, blacklist, materi, pengguna, pengaturan, dan audit log.',
    mat_judul: 'Materi Safety Induction', mat_sub: 'Materi pendamping. Induction tetap diberikan tatap muka oleh tim safety.',
    masuk_judul: 'Masuk ke Sistem',
    vis_kunjungan: 'Kunjungan Aktif Anda',
    vis_di_dalam: 'Di dalam', vis_checked_out: 'Checked Out',
    vis_selesai_ind: 'Selesaikan Safety Induction', vis_ind_selesai: 'Safety induction sudah selesai.',
    vis_checkout: 'Check-out',
    vis_catatan: 'Setelah check-out, tombol tidak dapat dipakai lagi. Status ini sama dengan yang dilihat petugas security.',
    peran: 'Peran'
  }
};

function T(k) {
  return KAMUS.id[k] || k;
}
/* terjemahkan elemen ber-data-i18n, lalu beri tahu halaman untuk render ulang */
function terapkanPreferensi() {
  document.querySelectorAll('[data-i18n]').forEach(function (el) {
    el.innerHTML = T(el.getAttribute('data-i18n'));
  });
  document.querySelectorAll('[data-i18n-ph]').forEach(function (el) {
    el.placeholder = T(el.getAttribute('data-i18n-ph'));
  });
  document.dispatchEvent(new CustomEvent('preferensi'));
}
function pasangPreferensi() {
  terapkanPreferensi();
}

/* Top bar sama di semua halaman. Tautan internal hanya muncul setelah masuk;
   tautan admin hanya untuk peran admin. */
function pasangNav() {
  /* Semua tautan .html diberi ?v=8 supaya browser tidak memakai halaman lama dari cache. */
  document.querySelectorAll('a[href$=".html"]').forEach(function (a) {
    var h = a.getAttribute('href');
    if (h.indexOf('?') < 0) a.setAttribute('href', h + '?v=8');
  });
  var toggle = document.getElementById('navToggle');
  var menu = document.getElementById('navMenu');
  if (toggle && menu) {
    toggle.onclick = function () {
      var buka = menu.classList.toggle('buka');
      toggle.setAttribute('aria-expanded', buka ? 'true' : 'false');
      toggle.textContent = buka ? '✕' : '☰';
    };
    menu.addEventListener('click', function (e) {
      if (e.target.tagName === 'A') {
        menu.classList.remove('buka');
        toggle.setAttribute('aria-expanded', 'false');
      }
    });
  }
  var keluar = document.getElementById('keluar');
  var masuk = document.getElementById('navMasuk');
  if (keluar) keluar.onclick = async function (e) {
    e.preventDefault();
    try { await apiKeluar(); } catch (err) {}
    window.location.href = 'masuk.html?v=8';
  };
  apiSaya().then(function (s) {
    var u = s.masuk ? s.pengguna : null;
    document.querySelectorAll('[data-nav="internal"]').forEach(function (el) { el.hidden = !u; });
    document.querySelectorAll('[data-nav="admin"]').forEach(function (el) {
      el.hidden = !u || u.peran !== 'admin';
    });
    if (masuk) masuk.hidden = !!u;
    if (keluar) keluar.hidden = !u;
  }).catch(function () {});
}
if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', pasangNav);
else pasangNav();

/* ------------------------------------------------------------- lapisan API */

async function api(aksi, data, metode) {
  let url = API + '?aksi=' + encodeURIComponent(aksi);
  const opsi = { method: metode || 'POST', headers: {} };
  if (opsi.method === 'POST') {
    opsi.headers['Content-Type'] = 'application/json';
    opsi.body = JSON.stringify(data || {});
  } else if (data) {
    Object.keys(data).forEach(function (k) {
      url += '&' + encodeURIComponent(k) + '=' + encodeURIComponent(data[k]);
    });
  }
  let r;
  try {
    r = await fetch(url, opsi);
  } catch (e) {
    throw new Error('Tidak dapat terhubung ke server. Periksa koneksi / config.php.');
  }
  const teks = await r.text();
  let isi;
  try { isi = JSON.parse(teks); }
  catch (e) { throw new Error('Respons server tidak valid. Cek PHP/MySQL di hosting.'); }
  if (!r.ok || isi.ok === false) throw new Error(isi.galat || ('Gagal (' + r.status + ')'));
  return isi;
}

async function muatData() {
  const d = await api('data', null, 'GET');
  STATE.visitors = d.visitors;
  STATE.kartu = d.kartu;
  STATE.keperluan = d.keperluan;
  STATE.hosts = d.hosts;
  STATE.areas = d.areas;
  STATE.pengguna = d.pengguna;
  STATE.pengaturan = d.pengaturan || {};
  STATE.ditolak = d.ditolak || [];
  return STATE;
}

/* pilihan form publik (check-in tidak perlu login) */
async function muatOpsi(visitId) {
  const d = await apiOpsi(visitId);
  STATE.keperluan = d.keperluan;
  STATE.hosts = d.hosts;
  STATE.areas = d.areas;
  STATE.kartuTersedia = d.kartu_tersedia;
  STATE.kunjungan = d.kunjungan || null;
  return STATE;
}

const apiSaya = () => api('saya', null, 'GET');
const apiMasuk = (username, sandi) => api('masuk', { username: username, kata_sandi: sandi });
const apiKeluar = () => api('keluar', {});
const apiCekNik = (nik) => api('cek_nik', { nik: nik }, 'GET');
const apiCheckin = (kirim) => api('checkin', kirim);
const apiCheckout = (id) => api('checkout', { id: id });
const apiGantiNomor = (id, hilang) => api('ganti_nomor', { id: id, hilang: !!hilang });
const apiInduction = (id, petugas) => api('induction', { id: id, petugas: petugas });
const apiTindakLanjut = (id, catatan) => api('tindak_lanjut', { id: id, catatan: catatan });
const apiMuster = () => api('muster', null, 'GET');
const apiMateri = () => api('materi', null, 'GET');
const apiOpsi = (visitId) => api('opsi', visitId ? { visit_id: visitId } : null, 'GET');
const apiBlacklist = () => api('blacklist', null, 'GET');
const apiBlacklistSimpan = (nik, alasan) => api('blacklist_simpan', { nik: nik, alasan: alasan });
const apiBlacklistHapus = (id) => api('blacklist_hapus', { id: id });
const apiNikPenuh = (id) => api('nik_penuh', { id: id });
const apiAdminLihat = (tabel) => api('admin_lihat', { tabel: tabel }, 'GET');
const apiAdminSimpan = (tabel, id, isi) => api('admin_simpan', { tabel: tabel, id: id || 0, isi: isi });
const apiAdminHapus = (tabel, id) => api('admin_hapus', { tabel: tabel, id: id });
const apiKartuStatus = (nomor, status) => api('kartu_status', { nomor: nomor, status: status });
const apiPengaturanSimpan = (kunci, nilai) => api('pengaturan_simpan', { kunci: kunci, nilai: nilai });
const apiLaporan = (dari, sampai, ekspor) => api('laporan', { dari: dari, sampai: sampai, ekspor: ekspor || '' }, 'GET');
const apiAudit = () => api('audit', null, 'GET');

/* ------------------------------------------------------- helper tampilan */

function batasMenit(v) { return Number(v.batas_menit) || 240; }
function menit(v) {
  const akhir = v.jam_keluar ? new Date(v.jam_keluar.replace(' ', 'T')) : new Date();
  const mulai = new Date(v.jam_masuk.replace(' ', 'T'));
  return Math.max(0, Math.round((akhir - mulai) / 60000));
}
function durasiTeks(m) {
  const j = Math.floor(m / 60), s = m % 60;
  return j > 0 ? j + 'j ' + s + 'm' : s + 'm';
}
function diDalam(v) { return !v.jam_keluar; }
function lewatBatas(v) { return diDalam(v) && menit(v) > batasMenit(v); }
function statusVisit(v) { return v.jam_keluar ? 'Keluar' : (lewatBatas(v) ? 'Melebihi waktu' : 'Di dalam'); }
function maskNIK(nik) { return '••••••••••••' + String(nik || '').slice(-4); }
function hariSama(iso, batas) {
  const d = new Date(String(iso).replace(' ', 'T')), b = batas || new Date();
  return d.getFullYear() === b.getFullYear() && d.getMonth() === b.getMonth() && d.getDate() === b.getDate();
}
function jam(iso) {
  return new Date(String(iso).replace(' ', 'T')).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
}
function tanggal(iso) {
  return new Date(String(iso).replace(' ', 'T')).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
}
function namaHost(h) { return h.fungsi ? h.nama + ' (' + h.fungsi + ')' : h.nama; }
function inductionTeks(v) {
  if (v.induction_status === 'Berlaku s.d.' && v.induction_sampai) return 'Berlaku s.d. ' + tanggal(v.induction_sampai);
  return v.induction_status;
}
function kelasInduction(v) {
  if (v.induction_status === 'Perlu dicek') return 'oranye';
  if (v.induction_status === 'Selesai' || v.induction_status === 'Berlaku s.d.') return 'hijau';
  return 'tidak';
}
function ringkasan(data) {
  return {
    diDalam: data.filter(diDalam).length,
    perluInduction: data.filter(function (v) {
      return diDalam(v) && v.induction_status !== 'Selesai' && v.induction_status !== 'Berlaku s.d.';
    }).length,
    lewatBatas: data.filter(lewatBatas).length,
    keluarHariIni: data.filter(function (v) { return v.jam_keluar && hariSama(v.jam_keluar); }).length
  };
}
function ringkasKartu() {
  const h = { tersedia: 0, dipakai: 0, hilang: 0 };
  STATE.kartu.forEach(function (k) { h[k.status]++; });
  return h;
}
function kartuTersedia() { return STATE.kartu.find(function (k) { return k.status === 'tersedia'; }) || null; }
function bisa(peranDiizinkan) { return !!STATE.pengguna && peranDiizinkan.indexOf(STATE.pengguna.peran) > -1; }

/* --------------------------------------------------------------- self-check */
/* Buka index.html?test=1 — memeriksa helper tampilan tanpa memanggil server. */
if (location.search.indexOf('test=1') > -1) {
  const cek = [];
  const t = function (nama, ok) { cek.push((ok ? 'OK  ' : 'GAGAL ') + nama); };
  t('durasiTeks 95 = 1j 35m', durasiTeks(95) === '1j 35m');
  t('durasiTeks 45 = 45m', durasiTeks(45) === '45m');
  t('maskNIK', maskNIK('3271012301990001') === '••••••••••••0001');
  t('lewatBatas kontraktor 480m', lewatBatas({ jam_masuk: '2020-01-01 08:00:00', jam_keluar: null, batas_menit: 480 }) === true);
  t('diDalam false kalau sudah keluar', diDalam({ jam_keluar: '2020-01-01 09:00:00' }) === false);
  t('statusVisit keluar', statusVisit({ jam_keluar: '2020-01-01 09:00:00' }) === 'Keluar');
  t('terjemahan kolom_nama', T('kolom_nama') === 'Nama');
  t('ringkasan', ringkasan([
    { jam_masuk: '2020-01-01 08:00:00', jam_keluar: null, batas_menit: 60, induction_status: 'Belum' },
    { jam_masuk: '2020-01-01 08:00:00', jam_keluar: '2020-01-01 09:00:00', batas_menit: 60, induction_status: 'Selesai' }
  ]).diDalam === 1);
  /* Pemeriksaan navbar perlu DOM siap, jadi ditunda sampai halaman selesai dimuat. */
  const cekNav = function () {
    const tg = document.getElementById('navToggle');
    const mn = document.getElementById('navMenu');
    const lebar = window.innerWidth;
    t('navToggle ada di halaman ini', !!tg);
    t('navToggle sudah punya handler klik', !!(tg && tg.onclick));
    t('navMenu ada di halaman ini', !!mn);
    t('tombol tampil (≤640px, aset versi 8)', !!tg && getComputedStyle(tg).display !== 'none');
    console.log('versi aset 8 • lebar layar ' + lebar + 'px');
    console.log('%cSelf-check', 'font-weight:bold');
    console.log(cek.join('\n'));
  };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', cekNav);
  else cekNav();
}
