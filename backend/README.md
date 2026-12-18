# Backend database MASAKin

Backend ini memakai MySQL/MariaDB melalui PDO. phpMyAdmin digunakan untuk mengimpor skema dan melihat isi database; aplikasi berbicara ke database melalui PHP API.

## Menyiapkan di XAMPP

1. Salin seluruh folder proyek ke `C:\xampp\htdocs\MASAKin-FE` (bukan folder `backend` saja).
2. Jalankan **Apache** dan **MySQL** dari XAMPP Control Panel.
3. Jika ini instalasi baru, impor `backend/database.sql` melalui phpMyAdmin. Jika database lama sudah berisi data, jangan impor skema baru. Cadangkan database, lalu jalankan migrasi bahasa Indonesia satu kali dari PowerShell:

   ```powershell
   & "C:\xampp\mysql\bin\mysql.exe" -u root -e "source C:/xampp/htdocs/MASAKin-FE/backend/migrasi_ke_bahasa_indonesia.sql"
   ```

   Jika MySQL memakai kata sandi, tambahkan `-p` setelah `-u root`.
   Untuk database lama, setelah migrasi bahasa Indonesia selesai, jalankan migrasi foto satu kali:

   ```powershell
   & "C:\xampp\mysql\bin\mysql.exe" -u root -e "source C:/xampp/htdocs/MASAKin-FE/backend/migrasi_foto_resep.sql"
   ```

   Jika MySQL memakai kata sandi, tambahkan `-p` setelah `-u root`. Jangan jalankan migrasi foto pada database baru yang telah dibuat dari `database.sql`.

4. Salin `backend/config.example.php` menjadi `backend/config.php`, lalu sesuaikan host, nama database, username, dan password MySQL lokal.
5. Pastikan ekstensi `pdo_mysql` aktif di PHP XAMPP.
6. Buka `http://localhost/MASAKin-FE/backend/api/data.php`. Hasil awal berupa JSON kategori, resep, profil, dan daftar belanja.
7. Buka `http://localhost/MASAKin-FE/app/index.html` untuk menjalankan aplikasi. Halaman aplikasi harus dibuka lewat Apache, bukan dengan membuka berkas HTML langsung.

API menyediakan `GET` untuk membaca dan `PUT` untuk menyimpan data kategori, resep, profil, dan daftar belanja dalam satu transaksi. Nama field API, tabel dan kolom MySQL, serta variabel API PHP dan penghubung database menggunakan bahasa Indonesia. Frontend menerjemahkan data ke format internalnya saat membaca dan menulis API.

```js
fetch("/MASAKin-FE/backend/api/data.php", {
  method: "PUT",
  headers: { "Content-Type": "application/json" },
  body: JSON.stringify({
    kategori: ["Masakan Utama"],
    resep: [],
    namaProfil: "Dapur keluarga",
    daftarBelanja: [],
  }),
});
```

Jangan unggah `config.php` yang berisi kredensial database ke Git. Endpoint PUT belum memiliki autentikasi, jadi gunakan hanya untuk pengembangan lokal.
