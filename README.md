 # **ShopEase — Authentication System**
---

ShopEase merupakan aplikasi e-commerce berbasis web yang dikembangkan menggunakan CodeIgniter 4 dan MySQL untuk menyediakan layanan belanja produk lifestyle secara online.

Pengembangan aplikasi ini berfokus pada implementasi Authentication System, pengelolaan session, keamanan akun, serta pembatasan hak akses berdasarkan role pengguna. Aplikasi tetap mempertahankan fitur utama e-commerce dengan antarmuka responsif bertema Pastel Lifestyle Store.

## **Fitur Utama**
---

### **Authentication System**
---

- Registrasi pengguna dengan validasi input.
- Login dan logout menggunakan session.
- Password hashing dan password verification.
- Validasi email unik dan konfirmasi password.
- Password strength indicator.
- Show/hide password.
- Remember Me dengan masa berlaku 30 hari.
- Token rotation pada proses login otomatis.
- Login throttling untuk membatasi percobaan login.
- Redirect halaman berdasarkan role pengguna.
- Pembatasan akses halaman menggunakan filter.

### **Account Management**
---

- Melihat informasi profil pengguna.
- Mengubah nama, email, dan nomor telepon.
- Mengganti password dengan verifikasi password lama.
- Melihat riwayat aktivitas login pribadi.
- Melihat daftar perangkat yang diingat.
- Menghapus token Remember Me pada perangkat tertentu.
- Mengakhiri session pada perangkat lain.

### **Customer**
---

- Melihat katalog dan detail produk.
- Pencarian, filter kategori, dan pengurutan produk.
- Mengelola keranjang belanja.
- Mengelola alamat pengiriman.
- Melakukan checkout.
- Mengunggah bukti pembayaran.
- Melihat riwayat dan status pesanan.
- Membatalkan pesanan sebelum pembayaran dikirim.
- Melakukan konfirmasi penerimaan pesanan.

### **Administrator**
---

- Dashboard administrasi.
- Pengelolaan produk dan kategori.
- Verifikasi dan penolakan pembayaran.
- Pengelolaan pesanan.
- Laporan penjualan dan ekspor CSV.
- Pengelolaan pesan pelanggan.
- Pencarian dan filter pengguna.
- Mengubah role pengguna.
- Menonaktifkan dan mengaktifkan akun pengguna.
- Mencabut session pengguna.
- Melihat seluruh riwayat aktivitas login.

### **Operator**
---

- Dashboard operasional.
- Melihat dan memproses pesanan yang telah diverifikasi.
- Mengelola informasi pengiriman.
- Memasukkan kurir dan nomor resi.
- Memperbarui status pengiriman.
- Mengelola profil dan keamanan akun pribadi.

## **Teknologi yang Digunakan**
---

| Teknologi | Keterangan |
|---|---|
| CodeIgniter 4.7.6 | Framework backend |
| PHP | Bahasa pemrograman server-side |
| MySQL | Database management system |
| HTML5 | Struktur halaman |
| CSS3 | Styling dan responsive layout |
| JavaScript | Interaktivitas antarmuka |
| Composer | Dependency management |
| Git | Version control |
| MVC | Arsitektur aplikasi |

## **Authentication Flow**
---

### **Registrasi**
---

```text
Registration Form
        |
        v
Input Validation
        |
        v
Password Hashing
        |
        v
Save User to Database
        |
        v
Login Page
```

Setiap pengguna yang melakukan registrasi melalui halaman publik secara otomatis mendapatkan role customer. Password disimpan dalam bentuk hash menggunakan fungsi `password_hash()`.

### **Login**
---

```text
Login Form
        |
        v
Input Validation
        |
        v
Login Throttling
        |
        v
Password Verification
        |
        v
Account Status Validation
        |
        v
Session Regeneration
        |
        v
Save User Session
        |
        v
Redirect Based on Role
```

Pengguna diarahkan ke halaman sesuai dengan role setelah email, password, dan status akun berhasil diverifikasi.

### **Remember Me**
---

```text
Login with Remember Me
        |
        v
Generate Random Token
        |
        v
Store Token Hash in Database
        |
        v
Store Token in Browser Cookie
        |
        v
Session Expired
        |
        v
Token Verification
        |
        v
Token Rotation
        |
        v
Automatic Login
```

