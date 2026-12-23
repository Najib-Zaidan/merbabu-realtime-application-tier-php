# API Application-Tier Merbabu Base Camp (modul Pengawasan)

PHP Native, pola Service Layer + DAO. Data-Tier: MySQL 8 (`db_merbabu_base_camp`).

## Menjalankan
1. Pasang PHP 8.1+ dengan ekstensi `pdo_mysql` (di XAMPP sudah ada).
2. Pastikan database sudah dibuat dari repo data-tier (`create_database.sql`, `create_tables.sql`, `insert_data.sql`).
3. Sesuaikan `config/config.php` (host, user, password).
4. Dari folder proyek:
   ```
   php -S localhost:8080 -t public public/index.php
   ```
5. Coba di browser: http://localhost:8080/ketersediaan

## Struktur
```text
public/index.php        titik masuk (autoload + router)
config/                 config.php, Database.php (koneksi PDO), routes.php
core/                   App (router), Controller (dasar), Model (dasar DAO), ApiException
controllers/            terima request, panggil service, kirim JSON
services/               validasi dan aturan bisnis
models/                 DAO: seluruh SQL
```
Alur: `Controller -> Service -> Model(DAO) -> MySQL`. Controller tidak menyentuh database.

## Format respons
Sukses: `{"status":"success","data":...,"meta":{...}}`
Gagal : `{"status":"error","message":"...","errors":{"field":"pesan"}}`
Kode HTTP: 200, 201 (dibuat), 400 (JSON rusak), 404, 405, 409 (konflik), 422 (validasi), 500.

## Endpoint

| Method | Alamat | Fungsi |
|---|---|---|
| GET | `/ketersediaan` | Daftar ketersediaan + ringkasan. Query: `search`, `kategori`, `status` (Tersedia/Terbatas/Habis), `page`, `per_page` |
| GET | `/pemeliharaan` | Daftar pemeliharaan. Query: `search`, `status`, `jenis`, `page`, `per_page` |
| GET | `/pemeliharaan/{id}` | Detail satu catatan |
| GET | `/pemeliharaan/opsi-alat` | Alat aktif untuk dropdown form |
| POST | `/pemeliharaan` | Tambah (status awal default `dijadwalkan`) |
| PUT | `/pemeliharaan/{id}` | Ubah (field yang tidak dikirim memakai nilai lama) |
| DELETE | `/pemeliharaan/{id}` | Hapus |

`per_page` maksimal 200 (default 20).

### Contoh body POST /pemeliharaan
```json
{
  "id_alat": 1,
  "tanggal_pemeliharaan": "2026-12-10",
  "jenis_pemeliharaan": "perbaikan",
  "jumlah_unit": 1,
  "deskripsi": "Memperbaiki resleting tenda",
  "status_pemeliharaan": "proses",
  "id_petugas": 1
}
```
`jenis_pemeliharaan`: pemeriksaan | perawatan | perbaikan.
`status_pemeliharaan`: dijadwalkan | proses | selesai.

## Aturan bisnis (di PemeliharaanService)
- Semua field wajib valid; tanggal berformat `YYYY-MM-DD`; `jumlah_unit` bilangan bulat > 0.
- Alat harus ada dan berstatus aktif; `jumlah_unit` tidak boleh melebihi `jumlah_total` alat.
- Saat status `proses`, `jumlah_unit` tidak boleh melebihi stok tersedia (hanya status `proses` yang mengurangi stok).
- Petugas (jika diisi) harus ada dan akunnya aktif.
- Status `selesai` bersifat final: tidak bisa dibuka lagi dan tidak bisa dihapus (riwayat).

## Rumus ketersediaan (KetersediaanModel)
`tersedia = jumlah_total - sedang_disewa - dalam_perawatan - tidak_layak`
- sedang_disewa: unit pada penyewaan `berlangsung` yang belum dikembalikan
- dalam_perawatan: pemeliharaan berstatus `proses`
- tidak_layak: unit dikembalikan dengan kondisi `rusak_berat` atau `hilang`
- Status: `Habis` jika tersedia = 0, `Terbatas` jika tersedia kurang dari 20% total, selain itu `Tersedia`.

## Catatan
- Belum ada login: `id_petugas` masih dikirim dalam body. Setelah login jadi, ambil dari sesi/token.
- Belum ada pemberitahuan ke WebSocket server (poin realtime ditunda). Titik yang nanti perlu mengirim event: `PemeliharaanService::tambah`, `ubah`, `hapus`.
- Rumus ketersediaan ditulis ulang di SQL (tidak memakai view `v_ketersediaan_alat`) supaya tidak bergantung pada nama kolom view. Jika view sudah final, `KetersediaanModel` bisa disederhanakan memakai view tersebut.

## Menjalankan dengan XAMPP (Windows)
MySQL dari XAMPP (phpMyAdmin) sudah cukup sebagai Data-Tier. Server PHP tidak perlu Apache:
```
C:\xampp\php\php.exe -S localhost:8080 -t public public/index.php
```
(jalankan dari folder proyek application-tier). Pastikan `extension=pdo_mysql` aktif di `C:\xampp\php\php.ini`
dan database `db_merbabu_base_camp` sudah ada. User/password di `config/config.php` default XAMPP: root, kosong.

## Modul Master Data
| Method | Alamat | Fungsi |
|---|---|---|
| GET | `/kategori` | Daftar kategori |
| GET | `/alat`, `/alat/{id}` | Daftar/detail alat. Query: `search`, `status`, `page`, `per_page` |
| POST / PUT | `/alat`, `/alat/{id}` | Tambah/ubah alat |
| DELETE | `/alat/{id}` | Menonaktifkan alat (409 jika sedang disewa) |
| GET | `/penyewa`, `/penyewa/{id}` | Daftar/detail penyewa. Query: `search`, `page`, `per_page` |
| POST / PUT | `/penyewa`, `/penyewa/{id}` | Tambah/ubah penyewa |
| DELETE | `/penyewa/{id}` | Hapus (409 jika punya riwayat sewa) |
