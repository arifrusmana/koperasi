# Blueprint Arsitektur Aplikasi Koperasi (Detail Terperinci)

Dokumen ini menjelaskan alur, struktur, arsitektur, dan relasi data dari _source code_ aplikasi Koperasi ini secara lebih mendalam.

---

## 1. Arsitektur & Teknologi Utama
- **Backend Framework**: CodeIgniter 4 (PHP 8.3). Menggunakan pola *Model-View-Controller* (MVC).
- **Frontend / UI**: Menggunakan *template* **AdminLTE (berbasis Bootstrap 3)** untuk tata letak halaman (layout utama, sidebar, header). Sedangkan untuk komponen interaktif yang kompleks (seperti tabel data/grid, *form pop-up*, alert), aplikasi ini secara ekstensif menggunakan **jQuery EasyUI**.
- **Database**: MySQL 8.0 dengan desain skema relasional yang menangani transaksi perbankan mini (simpan pinjam).
- **Infrastruktur**: Diorkestrasi secara utuh menggunakan Docker Compose (Apache+PHP, MySQL, dan Swagger).

---

## 2. Struktur Database (Schema Overview)
Aplikasi Koperasi memiliki pondasi data (*database*) yang sangat penting, mencakup tabel-tabel utama berikut:
- **`tbl_anggota`**: Menyimpan data profil anggota koperasi.
- **`tbl_user`**: Menyimpan kredensial pengguna aplikasi (Admin, Operator, dll).
- **`tbl_trans_sp`** (Simpan Pinjam): Menyimpan seluruh arus transaksi keuangan (Simpanan, Penarikan). Memiliki kolom `dk` (Debit/Kredit).
- **`tbl_pinjaman_h` & `tbl_pinjaman_d`**: Tabel relasional induk (*Header*) dan anak (*Detail*). `_h` menyimpan data pengajuan/master pinjaman (jumlah, lama angsuran, bunga). `_d` menyimpan data histori pembayaran angsuran tiap bulannya.
- **`tbl_trans_kas`**: Mencatat perpindahan uang antar buku kas / rekening koperasi (Pemasukan, Pengeluaran, Transfer antar kas).
- **`tbl_pengajuan`**: Menyimpan status pengajuan pinjaman anggota sebelum disetujui.

---

## 3. Alur Request dan Pemrosesan (Detail Lifecycle)

Mari kita ambil satu contoh fitur: **Melihat Data Anggota**.

1. **Routing (`app/Config/Routes.php`)**:
   URL yang diakses: `GET /anggota`
   CodeIgniter akan mencocokkan URL ini dan menemukan bahwa ia harus memanggil *Controller* `Anggota` pada method `index()`. Proses ini dilindungi oleh filter `operator` yang artinya hanya Admin & Operator yang bisa mengakses URL ini.

2. **Controller (`app/Controllers/Anggota.php`)**:
   Method `index()` dipanggil. Method ini akan:
   - Menyiapkan variabel judul halaman (`$this->data['judul_utama']`).
   - Mendaftarkan *file* CSS dan JS dari jQuery EasyUI yang dibutuhkan untuk menampilkan tabel interaktif.
   - Mengirimkan variabel-variabel tersebut ke sebuah *View* kerangka (`layout_utama_v`).

3. **View (`app/Views/themes/layout_utama_v.php` & `app/Views/anggota_list_v.php`)**:
   - `layout_utama_v` akan memuat kerangka dasar AdminLTE (Menu, Sidebar, Header, Jam).
   - Di bagian tengah (konten), ia memuat `anggota_list_v.php`. Di dalam *view* ini, terdapat deklarasi tabel HTML kosong dengan tag khusus `<table id="dg" class="easyui-datagrid">`.

4. **AJAX Asinkron (jQuery EasyUI ke Backend)**:
   - Setelah halaman termuat di browser, pustaka EasyUI secara otomatis mengirimkan *HTTP POST Request* ke *endpoint* API AJAX: `POST /anggota/ajaxList`.
   - Router mengarahkannya kembali ke *Controller* `Anggota`, method `ajaxList()`.

5. **Model & Database (`app/Models/MemberModel.php`)**:
   - Method `ajaxList()` menerima parameter pencarian, nomor halaman, dan limit baris.
   - Ia memanggil `MemberModel->findAll()` atau fungsi kustom untuk menghasilkan *Query Builder* MySQL.
   - CodeIgniter mengambil data dari MySQL dan mengembalikannya ke Controller dalam format array.

6. **JSON Response**:
   - Controller mengubah array data anggota tadi menjadi string JSON: `{"total": 150, "rows": [...]}`.
   - Browser menerima JSON ini, lalu pustaka EasyUI di halaman merendernya menjadi baris-baris tabel yang rapi di layar, lengkap dengan tombol Edit dan Hapus.

---

## 4. Sistem Keamanan & Autentikasi (Filter Detail)

Autentikasi di aplikasi ini bergantung pada **PHP Session Cookies** (`ci_session`), bukan token JWT. 
Di dalam `app/Config/Routes.php`, grup rute didefinisikan dengan atribut `['filter' => '...']`. Filter-filter ini sendiri kodenya berlokasi di `app/Filters/`:
- **Auth Filter** (`app/Filters/Auth.php`): Mengecek apakah session variabel `login == true`. Jika tidak ada, semua akses akan diblokir dan di-*redirect* ke halaman `/login`.
- **Level Filter** (`admin`, `operator`, `opp`): Pengecekan lebih lanjut yang melihat nilai `session()->get('level')`. Jika seorang *Operator* mencoba mengakses URL fitur *Setting Bunga* (yang dilindungi filter `admin`), maka akan di-*redirect* ke halaman "Akses Ditolak".

## 5. Pelaporan dan Ekspor (PDF/Excel)
- **Pelaporan (Laporan)**: Semua yang berawalan `Lap` pada Controller (misal `LapSimpanan.php`) adalah modul cetak laporan. 
- Aplikasi mengintegrasikan pustaka pihak ketiga melalui Composer untuk menghasilkan format cetak:
  - **TCPDF** (`tecnickcom/tcpdf`): Digunakan di berbagai _controller_ cetak (seperti `CetakPinjaman.php`) untuk menggambar ulang tabel data (HTML) menjadi dokumen PDF resmi yang bisa diunduh/dicetak.
  - **PhpSpreadsheet** (`phpoffice/phpspreadsheet`): Digunakan untuk melakukan fitur *Import* (misalnya _Import Data Anggota_) dan *Export* data tabel ke dalam file `.xlsx` / Excel.

---
Dengan pemahaman *blueprint* ini, setiap kali Anda menemukan fitur baru yang ingin dibuat, Anda sudah mengetahui polanya: tambahkan *Route* -> buat *Controller* (termasuk *endpoint* JSON AJAX jika dibutuhkan) -> siapkan *Model* untuk koneksi database -> desain antarmukanya di folder *Views* menggunakan komponen bawaan AdminLTE dan EasyUI.
