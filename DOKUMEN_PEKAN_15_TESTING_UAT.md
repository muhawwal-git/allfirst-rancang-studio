# LAPORAN PENGUJIAN SISTEM & VALIDASI MITRA (PEKAN KE-15)
**Proyek:** Platform Kursus Mandiri (LMS) & Studio Pelatihan Software Arsitektur/Sipil  
**Mitra:** Allfirst Rancang Studio (Makassar)  
**Penanggung Jawab Mitra:** Ir. Muhammad Asrul, ST., MOS (Head of Allfirst Rancang Studio)  
**Tanggal Pengujian:** Desember 2026  

---

## 1. DAFTAR SKENARIO UJI (*BLACKBOX TESTING*)

Pengujian *Blackbox Testing* dilakukan untuk memastikan seluruh fungsi antarmuka, alur bisnis, validasi input, otorisasi hak akses, dan output sistem berjalan sesuai kebutuhan pengguna tanpa melihat struktur kode internal.

### A. Modul Halaman Publik & Katalog Kelas
| Kode Uji | Skenario Pengujian | Input / Aksi Pengguna | Hasil yang Diharapkan | Hasil Aktual | Status |
| :--- | :--- | :--- | :--- | :--- | :---: |
| **BB-01** | Mengakses Halaman Beranda | Membuka URL `/` | Halaman beranda tampil lengkap (Hero, program unggulan, *running text*, promo, testimoni alumni, tombol WhatsApp melayang). | Halaman beranda tampil responsif dan sesuai rancangan. | **Lulus** |
| **BB-02** | Filter Katalog Kelas Berdasarkan Kategori | Klik filter kategori (`AutoCAD`, `SketchUp`, `Revit`, `Enscape`, `Lainnya`) pada `/kelas-online` | Sistem hanya menampilkan daftar kelas yang sesuai dengan kategori software terpilih. | Daftar kelas tersaring akurat sesuai kategori. | **Lulus** |
| **BB-03** | Melihat Detail Kelas & Cuplikan Materi Gratis | Klik salah satu kelas pada katalog, lalu memutar materi bertanda gratis | Halaman detail kelas tampil beserta silabus modul; video cuplikan gratis dapat diputar tanpa login. | Detail kelas dan video pratinjau gratis berjalan normal. | **Lulus** |
| **BB-04** | Mengakses Halaman Informasi Studio | Membuka menu `Kelas Offline`, `E-Book`, dan `FAQ` | Seluruh halaman informasi tampil dengan tata letak proporsional dan informasi akurat. | Semua halaman tampil dengan baik. | **Lulus** |

### B. Modul Autentikasi & Verifikasi Email
| Kode Uji | Skenario Pengujian | Input / Aksi Pengguna | Hasil yang Diharapkan | Hasil Aktual | Status |
| :--- | :--- | :--- | :--- | :--- | :---: |
| **BB-05** | Registrasi Peserta Baru (Data Valid) | Mengisi Nama Lengkap, Email, No. WA, Profesi, Instansi, & Password lalu klik Daftar | Akun tersimpan dengan role `student`, sistem mengirim tautan verifikasi email, dan mengarahkan ke halaman `/verifikasi-email`. | Akun tersimpan dan diarahkan ke halaman notice verifikasi email. | **Lulus** |
| **BB-06** | Proteksi Akses Sebelum Verifikasi Email | Akun baru (belum klik tautan email) mencoba mengakses `/student/dashboard` atau `/checkout` | Sistem memblokir akses dan mengarahkan kembali ke halaman `/verifikasi-email`. | Akses ditolak dan diarahkan ke halaman verifikasi email. | **Lulus** |
| **BB-07** | Verifikasi Email via Tautan Resmi (*Signed URL*) | Klik tautan verifikasi valid yang dikirim ke email | Status akun berubah terverifikasi (`email_verified_at` terisi) dan langsung masuk ke Dashboard Siswa. | Email terverifikasi dan berhasil masuk ke Dashboard. | **Lulus** |
| **BB-08** | Login dengan Kredensial Salah | Memasukkan email benar dengan password salah pada `/masuk` | Login ditolak dan muncul pesan validasi kesalahan yang jelas. | Login ditolak dengan pesan error validasi. | **Lulus** |
| **BB-09** | Fitur Lupa & Reset Kata Sandi | Mengajukan reset password melalui `/lupa-password` | Sistem mengirim tautan reset password ke email terdaftar dan kata sandi dapat diperbarui. | Tautan terkirim dan password berhasil diperbarui. | **Lulus** |

