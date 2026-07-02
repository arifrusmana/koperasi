# Catatan Sintaks Dasar SQL (MySQL)

Dokumen ini berisi daftar dan penjelasan mengenai perintah-perintah dasar SQL (Structured Query Language) yang paling sering digunakan dalam pengelolaan database MySQL, meliputi operasi pencarian (Query/SELECT), penambahan data (INSERT), dan perubahan data (UPDATE).

---

## 1. SELECT (Membaca/Menampilkan Data)
Perintah `SELECT` digunakan untuk mengambil atau membaca data dari satu atau beberapa tabel di dalam database.

### Sintaks Dasar
```sql
SELECT kolom1, kolom2, ...
FROM nama_tabel
WHERE kondisi;
```

### Contoh Penggunaan

*   **Mengambil semua kolom dari sebuah tabel:**
    ```sql
    SELECT * FROM tbl_anggota;
    ```
    *Penjelasan: Tanda asterisk (`*`) berarti "semua kolom". Perintah ini akan menampilkan seluruh isi data dari tabel `tbl_anggota`.*

*   **Mengambil kolom tertentu saja:**
    ```sql
    SELECT nama, alamat, notelp FROM tbl_anggota;
    ```
    *Penjelasan: Hanya akan menampilkan kolom nama, alamat, dan nomor telepon dari tabel `tbl_anggota`.*

*   **Mengambil data dengan kondisi tertentu (WHERE):**
    ```sql
    SELECT * FROM tbl_anggota WHERE jk = 'L';
    ```
    *Penjelasan: Akan menampilkan data anggota yang berjenis kelamin Laki-laki (`jk = 'L'`).*

*   **Mengurutkan hasil pencarian (ORDER BY):**
    ```sql
    SELECT * FROM tbl_anggota ORDER BY nama ASC;
    ```
    *Penjelasan: Menampilkan data anggota dan mengurutkannya berdasarkan abjad nama dari A ke Z (`ASC` = Ascending). Gunakan `DESC` untuk Z ke A.*

---

## 2. INSERT (Menambahkan Data Baru)
Perintah `INSERT INTO` digunakan untuk memasukkan baris data (record) baru ke dalam sebuah tabel.

### Sintaks Dasar
```sql
INSERT INTO nama_tabel (kolom1, kolom2, kolom3, ...)
VALUES (nilai1, nilai2, nilai3, ...);
```

### Contoh Penggunaan

*   **Menambahkan satu baris data secara spesifik:**
    ```sql
    INSERT INTO tbl_user (u_name, pass_word, aktif, level) 
    VALUES ('budi', 'hashpassword123', 'Y', 'operator');
    ```
    *Penjelasan: Menambahkan user baru bernama 'budi' dengan level 'operator' ke dalam tabel `tbl_user`.*

*   **Menambahkan data tanpa menyebutkan nama kolom (kurang disarankan):**
    Jika Anda mengisi nilai untuk *semua* kolom sesuai urutan struktur tabel, Anda bisa mengabaikan nama kolom.
    ```sql
    INSERT INTO tbl_user 
    VALUES (NULL, 'budi', 'hashpassword123', 'Y', 'operator');
    ```
    *Penjelasan: Mengasumsikan kolom pertama adalah ID (Auto Increment), maka diisi `NULL` agar terisi otomatis.*

---

## 3. UPDATE (Mengubah Data)
Perintah `UPDATE` digunakan untuk memodifikasi atau memperbarui data yang sudah ada di dalam tabel.

> [!WARNING]
> **Sangat Penting:** Selalu gunakan klausa `WHERE` saat menjalankan perintah `UPDATE`. Jika Anda lupa menggunakan `WHERE`, maka **SELURUH BARIS** dalam tabel tersebut akan berubah!

### Sintaks Dasar
```sql
UPDATE nama_tabel
SET kolom1 = nilai_baru1, kolom2 = nilai_baru2, ...
WHERE kondisi;
```

### Contoh Penggunaan

*   **Memperbarui satu kolom data:**
    ```sql
    UPDATE tbl_anggota 
    SET notelp = '081234567890' 
    WHERE id = 5;
    ```
    *Penjelasan: Mengubah data nomor telepon menjadi '081234567890' hanya untuk anggota yang memiliki ID = 5.*

*   **Memperbarui beberapa kolom sekaligus:**
    ```sql
    UPDATE tbl_user 
    SET pass_word = 'passwordbaru', aktif = 'N' 
    WHERE u_name = 'budi';
    ```
    *Penjelasan: Mengubah password dan menonaktifkan akun (aktif = 'N') untuk user yang memiliki username 'budi'.*