Remember Me menggunakan token acak dengan masa berlaku 30 hari. Database hanya menyimpan hash token, sedangkan token asli disimpan melalui cookie browser.

Token diperbarui setiap kali digunakan untuk melakukan login otomatis.

## **Role-Based Access Control**
---

| Fitur | Customer | Admin | Operator |
|---|:---:|:---:|:---:|
| Login dan logout | Ya | Ya | Ya |
| Remember Me | Ya | Ya | Ya |
| Pengelolaan profil | Ya | Ya | Ya |
| Ganti password | Ya | Ya | Ya |
| Riwayat login pribadi | Ya | Ya | Ya |
| Pengelolaan perangkat | Ya | Ya | Ya |
| Keranjang dan checkout | Ya | Tidak | Tidak |
| Dashboard operasional | Tidak | Ya | Ya |
| Pengelolaan produk | Tidak | Ya | Tidak |
| Pengelolaan kategori | Tidak | Ya | Tidak |
| Verifikasi pembayaran | Tidak | Ya | Tidak |
| Pengelolaan pengiriman | Tidak | Ya | Ya |
| Laporan penjualan | Tidak | Ya | Tidak |
| Pengelolaan pengguna | Tidak | Ya | Tidak |
| Riwayat login seluruh pengguna | Tidak | Ya | Tidak |

Pembatasan akses diterapkan pada sisi server menggunakan filter CodeIgniter 4. Pengguna yang belum login diarahkan ke halaman login, sedangkan pengguna dengan role yang tidak sesuai akan mendapatkan response HTTP 403 Forbidden.

## **Keamanan Sistem**
---

| Mekanisme | Implementasi |
|---|---|
| Password Hashing | Password disimpan menggunakan `password_hash()` |
| Password Verification | Verifikasi menggunakan `password_verify()` |
| CSRF Protection | Perlindungan request melalui token CSRF |
| Session Regeneration | Pembaruan ID session setelah login |
| Login Throttling | Pembatasan percobaan login |
| Token Rotation | Pembaruan token Remember Me setelah login otomatis |
| Token Hashing | Penyimpanan hash token menggunakan SHA-256 |
| Role Filter | Pembatasan akses berdasarkan role |
| Guest Filter | Pembatasan halaman login dan registrasi bagi pengguna yang sudah login |
| Identity Filter | Pemeriksaan ulang status akun dan versi session |
| Session Revocation | Pencabutan session melalui session version |
| Input Validation | Validasi data pada sisi server |
| Login Activity | Pencatatan aktivitas autentikasi |
| Ownership Validation | Pemeriksaan kepemilikan data pengguna |
| Secure Cookie | HttpOnly, SameSite Lax, dan Secure pada HTTPS |

Login throttling diterapkan sebanyak lima percobaan per 60 detik untuk kombinasi alamat IP dan email, serta 20 percobaan per 60 detik berdasarkan alamat IP.

Perubahan password, email, role, dan status akun dapat menyebabkan session lama dicabut untuk menjaga keamanan pengguna.

## **Struktur Project**
---

```text
shopease-auth/
├── app/
│   ├── Config/
│   │   ├── Routes.php
│   │   └── Filters.php
│   │
│   ├── Controllers/
│   │   ├── Account.php
│   │   ├── Auth.php
│   │   ├── BaseController.php
│   │   ├── Cart.php
│   │   ├── Catalog.php
│   │   ├── Checkout.php
│   │   ├── Orders.php
│   │   ├── Pages.php
│   │   └── Panel/
│   │       ├── Dashboard.php
│   │       ├── Fulfillment.php
│   │       ├── Inventory.php
│   │       ├── Payments.php
│   │       └── Users.php
│   │
│   ├── Models/
│   │   ├── UserModel.php
│   │   ├── ProductModel.php
│   │   ├── CartModel.php
│   │   ├── OrderModel.php
│   │   ├── RememberTokenModel.php
│   │   └── LoginActivityModel.php
│   │
│   ├── Services/
│   │   ├── AccountSecurity.php
│   │   └── OrderFlow.php
│   │
│   ├── Filters/
│   │   ├── IdentityFilter.php
│   │   ├── GuestFilter.php
│   │   └── RoleFilter.php
│   │
│   ├── Database/
│   │   ├── Migrations/
│   │   └── Seeds/
│   │
│   ├── Helpers/
│   │   └── shop_helper.php
│   │
│   └── Views/
│       ├── account/
│       ├── auth/
│       ├── customer/
│       ├── errors/
│       ├── layouts/
│       ├── panel/
│       ├── partials/
│       └── shop/
│
├── public/
│   └── assets/
│       ├── products/
│       ├── shop.css
│       └── shop.js
│
├── tests/
├── writable/
├── env.example
├── composer.json
├── spark
└── README.md
```