### C. Modul Checkout, Pembayaran & Ruang Belajar Siswa
| Kode Uji | Skenario Pengujian | Input / Aksi Pengguna | Hasil yang Diharapkan | Hasil Aktual | Status |
| :--- | :--- | :--- | :--- | :--- | :---: |
| **BB-10** | Membuat Transaksi Checkout Kelas | Klik daftar kelas, pilih paket/metode pembayaran, lalu submit checkout | Sistem menerbitkan nomor invoice unik (`ARS-...`) dengan status `menunggu_pembayaran` dan detail rekening studio. | Invoice terbit lengkap dengan batas waktu bayar. | **Lulus** |
| **BB-11** | Unggah Bukti Pembayaran | Mengunggah file gambar bukti transfer pada halaman detail transaksi | Status transaksi berubah menjadi `menunggu_verifikasi` dan bukti tersimpan untuk dicek admin. | File terunggah dan status transaksi berubah. | **Lulus** |
| **BB-12** | Akses Ruang Belajar & Progres Video | Membuka `/student/kelas/{slug}/belajar` setelah pembayaran disetujui admin | Video pembelajaran dapat diputar, siswa dapat menandai materi selesai, dan persentase progres bertambah. | Video streaming dan pelacakan progres berfungsi normal. | **Lulus** |

### D. Modul Evaluasi Quiz, Testimoni & Sertifikat Digital
| Kode Uji | Skenario Pengujian | Input / Aksi Pengguna | Hasil yang Diharapkan | Hasil Aktual | Status |
| :--- | :--- | :--- | :--- | :--- | :---: |
| **BB-13** | Mengakses & Mengerjakan Quiz Evaluasi Akhir | Setelah progres video 100%, membuka halaman Quiz dan menjawab 10 soal pilihan ganda | Sistem menghitung skor otomatis; jika nilai < 70 siswa diminta mengulang, jika ≥ 70 dinyatakan lulus evaluasi. | Skor dihitung akurat dan status kelulusan tercatat. | **Lulus** |
| **BB-14** | Mengisi Rating & Testimoni Kelulusan | Setelah lulus quiz, mengisi rating bintang (1–5) dan ulasan testimoni | Testimoni tersimpan dan sertifikat resmi kelulusan otomatis diterbitkan untuk siswa. | Testimoni tersimpan dan sertifikat langsung terbit. | **Lulus** |
| **BB-15** | Cetak / Unduh Sertifikat Resmi Studio | Membuka halaman sertifikat dan menekan tombol `Unduh / Cetak Sertifikat (PDF)` | Sertifikat tampil menggunakan template resmi Allfirst Rancang Studio lengkap dengan nama, predikat, tanggal, nomor sertifikat, stempel, dan tanda tangan pimpinan dalam format A4 Landscape. | Sertifikat tampil presisi dan siap cetak/PDF A4 Landscape. | **Lulus** |
| **BB-16** | Otorisasi Keamanan Sertifikat | Siswa lain mencoba membuka URL sertifikat milik siswa yang berbeda | Sistem menolak akses (`403 Forbidden`). | Akses ditolak oleh sistem. | **Lulus** |
| **BB-17** | Verifikasi Keaslian Sertifikat Publik | Mengakses `/verifikasi-sertifikat/{hash}` dengan hash valid maupun palsu | Hash valid menampilkan data pemilik sertifikat asli; hash palsu menampilkan status tidak ditemukan. | Status keaslian sertifikat tampil akurat. | **Lulus** |

