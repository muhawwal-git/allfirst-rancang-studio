# LAPORAN QUICK SECURITY AUDIT — ALLFIRST RANCANG STUDIO

**Target Repositori:** `d:\LARAVEl\allfirst.id-website`  
**Commit Referensi:** `7fcb47d2a842f0c22d01cc1b1f01dc61f32bf4a3`  
**Profil Audit:** `quick` (Static Source Audit & Trust Boundary Analysis, tanpa modifikasi kode target & tanpa pengujian destruktif ke endpoint live)  
**Framework / Runtime:** Laravel `v13.40.0` · PHP `8.5.12` · Tailwind CSS v4 · SQLite (lokal)  
**Tanggal Audit:** 9 Desember 2026  

---

## 1. Ringkasan Eksekutif & Cakupan Teknik Serangan

Audit keamanan dilakukan dengan menelusuri seluruh jalur masuk (*entry surfaces*), batas kepercayaan (*trust boundaries*), kontrol autentikasi & otorisasi, serta titik pemrosesan data (*sinks*) terhadap teknik serangan yang umum digunakan pada aplikasi web:

| Teknik Serangan / Kelas Kerentanan | Status Hasil Audit | Keterangan Singkat |
| :--- | :---: | :--- |
| **SQL Injection (SQLi)** | **Aman** | Seluruh query pencarian (`LIKE`, `where`, binding) memakai parameterisasi Eloquent. Hanya terdapat 3 pemanggilan `*Raw` statis tanpa input pengguna (`AdminTransaksiController.php:29`, `AdminSiswaController.php:42`, `AdminQuizController.php:34`). |
| **Cross-Site Request Forgery (CSRF)** | **Aman** | Seluruh rute berada di grup middleware `web` dengan token CSRF aktif dan tanpa pengecualian (`bootstrap/app.php:9-14`). |
| **Reflected / Stored XSS (Sisi Publik & Siswa)** | **Aman** | Output Blade memakai `{{ }}` atau `nl2br(e(...))` (`kelas-detail.blade.php:126`). Namun ada 2 titik risiko minor dari sisi Admin (lihat **SEC-06**). |
| **Privilege Escalation / Mass Assignment (`role`)** | **Aman (Perlu Hardening)** | Registrasi memaksa `'role' => 'student'` (`RegisterController.php:33`), tetapi atribut `'role'` masih tercantum di `User` `#[Fillable]` (`User.php:15`). |
| **IDOR / Broken Access Control (BAC)** | **Temuan (High)** | Endpoint progres & penyelesaian materi tidak memeriksa kepemilikan akses kelas (**SEC-01**). |
| **Business Logic Bypass (Checkout)** | **Temuan (Medium)** | Parameter `mode=offline` dapat dipakai pada kelas online untuk melewati cek akses aktif (**SEC-02**). |
| **Sensitive File Exposure (Upload)** | **Temuan (Medium)** | Bukti transfer siswa disimpan di disk `public` (`/storage/bukti_transfer/...`) tanpa autentikasi (**SEC-03**). |
| **Brute-Force / Rate-Limit Bypass (IP Spoofing)** | **Temuan (Medium)** | Konfigurasi `trustProxies(at: '*')` memungkinkan spoofing `X-Forwarded-For` jika proxy depan tidak memfilternya (**SEC-04**). |
| **Draft Content Leak & Client-Side Enforcement** | **Temuan (Low)** | Video preview tidak cek status `published` kelas dan batas 15 detik hanya di JS (**SEC-05**). |
| **Credential & Admin Input Hygiene** | **Temuan (Low)** | Password default statis `'password123'` di panel admin (**SEC-07**) serta validasi URL promo & inline JS (**SEC-06**). |

**Total Temuan Terkonfirmasi:** **1 High**, **3 Medium**, **3 Low**, **1 Informational**, serta **3 Item Validasi Deployment (`NEEDS_VALIDATION`)**.

---

## 2. Detail Temuan Kerentanan (*Confirmed Findings*)

### [SEC-01] HIGH — Missing Course-Access Authorization pada Progres & Penyelesaian Materi (`ClassroomController`)
- **Kategori:** Broken Access Control / IDOR
- **Lokasi Sumber:**
  - `routes/web.php:80-81`
  - `app/Http/Controllers/ClassroomController.php:110-155`