## **Database**
---

Aplikasi menggunakan database MySQL dengan nama `shopease_auth`.

Struktur database terdiri dari 12 tabel yang digunakan untuk mendukung sistem autentikasi dan transaksi e-commerce.

| Tabel | Keterangan |
|---|---|
| users | Menyimpan informasi pengguna |
| categories | Menyimpan kategori produk |
| products | Menyimpan informasi produk |
| addresses | Menyimpan alamat pelanggan |
| carts | Menyimpan keranjang belanja |
| orders | Menyimpan informasi pesanan |
| order_items | Menyimpan detail item pesanan |
| payments | Menyimpan informasi pembayaran |
| shipments | Menyimpan informasi pengiriman |
| messages | Menyimpan pesan pelanggan |
| remember_tokens | Menyimpan hash token Remember Me |
| login_activity | Menyimpan riwayat aktivitas login |

### **Authentication Migration**
---

Pengembangan Authentication System menggunakan migration lanjutan tanpa mengubah migration awal aplikasi.

```text
2026-12-01-000001_CreateShop.php
2026-12-01-000002_UpgradeAuthentication.php
```

Migration `UpgradeAuthentication` menambahkan beberapa kolom pada tabel `users`.

| Kolom | Keterangan |
|---|---|
| phone | Nomor telepon pengguna |
| active | Status aktif atau nonaktif akun |
| session_version | Versi session pengguna |
| last_login | Waktu terakhir pengguna berhasil login |

Selain itu, migration membuat tabel `remember_tokens` dan `login_activity` untuk mendukung pengelolaan keamanan akun.

## **Routing**
---

### **Authentication Routes**
---

| Method | Route | Keterangan |
|---|---|---|
| GET | /register | Halaman registrasi |
| POST | /register | Proses registrasi |
| GET | /login | Halaman login |
| POST | /login | Proses autentikasi |
| POST | /logout | Mengakhiri session |

### **Account Routes**
---

| Method | Route | Keterangan |
|---|---|---|
| GET | /account | Halaman akun pengguna |
| POST | /account/profile | Memperbarui profil |
| POST | /account/password | Mengganti password |
| POST | /account/devices/:id/remove | Menghapus token perangkat |
| POST | /account/revoke | Mencabut session perangkat lain |

### **Administrator Routes**
---

| Method | Route | Keterangan |
|---|---|---|
| GET | /panel/users | Daftar pengguna |
| POST | /panel/users/:id/update | Memperbarui role dan status akun |
| POST | /panel/users/:id/revoke | Mencabut session pengguna |
| GET | /panel/login-activity | Riwayat aktivitas autentikasi |

## **Instalasi dan Konfigurasi**
---

### **Persyaratan Sistem**
---

- PHP 8.2 atau versi kompatibel yang lebih baru.
- Composer.
- MySQL Server.
- Git.
- PHP Extension: intl, mbstring, mysqli, dan fileinfo.

### **1. Clone Repository**
---

```bash
git clone https://github.com/USERNAME/shopease-authentication.git
cd shopease-authentication
```

Sesuaikan `USERNAME` dengan username pemilik repository.

### **2. Install Dependency**
---

```bash
composer install
```

### **3. Membuat Database**
---

Jalankan MySQL Server, kemudian buat database baru.

```sql
CREATE DATABASE IF NOT EXISTS shopease_auth
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;
```

### **4. Konfigurasi Environment**
---

Salin file `env.example` menjadi `.env`.

Windows PowerShell:

```powershell
Copy-Item env.example .env
```

Linux atau macOS:

```bash
cp env.example .env
```

Sesuaikan konfigurasi pada file `.env`.