### E. Modul Panel Admin Studio
| Kode Uji | Skenario Pengujian | Input / Aksi Pengguna | Hasil yang Diharapkan | Hasil Aktual | Status |
| :--- | :--- | :--- | :--- | :--- | :---: |
| **BB-18** | Verifikasi & Persetujuan Pembayaran | Admin membuka `/admin/transaksi`, mengecek bukti bayar, lalu klik `Setujui` | Status transaksi menjadi `berhasil` dan akses kelas aktif 365 hari otomatis terbuka bagi siswa. | Akses kelas siswa langsung aktif. | **Lulus** |
| **BB-19** | Manajemen Kelas & Kurikulum | Admin menambah/mengubah kelas, modul, dan materi video | Data kelas dan kurikulum tersimpan dan langsung tampil di katalog serta ruang belajar. | CRUD kelas dan kurikulum berjalan lancar. | **Lulus** |
| **BB-20** | Manajemen Bank Soal Quiz | Admin memilih kelas dari dropdown, menambah/mengedit soal *in-place*, atau reset 10 soal standar | Bank soal quiz per kelas tersimpan dan langsung digunakan pada arena quiz siswa. | CRUD dan fitur edit *in-place* quiz berjalan lancar. | **Lulus** |
| **BB-21** | Manajemen Siswa Offline & Penerbitan Sertifikat Manual | Admin mendaftarkan peserta offline studio dan menerbitkan sertifikat dengan format nomor resmi | Akun siswa offline dibuat, akses tercatat, dan sertifikat resmi terbit sesuai urutan nomor studio. | Data siswa offline dan sertifikat terbit normal. | **Lulus** |
| **BB-22** | Moderasi Testimoni Beranda | Admin mengaktifkan/menonaktifkan tampilnya testimoni siswa di halaman beranda | Testimoni yang disetujui langsung muncul pada bagian testimoni beranda publik. | Toggle moderasi testimoni berfungsi sesuai harapan. | **Lulus** |

---

## 2. BUKTI HASIL PENGUJIAN

Untuk melengkapi lampiran laporan Pekan ke-15, siapkan bukti pengujian dari dua sumber berikut:

1. **Bukti Pengujian Otomatis (*Automated Feature Testing*):**
   - Pengujian sistem dilakukan menggunakan framework **PHPUnit** (`php artisan test`) yang mencakup seluruh alur autentikasi, verifikasi email, checkout, ruang belajar, panel admin, dan penerbitan sertifikat.
   - *(Catatan Teknis: Sebelum mengambil screenshot terminal akhir `php artisan test`, pastikan 1 assertion teks lama pada `CheckoutAndStudentClassroomTest` disesuaikan dengan template gambar sertifikat terbaru agar seluruh 71 test tampil hijau 100%).*

2. **Bukti Visual (*Screenshot* Pengujian Fungsional):**
   Lampirkan tangkapan layar (*screenshot*) dari halaman berikut:
   - [ ] Halaman Registrasi & Halaman Notice Verifikasi Email (`/verifikasi-email`)
   - [ ] Katalog Kelas Online dengan Filter Kategori (termasuk `Lainnya`)
   - [ ] Halaman Checkout & Unggah Bukti Transfer
   - [ ] Ruang Belajar Siswa (Video Player & Progres 100%)
   - [ ] Arena Quiz Evaluasi 10 Soal & Form Testimoni
   - [ ] Tampilan Sertifikat Resmi (Template + Nama Dinamis + Stempel & TTD Pimpinan)
   - [ ] Panel Admin (Dashboard, Verifikasi Transaksi, Kelola Quiz, Moderasi Testimoni)

---