- **Deskripsi & Bukti Kode:**
  Pada `ClassroomController::show()` (`:22`) dan `ClassroomController::stream()` (`:97`), sistem sudah memvalidasi apakah pengguna memiliki akses aktif (`$user->hasActiveAccessTo($kelas)` / `$user->canAccessCourse($kelas)`). Namun, kedua endpoint mutasi di bawah ini:
  - `POST /student/materi/{materi}/progress` (`ClassroomController::saveProgress`, `:110-121`)
  - `POST /student/materi/{materi}/complete` (`ClassroomController::markComplete`, `:123-155`)
  hanya dilindungi middleware `auth` dan `verified`, **tanpa memeriksa** apakah siswa yang bersangkutan sudah membeli atau memiliki `AksesKelas` aktif untuk kelas pemilik `{materi}` tersebut.
- **Dampak:**
  Setiap akun siswa yang sudah login dan terverifikasi email dapat mengirim request `POST` langsung ke `/student/materi/{id}/complete` dengan ID materi milik kelas berbayar mana pun yang belum dibeli, sehingga sistem mencatat `sudah_selesai = true` (`100%` selesai) pada tabel `progres_materis` untuk pengguna tersebut. *(Akses ke Quiz tetap terblokir oleh `StudentQuizController` selama belum ada `AksesKelas`, namun integritas data progres pembelajaran di database dapat dimanipulasi).*
- **Rekomendasi Perbaikan Minimal:**
  Tambahkan pengecekan akses kelas pada awal `saveProgress()` dan `markComplete()`:
  ```php
  $kelas = $materi->modul?->kelas;
  abort_unless($kelas && $user->hasActiveAccessTo($kelas), 403);
  ```

---

### [SEC-02] MEDIUM — Business Logic Bypass via Parameter `mode=offline` pada Checkout (`CheckoutController`)
- **Kategori:** Business Logic Flaw
- **Lokasi Sumber:**
  - `app/Http/Controllers/CheckoutController.php:19-25, 56-61, 80-81`
- **Deskripsi & Bukti Kode:**
  `CheckoutController::create()` (`:19`) dan `CheckoutController::store()` (`:56`) menentukan `$isOffline` langsung dari input klien (`$request->query('mode') === 'offline'` atau `$request->input('mode') === 'offline'`) tanpa memeriksa apakah `$kelas->jenis_kelas === 'offline'`. Ketika `$isOffline` bernilai `true`, pengecekan `if (! $isOffline && $user->hasActiveAccessTo($kelas))` dilewati.
- **Dampak:**
  Pengguna dapat mengirimkan parameter `mode=offline` pada halaman checkout kelas yang sebenarnya bertipe `online`, sehingga menghasilkan invoice dengan `jenis_transaksi = 'offline'` dan melewati pengalihan otomatis bagi siswa yang sudah memiliki akses aktif.
- **Rekomendasi Perbaikan Minimal:**
  Validasi agar mode offline hanya diizinkan jika kelas memang bertipe `offline`:
  ```php
  $isOffline = $kelas->jenis_kelas === 'offline'
      && ($request->input('mode') === 'offline' || $request->query('mode') === 'offline');
  ```

---

### [SEC-03] MEDIUM — Berkas Bukti Pembayaran Siswa Disimpan di Disk Publik Tanpa Autentikasi (`TransaksiController`)
- **Kategori:** Sensitive Data Exposure / Insecure File Storage
- **Lokasi Sumber:**
  - `app/Http/Controllers/TransaksiController.php:41-45`
  - `config/filesystems.php:76-78`
  - `resources/views/pages/transaksi-detail.blade.php:147`
- **Deskripsi & Bukti Kode:**
  Saat siswa mengunggah bukti transfer pada `TransaksiController::uploadBukti()`, berkas disimpan menggunakan disk `'public'` (`$request->file('bukti_transfer')->store('bukti_transfer', 'public')`) dan disajikan lewat symlink `public/storage/bukti_transfer/...`.
- **Dampak:**
  Berkas bukti transfer bank (yang berpotensi memuat nama rekening, nominal, tanggal, dan nomor referensi transaksi siswa) berada di direktori statis publik yang dapat diakses langsung via URL tanpa autentikasi atau pengecekan pemilik transaksi.
- **Rekomendasi Perbaikan Minimal:**
  Simpan bukti pembayaran pada disk `'local'` (`storage/app/private/bukti_transfer`), lalu sajikan melalui route controller terproteksi (`auth`) yang memeriksa `$user->id === $transaksi->user_id || $user->isAdmin()` (mengikuti pola `ClassroomController::stream()`).

