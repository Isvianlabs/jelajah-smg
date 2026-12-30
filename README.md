# Jelajah Semarang

Panduan wisata, kuliner, penginapan, dan event Kota Semarang dengan asisten obrolan **Si Warak**.
CodeIgniter 4, PHP 8.2+, MySQL 8 / MariaDB. Bisa dipasang di HP sebagai aplikasi (PWA, butuh HTTPS).

## Menjalankan di komputer (Laragon / XAMPP)

1. Aktifkan ekstensi PHP `intl`, `mbstring`, `mysqli`, `curl`.
2. Buat database `semarang`, lalu impor `database/jelajahsmg.sql`.
   **Impor ini menghapus tabel aplikasi yang lama (akun dan rencana ikut terhapus).** Cadangkan dulu bila perlu.
3. Salin `.env.contoh` menjadi `.env`, ubah `CI_ENVIRONMENT = development`, `app.baseURL = 'http://localhost:8080/'`, dan akun database.
4. `php spark serve`
5. Buat admin: `php spark admin:buat emailkamu@contoh.com`
6. Unduh foto (butuh internet): `php spark foto:ambil`

## Foto

Belum ada foto di dalam paket. `foto:ambil` mengunduh foto berlisensi bebas dari Wikimedia Commons beserta
kreditnya (tampil di halaman detail dan `/kredit`). Judul file di `database/foto.json` berasal dari hasil
pencarian dan **belum dicek secara visual**, jadi periksa hasilnya di Admin Panel. Banyak hotel dan event
kemungkinan tidak punya foto di Commons; unggah foto milik sendiri atau yang sudah diizinkan lewat Admin.
Jika curl gagal soal sertifikat di Windows, atur `curl.cainfo` di `php.ini`.

## Si Warak

Tanpa pengaturan apa pun ia memakai mesin bawaan: paham sebagian salah ketik, mengingat konteks, menyaring
berdasarkan harga/area, mencari yang terdekat, membandingkan, dan menyusun itinerary 1-5 hari.

Untuk jawaban yang lebih luwes, isi di `.env`:

    warak.penyedia = gemini        # atau claude
    warak.kunci = API_KEY_KAMU
    warak.model = gemini-flash-latest

Kunci dibuat di Google AI Studio atau Claude Console (bisa berbayar, cek ketentuannya).
Untuk Claude pakai `warak.model = claude-haiku-5-5`.
Bila panggilan AI gagal, mesin bawaan otomatis dipakai; detailnya ada di `writable/logs`.
Mode AI baru diuji dengan server tiruan, belum dengan kunci asli.

## Sebelum publish

- [ ] Pakai hosting PHP 8.2+ dengan HTTPS; arahkan document root ke folder `public/`.
- [ ] `.env`: `CI_ENVIRONMENT = production`, `app.baseURL` domain asli, password database kuat.
- [ ] `composer install --no-dev --optimize-autoloader`
- [ ] Folder `writable/` dan `public/uploads/` bisa ditulis.
- [ ] **Ganti password akun lama.** Zip versi lama berisi email dan hash password admin di file SQL.
- [ ] Verifikasi data: harga, jam, telepon, dan titik peta (titik masih perkiraan).
- [ ] Perbarui tanggal event begitu pemkot mengumumkan jadwal resmi (Admin, kolom "Tanggal event").
- [ ] Sesuaikan isi halaman Tentang dan Kebijakan Privasi dengan identitasmu.
- [ ] Peta memakai server ubin OpenStreetMap yang hanya cocok untuk trafik kecil.

Untuk dijadikan APK: setelah online dengan HTTPS, PWA ini bisa dibungkus dengan PWABuilder.
