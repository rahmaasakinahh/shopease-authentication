# **ShopEase — Authentication Update**
---

Aplikasi toko online perlengkapan lifestyle berbasis CodeIgniter 4 dan MySQL. Pengembangan dari versi sebelumnya, dengan fokus autentikasi, keamanan akun, dan pengelolaan pengguna.

## **Instalasi di Windows**
---

Paket ini berisi source overlay (bukan framework/vendor lengkap). Buat project kosong terlebih dahulu:

```powershell
cd D:\xamp\htdocs
composer create-project codeigniter4/appstarter shopease-auth 4.7.6
```

Ekstrak seluruh isi ZIP ke `D:\xamp\htdocs\shopease-auth` dan pilih Replace. Jangan menimpa project lain. Buat database `shopease_auth` menggunakan MySQL yang sudah berjalan:

```sql
CREATE DATABASE IF NOT EXISTS shopease_auth CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

```powershell
cd D:\xamp\htdocs\shopease-auth
Copy-Item env.example .env
code .
```

Edit `.env`: isi password MySQL sendiri; hostname 127.0.0.1, port database 3306, nama database shopease_auth, port aplikasi 8084. Aktifkan intl, mbstring, mysqli, fileinfo di PHP. Pastikan folder writable dapat ditulis dan PHP mendukung upload 2 MB.

```powershell
php spark migrate
php spark db:seed DatabaseSeeder
php spark routes
php spark serve --port 8084
```

Buka http://localhost:8084/. Seeder menambahkan 12 produk, 4 kategori, 4 akun demo, alamat contoh, dan empat contoh pesanan pada database kosong. Jangan jalankan migration refresh pada database yang berisi data penting.

## **Akun Demo**
---

| Role | Email | Password |
|---|---|---|
| Admin | admin@shopease.test | ShopEase123! |
| Operator | operator@shopease.test | ShopEase123! |
| Customer | customer@shopease.test | ShopEase123! |
| Customer tambahan | nara@shopease.test | ShopEase123! |

## **Fitur**
---

- Beranda, About, Contact (pesan disimpan ke inbox admin), katalog dengan pencarian/filter/sort/paginasi, detail dengan slug.
- Customer: registrasi, login, keranjang database, buku alamat, checkout transaksional, unggah bukti transfer, riwayat pesanan, pembatalan sebelum pembayaran dikirim, konfirmasi penerimaan.
- Admin: dashboard, CRUD produk/kategori, upload gambar, verifikasi pembayaran (terima/tolak + alasan), pengelolaan pesanan, laporan periode dan CSV, pesan masuk.
- Operator: pesanan terbayar, kurir dan resi, penyelesaian pesanan. Tidak dapat mengakses inventaris atau verifikasi pembayaran.
- Named routes dan route group, controller terpisah, dua layout, partial view, CSRF, role filter, ownership check, 403/404.

## **Alur Pengujian**
---

1. Login customer, tambahkan produk, checkout, pilih alamat. Unggah gambar bukti simulasi (contoh: `app/Database/Seeds/assets/demo-receipt.png`).
2. Logout, login admin, buka Verifikasi Pembayaran. Terima bukti atau tolak dengan alasan. Jika ditolak, customer dapat unggah ulang.
3. Login operator, buka Pesanan & Pengiriman, pilih pesanan yang sudah disetujui, isi kurir dan nomor resi demo, tandai dikirim.
4. Login customer, buka detail pesanan, konfirmasi diterima. Status menjadi selesai.
5. Login admin, buka laporan dan unduh CSV. Uji CRUD, stok, validasi upload, dan akses role yang tidak berhak.

Pembayaran dan pengiriman adalah simulasi. Tidak ada integrasi bank, payment gateway, API kurir, atau pengiriman pesan email. Gambar produk adalah ilustrasi SVG lokal yang dibuat untuk proyek. Jangan menggunakan data sensitif atau bukti transfer asli.

## **Struktur**
---

- `app/Config/Routes.php`: named routes dan filter per role.
- `app/Controllers/`: halaman publik, katalog, auth, keranjang, checkout, pesanan.
- `app/Controllers/Panel/`: dashboard, inventaris, pembayaran, pengiriman.
- `app/Models/`: akses data produk, user, keranjang, pesanan.
- `app/Services/OrderFlow.php`: transaksi checkout dan perubahan status.
- `app/Views/layouts/`, `partials/`: layout dan komponen bersama.
- `app/Database/`: migration dan seeder.
- `public/assets/`: CSS, JavaScript dan gambar produk.
- `writable/uploads/proofs/`: bukti bayar privat, hanya disajikan lewat controller terotorisasi.

## **Catatan Pengujian**
---

Source diperiksa menggunakan PHP lint. Pengujian integrasi MySQL dan CodeIgniter perlu dilakukan pada lingkungan lokal setelah instalasi dependency. File `.env`, data runtime dan bukti pembayaran tidak boleh dipublikasikan ke GitHub.

## **Authentication Update**
---

- Registrasi dengan email unik, nomor telepon, konfirmasi password, persetujuan; role customer ditetapkan server.
- Password minimal 8 karakter, berisi huruf dan angka, maksimal 72 byte. Password di-hash dengan PHP.
- Login throttling: token bucket CodeIgniter (5 percobaan per pasangan IP/email dan 20 per IP per 60 detik). Gunakan cache file bawaan yang dapat ditulis, bukan dummy.
- Remember Me: cookie HttpOnly dan SameSite=Lax, Secure saat HTTPS, token acak di-hash di database, kedaluwarsa 30 hari dan dirotasi saat login otomatis.
- Pemeriksaan status dan versi sesi pada setiap request. Logout melalui POST/CSRF; token perangkat dicabut.
- Profil, ganti password, daftar perangkat yang diingat, hapus token perangkat, pencabutan semua sesi lain, dan aktivitas login.
- Panel admin: cari/filter pengguna, ubah role/status, cabut sesi, filter aktivitas login. Akun admin dilindungi dari perubahan melalui panel; promosi menjadi admin tidak dapat dibalik lewat panel.
- Menghapus satu token hanya menghapus Remember Me, bukan sesi aktif; gunakan pencabutan semua sesi untuk mengakhiri sesi aktif lain.

Migration `2026-12-01-000002_UpgradeAuthentication.php` menambahkan kolom `phone`, `active`, `session_version`, `last_login` ke tabel users dan membuat tabel `remember_tokens` dan `login_activity`. Tidak mengubah migration awal. Database baru memiliki 12 tabel.

File utama: `app/Services/AccountSecurity.php`, `app/Controllers/Auth.php`, `app/Controllers/Account.php`, `app/Controllers/Panel/Users.php`, `app/Filters/IdentityFilter.php`, `GuestFilter.php`, `RoleFilter.php`.

## **Pengujian Autentikasi (manual)**
---

Jalankan pengujian berikut pada database demo, bukan akun asli. Hasil yang dicantumkan adalah ekspektasi, belum hasil uji runtime.

| Skenario | Hasil yang diharapkan |
|---|---|
| Daftar dengan email baru, password valid, konfirmasi cocok | Akun customer dibuat dan diarahkan ke login |
| Email duplikat / password pendek / konfirmasi berbeda | Registrasi ditolak |
| Login customer, admin, operator | Beranda untuk customer, panel untuk staf |
| Email tak terdaftar atau password salah | Pesan kredensial yang sama |
| Percobaan login berulang dengan cepat | Pesan pembatasan login |
| Guest membuka /account | Redirect ke login |
| Operator atau customer membuka /panel/users | HTTP 403 |
| Login dengan Remember Me, hapus hanya cookie sesi shopease_auth_session di DevTools, reload /account | Login otomatis, cookie token berubah |
| Logout dan buka /account | Redirect login, token perangkat dicabut |
| Ubah profil / ganti password (password lama benar) | Perubahan tersimpan; ganti password mencabut sesi lain |
| Login customer di browser kedua, lalu admin nonaktifkan akun itu | Request berikutnya diarahkan ke login |
| Admin ubah customer menjadi operator | Sesi lama dicabut; login ulang menuju panel |
| Admin lihat /panel/login-activity | Log login dan filter hasil tersedia |
| Customer checkout dan admin verifikasi, operator kirim | Fitur transaksi versi sebelumnya tetap berjalan |

Untuk percobaan login antar skenario, tunggu token bucket terisi kembali atau jalankan `php spark cache:clear` hanya pada lingkungan demo lokal. Jangan memperlihatkan cookie, password, atau hash asli pada screenshot laporan.

Versi ini memakai cookie sesi dan CSRF terpisah untuk mengurangi konflik dengan project sebelumnya pada localhost. Karena cookie tidak dipisahkan berdasarkan port, pastikan nama cookie ini tidak sama dengan aplikasi lain. Gunakan HTTPS dan runtime PHP yang masih mendapat patch keamanan untuk deployment; project ini hanya untuk demo lokal. Log menyimpan IP dan user agent; jangan gunakan data pribadi nyata.