---

### [SEC-04] MEDIUM — `trustProxies(at: '*')` Memungkinkan IP Spoofing pada Rate Limiter Login & Verifikasi
- **Kategori:** Security Misconfiguration / Rate-Limit Bypass
- **Lokasi Sumber:**
  - `bootstrap/app.php:16`
  - `app/Http/Controllers/Auth/LoginController.php:24-38`
  - `routes/web.php:43, 62, 65`
- **Deskripsi & Bukti Kode:**
  `bootstrap/app.php:16` mengonfigurasi `$middleware->trustProxies(at: '*')`. Sementara itu, proteksi brute-force pada `LoginController::store()` menggunakan `$request->ip()` sebagai bagian dari key throttle (`Str::lower($email)|$request->ip()`), dan route `login.store`, `verification.verify`, serta `verification.send` memakai middleware `throttle` berbasis IP.
- **Dampak:**
  Jika aplikasi diakses tanpa reverse proxy di depan yang menimpa/menghapus header `X-Forwarded-For` dari klien, penyerang dapat memalsukan nilai header `X-Forwarded-For` pada setiap request untuk menghindari pemblokiran rate limiter.
- **Rekomendasi Perbaikan Minimal:**
  Batasi `trustProxies` hanya pada IP reverse proxy tepercaya (atau rentang IP Cloudflare), serta pastikan konfigurasi Nginx/Apache di produksi selalu menimpa header `X-Forwarded-For` dengan IP koneksi asli.

---

### [SEC-05] LOW — Endpoint Preview Video Tidak Memeriksa Status Publikasi Kelas & Limit 15 Detik Hanya di Sisi Klien
- **Kategori:** Authorization / Client-Side Control Reliance
- **Lokasi Sumber:**
  - `app/Http/Controllers/PreviewVideoController.php:15-27`
  - `resources/views/pages/kelas-detail.blade.php:376-409`
- **Deskripsi & Bukti Kode:**
  `PreviewVideoController::__invoke()` hanya memeriksa `$materi->cuplikan_gratis` (`:17`), tanpa memeriksa `$materi->modul?->kelas?->status_publikasi === 'published'`. Selain itu, pembatasan durasi preview 15 detik dijalankan di JavaScript klien sementara endpoint mengembalikan seluruh file video penuh via HTTP 206 (`BinaryFileResponse`).
- **Dampak:**
  Pengunjung anonim dapat mengakses video materi berstatus `cuplikan_gratis` meskipun kelas induknya masih berstatus `draft` dengan menebak ID materi, serta dapat mengunduh video utuh jika menggunakan file video materi penuh.
- **Rekomendasi Perbaikan Minimal:**
  Tambahkan pengecekan `abort_unless($materi->modul?->kelas?->status_publikasi === 'published', 404);` pada `PreviewVideoController`, dan gunakan file video cuplikan khusus berdurasi 15 detik untuk materi preview.

---

### [SEC-06] LOW — Validasi Skema URL Promo (`promo_cta_url`) & Interpolasi JS Inline pada Tombol Salin Rekening
- **Kategori:** Stored XSS Risk (Prasyarat Akun Admin)
- **Lokasi Sumber:**
  - `app/Http/Controllers/Admin/AdminDashboardController.php:158`
  - `resources/views/pages/home.blade.php:474, 538`
  - `resources/views/pages/transaksi-detail.blade.php:110`
- **Deskripsi & Bukti Kode:**
  1. `AdminDashboardController::updatePromo()` memvalidasi `promo_cta_url` hanya sebagai `required|string|max:255` tanpa validasi skema URL (`http`/`https` atau path `/`), lalu dicetak langsung ke `<a href="{{ $promoPopup['cta_url'] }}">`.
  2. `transaksi-detail.blade.php:110` menyisipkan `{{ $bank['nomor_rekening'] }}` di dalam literal string kutip tunggal pada atribut HTML `onclick="navigator.clipboard.writeText('{{ ... }}'); ..."`. Karena HTML attribute di-decode sebelum eksekusi JS, karakter `'` akan lolos dari escaping HTML.
- **Dampak:**
  Hanya dapat dieksploitasi jika akun Admin telah dikompromikan (dampak rendah selama kredensial Admin aman).
- **Rekomendasi Perbaikan Minimal:**
  Validasi `promo_cta_url` agar hanya menerima path relatif `/` atau URL `http://`/`https://`, dan ubah tombol salin rekening di `transaksi-detail.blade.php:110` menggunakan atribut `data-rekening="{{ $bank['nomor_rekening'] }}"` atau `@js($bank['nomor_rekening'])`.

