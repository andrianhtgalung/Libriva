/**
 * LibrivaAPI - Client Helper untuk menghubungkan Front-End ke Back-End PHP
 * Cara pakai di file HTML front-end:
 *   <script src="libriva-api.js"></script>
 *   const res = await LibrivaAPI.login('admin', 'admin', 'admin123');
 */
const LibrivaAPI = (() => {
  const BASE_URL = 'http://localhost/libriva_backend/api';

  async function request(path, method = 'GET', payload = null) {
    const options = {
      method,
      credentials: 'include',
      headers: { 'Content-Type': 'application/json' },
    };
    if (payload !== null && method !== 'GET') {
      options.body = JSON.stringify(payload);
    }
    const response = await fetch(`${BASE_URL}${path}`, options);
    const json = await response.json();
    if (!response.ok || !json.success) {
      throw new Error(json.message || 'Terjadi kesalahan pada server.');
    }
    return json;
  }

  return {
    // Autentikasi
    login: (role, identity, password) => request('/auth/login.php', 'POST', { role, identity, password }),
    me: () => request('/auth/me.php', 'GET'),
    logout: () => request('/auth/logout.php', 'POST'),

    // Dashboard
    getDashboard: () => request('/dashboard/summary.php', 'GET'),

    // Kategori Buku (Modul Rosenta)
    getKategori: (q = '') => request(`/kategori/index.php?q=${encodeURIComponent(q)}`, 'GET'),
    tambahKategori: (nama_kategori) => request('/kategori/index.php', 'POST', { nama_kategori }),
    editKategori: (id_kategori, nama_kategori) => request('/kategori/index.php', 'PUT', { id_kategori, nama_kategori }),
    hapusKategori: (id_kategori) => request(`/kategori/index.php?id=${id_kategori}`, 'DELETE'),

    // Data Buku (Modul Rosenta)
    getBuku: (q = '', kategori = 0) => request(`/buku/index.php?q=${encodeURIComponent(q)}&kategori=${kategori}`, 'GET'),
    tambahBuku: (data) => request('/buku/index.php', 'POST', data),
    editBuku: (data) => request('/buku/index.php', 'PUT', data),
    hapusBuku: (id_buku) => request(`/buku/index.php?id=${id_buku}`, 'DELETE'),

    // Data Anggota (Modul Rosenta)
    getAnggota: (q = '') => request(`/anggota/index.php?q=${encodeURIComponent(q)}`, 'GET'),
    tambahAnggota: (data) => request('/anggota/index.php', 'POST', data),
    editAnggota: (data) => request('/anggota/index.php', 'PUT', data),
    hapusAnggota: (id_anggota) => request(`/anggota/index.php?id=${id_anggota}`, 'DELETE'),

    // Peminjaman & Pengembalian (Modul Andrian)
    getPeminjaman: (q = '', status = '') => request(`/peminjaman/index.php?q=${encodeURIComponent(q)}&status=${encodeURIComponent(status)}`, 'GET'),
    pinjamBuku: (data) => request('/peminjaman/index.php', 'POST', data),
    kembalikanBuku: (id_pinjam) => request(`/peminjaman/kembali.php?id=${id_pinjam}`, 'PUT', { id_pinjam }),
    perpanjangBuku: (id_pinjam) => request(`/peminjaman/perpanjang.php?id=${id_pinjam}`, 'PUT', { id_pinjam }),
    hapusPeminjaman: (id_pinjam) => request(`/peminjaman/index.php?id=${id_pinjam}`, 'DELETE'),

    // Laporan & Pengaturan (Modul Andrian)
    getLaporan: (dari, sampai) => request(`/laporan/index.php?dari=${dari}&sampai=${sampai}`, 'GET'),
    getCsvUrl: (dari, sampai) => `${BASE_URL}/laporan/export_csv.php?dari=${dari}&sampai=${sampai}`,
    getPengaturan: () => request('/pengaturan/index.php', 'GET'),
    simpanPengaturan: (data) => request('/pengaturan/index.php', 'PUT', data),
  };
})();