```ini
CI_ENVIRONMENT = development

app.baseURL = 'http://localhost:8084/'
app.indexPage = ''

database.default.hostname = 127.0.0.1
database.default.database = shopease_auth
database.default.username = root
database.default.password = 'YOUR_MYSQL_PASSWORD'
database.default.DBDriver = MySQLi
database.default.port = 3306

session.cookieName = shopease_auth_session
security.cookieName = shopease_auth_csrf
```

Sesuaikan username dan password dengan konfigurasi MySQL pada perangkat masing-masing.

### **5. Menjalankan Migration**
---

```bash
php spark migrate
```

### **6. Menjalankan Seeder**
---

```bash
php spark db:seed DatabaseSeeder
```

Seeder menyediakan data awal berupa produk, kategori, akun pengguna, alamat, dan contoh pesanan untuk keperluan demonstrasi aplikasi.

Seeder cukup dijalankan satu kali pada database baru.

### **7. Menjalankan Aplikasi**
---

```bash
php spark serve --port 8084
```

Aplikasi dapat diakses melalui:

```text
http://localhost:8084
```

## **Akun Demo**
---

| Role | Email | Password |
|---|---|---|
| Administrator | admin@shopease.test | ShopEase123! |
| Operator | operator@shopease.test | ShopEase123! |
| Customer | customer@shopease.test | ShopEase123! |
| Customer | nara@shopease.test | ShopEase123! |

Seluruh akun merupakan data dummy yang digunakan untuk pengujian pada lingkungan lokal.

## **Skenario Pengujian**
---

| Skenario | Hasil yang Diharapkan |
|---|---|
| Registrasi dengan data valid | Akun customer berhasil dibuat |
| Registrasi dengan email duplikat | Registrasi ditolak |
| Konfirmasi password berbeda | Validasi gagal |
| Login dengan kredensial valid | Redirect sesuai role |
| Login dengan password salah | Pesan autentikasi gagal |
| Percobaan login berulang | Login dibatasi sementara |
| Login dengan Remember Me | Token perangkat tersimpan |
| Session berakhir dengan token valid | Login otomatis |
| Menggunakan token lama setelah rotation | Token ditolak |
| Mengubah profil | Informasi pengguna diperbarui |
| Mengganti password | Password diperbarui dan session lain dicabut |
| Menghapus perangkat yang diingat | Token Remember Me dihapus |
| Mencabut session perangkat lain | Session lama tidak dapat digunakan |
| Administrator mengubah role | Role pengguna diperbarui |
| Administrator menonaktifkan akun | Pengguna tidak dapat login |
| Mengakses halaman privat tanpa login | Redirect ke halaman login |
| Mengakses halaman dengan role tidak sesuai | HTTP 403 Forbidden |
| Pengguna aktif membuka halaman login | Redirect sesuai role |
| Logout | Session autentikasi berakhir |

## **User Interface**
---

ShopEase menggunakan konsep Pastel Lifestyle Store dengan kombinasi warna pastel, tipografi editorial, ilustrasi produk, dan layout responsif.

| Warna | Hex Code |
|---|---|
| Lilac | `#E5DEF4` |
| Butter | `#F5E9B7` |
| Blue | `#DBE9F3` |
| Pink | `#F3DCE3` |
| Sage | `#DBE9DB` |
| Paper | `#FFFDFA` |
| Ink | `#282739` |

Pengembangan antarmuka Authentication System mencakup halaman login, registrasi, pengelolaan profil, keamanan akun, perangkat yang diingat, pengelolaan pengguna, dan riwayat aktivitas autentikasi.

Identitas visual tetap konsisten antara halaman toko dan dashboard administrasi.

## **Catatan**
---

- Aplikasi dikembangkan menggunakan arsitektur Model-View-Controller (MVC).
- Sistem autentikasi menggunakan session dan filter bawaan CodeIgniter 4.
- File `.env`, dependency `vendor`, data session, dan file upload pribadi tidak disertakan dalam repository.
- Transaksi pembayaran dan pengiriman merupakan simulasi.
- Aplikasi tidak terintegrasi dengan payment gateway maupun API layanan pengiriman.
- Akun demo hanya digunakan pada lingkungan pengembangan lokal.
- Penggunaan pada lingkungan production memerlukan konfigurasi HTTPS, pembaruan keamanan, serta pengujian tambahan.

## **Author**
---

**Rahma Sakinah**

NRP: 5025241222

Informatika — Institut Teknologi Sepuluh Nopember
