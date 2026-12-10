
# Dokumen Kebutuhan Sistem
## Sistem Informasi Kelas Ibu Balita – UPTD Puskesmas Sumbang I

## 1. Gambaran Umum

Sistem Informasi Kelas Ibu Balita merupakan aplikasi berbasis web untuk mendukung pengelolaan kegiatan Kelas Ibu Balita di lingkungan UPTD Puskesmas Sumbang I.

Sistem memiliki tiga aktor utama, yaitu:
1. Puskesmas (Admin).
2. Posyandu (Kader).
3. Ibu/Wali.

Pengembangan ulang dilakukan menggunakan Laravel 13, PHP 8.3, dan MySQL. Fitur dari proyek sebelumnya dipertahankan, dengan penyesuaian pada sistem registrasi, pengelolaan akun, keamanan akses, dan tampilan antarmuka.

## 2. Tujuan Sistem

1. Membantu Puskesmas memantau kegiatan Posyandu.
2. Membantu Kader mengelola data Ibu/Wali dan Balita.
3. Mendukung pengelolaan kelas, sesi, kehadiran, dan penilaian.
4. Mendukung pencatatan serta pemantauan tumbuh kembang Balita.
5. Menyediakan materi edukasi bagi pengguna.
6. Menyediakan laporan kegiatan dan informasi bagi Ibu/Wali.
7. Menerapkan pembatasan akses berdasarkan peran dan wilayah Posyandu.

## 3. Aktor dan Hak Akses

### 3.1 Puskesmas (Admin)

Admin memiliki kewenangan pengelolaan tingkat Puskesmas, meliputi:
- Melihat dashboard dan ringkasan kegiatan.
- Memantau data Posyandu.
- Mengelola data Posyandu.
- Mengelola kelas dan sesi kelas.
- Mengelola materi edukasi.
- Mengatur distribusi materi.
- Memantau hasil pre-test dan post-test.
- Memantau tumbuh kembang Balita.
- Melihat laporan program.
- Membuat dan mengelola akun Posyandu.
- Mengatur hak akses akun sesuai kebutuhan sistem.

### 3.2 Posyandu (Kader)

Kader hanya dapat mengakses data dalam lingkup Posyandu yang menjadi tanggung jawabnya.

Fitur Kader:
- Melihat dashboard Posyandu.
- Mengelola informasi Posyandu.
- Melihat dan mengelola kelas.
- Mengelola data Ibu/Wali.
- Mengelola data Balita.
- Membuat akun Ibu/Wali.
- Mengelola kehadiran peserta.
- Menginput nilai pre-test dan post-test.
- Menginput data tumbuh kembang.
- Mengakses materi edukasi.
- Membuat dan melihat laporan kelas.
- Mengelola profil Kader.

Kader tidak boleh melihat atau mengubah data milik Posyandu lain.

### 3.3 Ibu/Wali

Ibu/Wali merupakan pengguna yang memperoleh akun dari Kader Posyandu.

Fitur Ibu/Wali:
- Melihat beranda.
- Melihat nilai tes.
- Mengakses materi edukasi.
- Melihat informasi kesehatan anak.
- Melihat jadwal kelas.
- Melihat pengumuman.
- Mengelola profil sendiri.

Ibu/Wali hanya dapat melihat data profil dan Balita yang terhubung dengan akunnya.

## 4. Ketentuan Registrasi dan Pengelolaan Akun

### 4.1 Penghapusan Registrasi Mandiri

- Tidak tersedia halaman registrasi publik.
- Tidak tersedia tombol Sign Up atau daftar akun pada halaman login.
- Pengguna tidak dapat membuat akun sendiri melalui halaman publik.
- Seluruh akun dibuat oleh aktor yang memiliki kewenangan.

### 4.2 Alur Pembuatan Akun

Pembuatan akun menggunakan alur bertingkat:

1. Admin Puskesmas membuat akun Posyandu.
2. Admin menentukan identitas akun dan Posyandu yang terkait.
3. Kader Posyandu login menggunakan akun yang diberikan Admin.
4. Kader membuat data Ibu/Wali sekaligus akun pengguna Ibu/Wali.
5. Kader memberikan username/email dan kata sandi sementara kepada Ibu/Wali.
6. Ibu/Wali login menggunakan kredensial tersebut.
7. Pada login pertama, sistem mewajibkan Ibu/Wali mengganti kata sandi sementara.
8. Setelah kata sandi berhasil diganti, pengguna dapat mengakses fitur sesuai hak aksesnya.