---

### [SEC-07] LOW — Password Default Statis `'password123'` & Overwrite Profil Akun Existing di Panel Admin
- **Kategori:** Weak Default Credentials / Account Hygiene
- **Lokasi Sumber:**
  - `app/Http/Controllers/Admin/AdminSiswaController.php:150-170`
- **Deskripsi & Bukti Kode:**
  Saat Admin mendaftarkan peserta secara manual melalui `AdminSiswaController::store()`, sistem membuat user baru dengan password tetap `'password123'` (`:157`) dan menandai email terverifikasi (`:162`). Jika alamat email yang diinput sudah terdaftar (termasuk akun ber-role `admin`), blok `else` (`:163-170`) langsung memperbarui `name`, `nomor_whatsapp`, `status_profesi`, dan `instansi_asal` akun tersebut.
- **Dampak:**
  Akun peserta yang dibuat oleh Admin rentan diakses oleh pihak lain menggunakan password umum `'password123'` apabila peserta tidak segera mengganti kata sandi.
- **Rekomendasi Perbaikan Minimal:**
  Gunakan password acak (`Str::random(12)`) saat membuat akun baru dari panel admin lalu kirim tautan atur kata sandi (atau tampilkan password sekali pakai ke admin), dan cegah pembaruan profil otomatis jika email yang cocok ber-role `admin`.

---

### [SEC-08] INFORMATIONAL — Ketidaksesuaian Field `instansi` vs `instansi_asal` & Rate Limit `POST /lupa-password`
- **Lokasi Sumber:** `resources/views/auth/register.blade.php:117-120`, `app/Http/Requests/Auth/RegisterRequest.php:27`, `routes/web.php:45, 49`, `app/Models/User.php:15`.
- **Observasi:**
  1. Form registrasi HTML mengirim `name="instansi"`, sementara `RegisterRequest` memvalidasi `instansi_asal` sehingga input instansi dari browser terabaikan.
  2. `POST /daftar` dan `POST /lupa-password` belum memiliki route-level `throttle:` middleware (meski `Password` broker memiliki throttle 60 detik per email).
  3. Atribut `'role'` sebaiknya dihapus dari `User` `#[Fillable]` (`app/Models/User.php:15`) sebagai *defense-in-depth* agar tidak pernah berisiko terisi mass-assignment di pengembangan masa depan.

---

## 3. Aspek Infrastruktur & Deployment yang Memerlukan Validasi (`NEEDS_VALIDATION`)

Hal-hal berikut tidak dapat dipastikan dari kode sumber repositori saja dan **wajib diverifikasi pada server produksi (VPS/Hosting)** sebelum peluncuran resmi:

1. **Konfigurasi `.env` Produksi:** Pastikan `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY` digenerate baru dan dirahasiakan, `SESSION_SECURE_COOKIE=true` (saat HTTPS aktif), dan `MAIL_MAILER=smtp` dengan kredensial resmi.
2. **Keamanan Web Server & Direktori Private:** Pastikan Nginx/Apache memblokir akses langsung ke `.env`, `.git`, dan `storage/app/private`, serta `Options -Indexes` aktif agar isi `public/storage` tidak dapat di-*listing*.
3. **Topologi Reverse Proxy / Cloudflare:** Pastikan server web di belakang proxy tidak menerima header `X-Forwarded-For` palsu langsung dari internet (jika menggunakan VPS dengan port 80/443 terbuka selain lewat Cloudflare).

---

## 4. Ringkasan Prioritas Perbaikan Sebelum Go-Live

1. **Prioritas Utama (Wajib):** Perbaiki **SEC-01** (tambah cek `hasActiveAccessTo` di `ClassroomController::saveProgress` & `markComplete`) dan **SEC-02** (batasi `mode=offline` hanya untuk kelas `offline` di `CheckoutController`).
2. **Prioritas Menengah (Sangat Disarankan):** Perbaiki **SEC-03** (pindahkan bukti transfer ke disk `local` dengan route controller terproteksi) dan **SEC-04** (konfigurasi `trustProxies` sesuai proxy produksi).
3. **Prioritas Minor / Hardening:** Perbaiki **SEC-05**, **SEC-06**, **SEC-07**, dan **SEC-08** serta lakukan pengecekan daftar `NEEDS_VALIDATION` saat deploy ke VPS.