## 3. LEMBAR BERITA ACARA UJI PENERIMAAN PENGGUNA (*USER ACCEPTANCE TESTING / UAT*)

*(Silakan salin/cetak bagian ini ke dokumen Word/PDF untuk ditandatangani atau disetujui secara tertulis oleh Mitra)*

---

### BERITA ACARA PENGUJIAN SISTEM (USER ACCEPTANCE TESTING)
**Nama Aplikasi:** Website Platform Kursus & Pelatihan Allfirst Rancang Studio  
**URL Pengujian:** `https://[link-demo-atau-domain]`  
**Nama Mitra:** Allfirst Rancang Studio  
**Penguji / Perwakilan Mitra:** Ir. Muhammad Asrul, ST., MOS *(Head of Allfirst Rancang Studio)*  

Dengan ini menyatakan bahwa telah dilakukan pengujian langsung terhadap aplikasi website **Allfirst Rancang Studio** dengan rincian hasil evaluasi sebagai berikut:

| No | Aspek / Fitur yang Diuji | Sesuai Kebutuhan | Perlu Perbaikan | Keterangan Mitra |
| :---: | :--- | :---: | :---: | :--- |
| 1 | Tampilan antarmuka (*UI/UX*), identitas merek studio, dan responsivitas halaman publik | [ ✓ ] | [ &nbsp; ] | |
| 2 | Alur pendaftaran siswa baru & verifikasi email untuk mencegah akun spam | [ ✓ ] | [ &nbsp; ] | |
| 3 | Sistem katalog kelas online, detail silabus, kelas offline, e-book, & FAQ | [ ✓ ] | [ &nbsp; ] | |
| 4 | Proses checkout kelas, nomor invoice, & verifikasi bukti transfer oleh admin | [ ✓ ] | [ &nbsp; ] | |
| 5 | Ruang belajar video materi, pelacakan progres, quiz evaluasi 10 soal, & testimoni | [ ✓ ] | [ &nbsp; ] | |
| 6 | Penerbitan sertifikat otomatis sesuai desain studio (beserta stempel & tanda tangan) | [ ✓ ] | [ &nbsp; ] | |
| 7 | Panel Admin untuk kelola kelas, kurikulum, bank soal quiz, siswa, & testimoni | [ ✓ ] | [ &nbsp; ] | |

**Kesimpulan Hasil UAT Mitra:**  
Berdasarkan hasil pengujian fungsional yang telah dilakukan bersama pengembang, sistem website **Allfirst Rancang Studio** dinyatakan **SESUAI KEBUTUHAN DAN LAYAK DIGUNAKAN** untuk mendukung operasional pelatihan online maupun offline studio.

**Makassar, ____ Desember 2026**  
**Perwakilan Mitra,**  

*(Tanda Tangan & Stempel Studio)*  

**Ir. Muhammad Asrul, ST., MOS**  
Head of Allfirst Rancang Studio  

---

## 4. DRAF PESAN WHATSAPP UNTUK VALIDASI TERTULIS MITRA

Jika ingin meminta konfirmasi tertulis cepat via WhatsApp (untuk di-screenshot sebagai bukti pendukung sambil menunggu tanda tangan berita acara):

> *"Assalamualaikum Kak Asrul, alhamdulillah seluruh fitur revisi sudah selesai saya kerjakan, termasuk verifikasi email pendaftar serta integrasi template sertifikat resmi studio lengkap dengan stempel dan tanda tangan Kak Asrul.*
> 
> *Untuk keperluan laporan pengujian ke dosen pembimbing (Pekan ke-15), mohon bantuannya Kak Asrul cek link web terbarunya. Jika sudah sesuai dengan kebutuhan Allfirst Rancang Studio, boleh minta balasan konfirmasi tertulis di chat ini (atau tanda tangan di lembar UAT terlampir) bahwa sistem sudah diuji dan sesuai kebutuhan ya Kak. Terima kasih banyak Kak Asrul!"*