### 4.3 Ketentuan Keamanan Akun

- Kata sandi disimpan menggunakan hashing Laravel.
- Kata sandi asli tidak disimpan dalam database.
- Kata sandi sementara hanya ditampilkan ketika proses pembuatan akun berlangsung.
- Sistem menggunakan penanda `must_change_password` untuk mengetahui apakah pengguna wajib mengganti kata sandi.
- Pengguna wajib mengganti kata sandi pada login pertama.
- Akun yang tidak aktif atau dinonaktifkan tidak dapat login.
- Relasi akun Ibu/Wali dengan data profil harus menggunakan hubungan database yang jelas, bukan hanya mencocokkan email.
- Akun Ibu/Wali harus terhubung dengan data Ibu/Wali dan Balita yang benar.

## 5. Pembatasan Akses Data

### 5.1 Lingkup Posyandu

Setiap akun Kader terhubung dengan satu Posyandu.

Sistem wajib memastikan:
- Kader hanya dapat melihat data Posyandu miliknya.
- Kader hanya dapat mengelola Ibu/Wali pada Posyandu miliknya.
- Kader hanya dapat mengelola Balita yang berada dalam lingkup Posyandu tersebut.
- Kader tidak dapat mengubah ID Posyandu melalui manipulasi URL atau request.
- Validasi kepemilikan dilakukan di sisi server.

### 5.2 Lingkup Ibu/Wali

Sistem wajib memastikan:
- Akun Ibu/Wali terhubung dengan satu profil Ibu/Wali yang benar.
- Ibu/Wali hanya dapat melihat data Balita yang menjadi tanggung jawabnya.
- Ibu/Wali tidak dapat mengakses profil pengguna lain dengan mengganti ID pada URL.
- Pemeriksaan kepemilikan dilakukan pada setiap permintaan data.

## 6. Modul dan Fitur Sistem

### 6.1 Dashboard
- Dashboard Admin Puskesmas.
- Dashboard Posyandu/Kader.
- Dashboard Ibu/Wali.

### 6.2 Manajemen Posyandu
- Pengelolaan data Posyandu.
- Monitoring Posyandu.
- Informasi Posyandu.

### 6.3 Manajemen Kelas
- Pengelolaan kelas.
- Pengelompokan usia.
- Pengelolaan sesi/pertemuan kelas.
- Pengaturan jadwal dan status sesi.

### 6.4 Data Ibu/Wali dan Balita
- Pengelolaan data Ibu/Wali.
- Pembuatan akun Ibu/Wali.
- Pengelolaan biodata Balita.
- Hubungan data Ibu/Wali dengan Balita.
- Penempatan Balita ke kelas yang sesuai.

### 6.5 Kehadiran
- Pencatatan kehadiran peserta pada sesi kelas.
- Status hadir, sakit, izin, dan tidak hadir.
- Catatan kehadiran.

### 6.6 Pre-test dan Post-test
- Penginputan nilai pre-test.
- Penginputan nilai post-test.
- Penyimpanan hasil tes.
- Pemantauan hasil tes oleh Admin.
- Akses nilai oleh Ibu/Wali sesuai keterkaitan akun.

### 6.7 Materi Edukasi
- Pengelolaan materi.
- Kategori dan kelompok usia materi.
- Materi artikel, PDF, video, gambar, dan dokumen.
- Distribusi materi ke kelas.
- Akses materi oleh Ibu/Wali.

### 6.8 Tumbuh Kembang
- Pencatatan pengukuran Balita.
- Pencatatan berat badan.
- Pencatatan tinggi/panjang badan.
- Pencatatan lingkar kepala.
- Pencatatan umur dalam bulan.
- Informasi status risiko dan catatan pengukuran.
- Pemantauan data oleh Admin dan Ibu/Wali sesuai hak akses.

### 6.9 Jadwal dan Pengumuman
- Informasi jadwal kelas bagi Ibu/Wali.
- Pengumuman kegiatan.
- Pengumuman yang dapat dikaitkan dengan kelas.

### 6.10 Laporan
- Laporan kegiatan kelas.
- Rekapitulasi kehadiran.
- Rekapitulasi hasil tes.
- Rekapitulasi pengukuran dan risiko.
- Laporan program untuk Admin Puskesmas.

### 6.11 Profil
- Pengelolaan profil pengguna sesuai peran.
- Pembaruan informasi akun yang diizinkan.

## 7. Validasi Biodata Balita dan Umpan Balik