---

## 4. DELETE (Menghapus Data) - *Bonus*
Perintah `DELETE` digunakan untuk menghapus baris data dari dalam tabel.

> [!WARNING]
> Sama seperti `UPDATE`, selalu gunakan `WHERE` saat melakukan `DELETE`. Tanpa `WHERE`, semua data di tabel akan terhapus secara permanen.

### Sintaks Dasar
```sql
DELETE FROM nama_tabel WHERE kondisi;
```

### Contoh Penggunaan

*   **Menghapus data tertentu:**
    ```sql
    DELETE FROM tbl_anggota WHERE id = 10;
    ```
    *Penjelasan: Menghapus data anggota secara permanen yang memiliki ID = 10.*

---

## 5. Implementasi Query di Source Code (CodeIgniter 4)

Karena project aplikasi Koperasi ini dibangun menggunakan framework **CodeIgniter 4**, penulisan perintah SQL di dalam kode PHP-nya (terutama di folder `app/Models/`) tidak ditulis secara mentah (Raw SQL), melainkan menggunakan fitur **Query Builder Class**. Berikut adalah daftar perintah SQL yang dipakai di source code project ini:

### A. SELECT (Query Builder & Raw Query)
Di dalam model seperti `PinjamanModel.php` atau `MemberModel.php`, pengambilan data dilakukan dengan dua cara:

*   **Menggunakan Query Builder:**
    ```php
    // Setara dengan: SELECT * FROM tbl_anggota WHERE aktif = 'Y'
    $builder = $this->db->table('tbl_anggota');
    $builder->where('aktif', 'Y');
    $count = $builder->countAllResults();
    ```
    *Penjelasan: `table('tbl_anggota')` mendefinisikan tabel. `where('aktif', 'Y')` berfungsi sebagai kondisi (SELECT ... WHERE). `countAllResults()` untuk menghitung total baris yang cocok.*

*   **Menggunakan Raw Query (SQL Mentah):**
    ```php
    $sql_tampil = "SELECT * FROM v_hitung_pinjaman WHERE anggota_id = $id";
    $query = $this->db->query($sql_tampil);
    ```
    *Penjelasan: Cara ini dipakai jika query terlalu kompleks (misalnya view atau JOIN yang rumit). `$this->db->query()` akan langsung mengeksekusi sintaks SQL mentah.*

### B. INSERT (Penambahan Data)
Penambahan data tabel dilakukan dengan mengirimkan array asosiatif (Key sebagai nama kolom, Value sebagai isinya).

```php
// Terdapat pada AngsuranModel.php & PinjamanModel.php
$data = [
    'nama' => 'Budi',
    'identitas' => 'budi123'
];
// Setara dengan: INSERT INTO tbl_pinjaman_h (nama, identitas) VALUES ('Budi', 'budi123')
$this->db->table('tbl_pinjaman_h')->insert($data);
```
*Penjelasan: Fungsi `insert($data)` otomatis akan menyusun query INSERT INTO berdasarkan kunci dan nilai dari array `$data`.*

### C. UPDATE (Perubahan Data)
Untuk memperbarui data, kita harus mengkombinasikan method `where()` dan `update()`.

```php
// Terdapat pada PinjamanModel.php
$simpan_arr = [
    'lunas' => 'Lunas'
];
// Setara dengan: UPDATE tbl_pengajuan SET lunas = 'Lunas' WHERE id = $id
$this->db->table('tbl_pengajuan')->where('id', $id)->update($simpan_arr);
```
*Penjelasan: Method `where('id', $id)` berfungsi menyeleksi baris mana yang diubah. Jika `where` tidak dipanggil, maka fungsi `update()` berisiko merubah seluruh tabel. Method `update($simpan_arr)` melakukan eksekusinya.*

### D. DELETE (Penghapusan Data)
Sama seperti `update()`, fungsi `delete()` juga wajib diawali dengan penentuan baris melalui `where()`.

```php
// Terdapat pada PinjamanModel.php & UserModel.php
// Setara dengan: DELETE FROM tbl_pengajuan WHERE id = $id
$this->db->table('tbl_pengajuan')->where('id', $id)->delete();
```
*Penjelasan: Fungsi `delete()` akan langsung menghapus baris tabel yang memiliki ID sesuai variabel `$id` secara aman.*
