# MASAKin

MASAKin adalah buku resep keluarga berbasis web untuk menyimpan resep, bahan, langkah memasak, dan kategori dalam satu tempat.

## Fitur

- Tambah, lihat, ubah, dan hapus kategori serta resep.
- Kelola bahan dengan nama, jumlah, dan satuan; tambah, ubah, hapus, dan urutkan langkah memasak.
- Cari resep berdasarkan nama, kategori, atau bahan.
- Tandai resep sebagai favorit dan lihat rekap resep per kategori maupun daftar favorit.
- Buat daftar belanja dari bahan resep yang dipilih.

## Menjalankan aplikasi

Buka `index.html` atau sajikan folder proyek ini menggunakan web server. Halaman awal langsung membuka dashboard; aplikasi tidak memakai login. Untuk versi database di branch `feature/mysql-php-backend`, ikuti [panduan backend](backend/README.md). Tidak diperlukan proses build. Bootstrap 5.3.8 dimuat dari CDN, jadi koneksi internet diperlukan untuk styling dan komponen Bootstrap.

Contoh resep akan dimuat pada penggunaan pertama. Versi awal menyimpan resep, kategori, profil, dan daftar belanja di `localStorage` browser. Branch `feature/mysql-php-backend` menambahkan versi PHP/MySQL; lihat [panduan backend](backend/README.md) untuk menjalankannya dengan XAMPP.

## Catatan keamanan

Aplikasi tidak menggunakan akun atau login. Versi database lokal belum memiliki autentikasi API, jadi hanya cocok untuk pengembangan lokal. Jangan menyimpan informasi sensitif di aplikasi. Nilai yang ditampilkan sebagai teks pada halaman di-escape untuk mencegah input pengguna diperlakukan sebagai markup HTML.

Pratinjau: [MASAKin](https://delviannn.github.io/MASAKin-FE/)