Sistem harus memberikan umpan balik yang jelas ketika data Balita tidak sesuai ketentuan.

Validasi yang diterapkan mencakup:
- Nama Balita wajib diisi.
- NIK, jika diisi, harus memiliki 16 digit dan tidak boleh duplikat.
- Jenis kelamin harus dipilih.
- Tanggal lahir tidak boleh melebihi tanggal hari ini.
- Berat lahir harus berada pada rentang 0,5 sampai 6 kg.
- Panjang lahir harus berada pada rentang 30 sampai 60 cm.
- Ibu/Wali harus berasal dari Posyandu yang sama dengan Kader.
- Kelas harus aktif, berasal dari Posyandu yang sama, dan sesuai kelompok usia.
- Kapasitas kelas tidak boleh terlampaui.
- Kelompok usia Balita mengikuti ketentuan pengelompokan pada sistem.
- Balita yang berusia lebih dari 60 bulan tidak dapat dimasukkan ke kelompok kelas yang tersedia.

Bentuk umpan balik:
1. Pesan kesalahan ditampilkan pada bagian atas formulir jika terdapat kesalahan.
2. Kolom yang tidak valid diberi penanda visual.
3. Pesan kesalahan ditampilkan di dekat kolom terkait.
4. Nilai input yang sudah benar tetap dipertahankan ketika validasi gagal.
5. Pesan keberhasilan ditampilkan ketika data berhasil disimpan.

Validasi sisi server tetap menjadi pemeriksaan utama. Validasi sisi tampilan hanya membantu pengguna menghindari kesalahan sebelum data dikirim.

## 8. Konsep Tampilan dan Warna

Tampilan sistem mempertahankan karakter dan struktur aplikasi sebelumnya, tetapi identitas visual setiap aktor dibuat lebih mudah dibedakan.

Arah desain:
- Menggunakan palet hijau dan biru.
- Menggunakan kombinasi gradasi yang menarik dan tetap nyaman dibaca.
- Memiliki warna utama yang berbeda untuk Admin, Posyandu/Kader, dan Ibu/Wali.
- Menjaga konsistensi komponen, navigasi, formulir, tabel, kartu, dan notifikasi.
- Memastikan kontras teks dan latar belakang tetap terbaca.
- Tampilan responsif untuk desktop dan perangkat seluler.

Warna final ditentukan pada tahap implementasi antarmuka.

## 9. Keamanan dan Kualitas Sistem

- Autentikasi wajib sebelum mengakses halaman internal.
- Otorisasi berdasarkan peran pengguna.
- Pembatasan data berdasarkan Posyandu dan kepemilikan profil.
- Validasi input pada sisi server.
- Proteksi terhadap akses langsung melalui URL.
- Penggunaan CSRF protection dari Laravel.
- Penggunaan password hashing.
- Pesan kesalahan tidak boleh membocorkan informasi sensitif.
- Relasi database menggunakan foreign key yang sesuai.
- Penghapusan dan perubahan data harus mempertimbangkan keterkaitan data lain.

## 10. Teknologi

- Backend: Laravel 13.
- Bahasa pemrograman: PHP 8.3.
- Database: MySQL.
- Frontend: Blade, CSS, JavaScript, dan teknologi frontend yang digunakan Laravel.
- Version control: Git dan GitHub.
- Lingkungan pengembangan: Windows.

## 11. Ketentuan Pengembangan

1. Seluruh fitur dari proyek ZIP menjadi acuan utama.
2. Perubahan yang disepakati harus diterapkan tanpa menghilangkan fitur lama yang tidak diminta untuk dihapus.
3. Registrasi mandiri dihapus.
4. Pembuatan akun mengikuti alur Admin ke Posyandu dan Posyandu ke Ibu/Wali.
5. Setiap fitur dikembangkan pada branch Git tersendiri.
6. Setiap branch diuji sebelum digabungkan ke branch main.
7. Perubahan harus memiliki commit message yang jelas.
8. Branch fitur didorong ke GitHub dan digabungkan setelah pemeriksaan.
9. Pengujian dilakukan terhadap fungsi, validasi, hak akses, dan keamanan data.

## 12. Batasan Acuan

Dokumen ini menggunakan fitur yang terdapat pada proyek ZIP sebagai dasar pengembangan. Fitur baru di luar cakupan tersebut tidak dianggap sebagai fitur bawaan proyek dan harus disepakati terlebih dahulu sebelum ditambahkan.
