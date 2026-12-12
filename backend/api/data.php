<?php
// API sederhana untuk membaca dan menyimpan data MASAKin.

header('Content-Type: application/json; charset=utf-8');

// Kirim jawaban dalam bentuk JSON.
function kirimJawaban($kode, $data)
{
    http_response_code($kode);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

// Buka koneksi ke database MySQL.
$fileKonfigurasi = dirname(__DIR__) . '/config.php';

if (!file_exists($fileKonfigurasi)) {
    kirimJawaban(500, ['kesalahan' => 'File config.php belum dibuat.']);
}

$pengaturan = require $fileKonfigurasi;
$hostDatabase = $pengaturan['alamat'] ?? $pengaturan['host'];
$portDatabase = $pengaturan['port'];
$namaDatabase = $pengaturan['nama_database'] ?? $pengaturan['database'];
$namaPengguna = $pengaturan['nama_pengguna'] ?? $pengaturan['username'];
$kataSandi = $pengaturan['kata_sandi'] ?? $pengaturan['password'];
$alamatDatabase = 'mysql:host=' . $hostDatabase .
    ';port=' . $portDatabase .
    ';dbname=' . $namaDatabase .
    ';charset=utf8mb4';

try {
    $koneksi = new PDO(
        $alamatDatabase,
        $namaPengguna,
        $kataSandi
    );
    $koneksi->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $koneksi->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $kesalahan) {
    kirimJawaban(500, ['kesalahan' => 'Tidak bisa terhubung ke database.']);
}

// GET dipakai untuk mengambil data dari database.
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $daftarKategori = $koneksi->query(
            'SELECT nama FROM kategori ORDER BY id'
        )->fetchAll(PDO::FETCH_COLUMN);

        $daftarResep = $koneksi->query(
            'SELECT resep.id, kategori.nama AS kategori, resep.nama,
                    resep.deskripsi, resep.foto, resep.porsi,
                    resep.waktu_masak AS waktu, resep.favorit
             FROM resep
             LEFT JOIN kategori ON resep.kategori_id = kategori.id
             ORDER BY resep.id DESC'
        )->fetchAll();

        foreach ($daftarResep as $nomor => $dataResep) {
            $daftarResep[$nomor]['id'] = (int) $dataResep['id'];
            $daftarResep[$nomor]['porsi'] = (int) $dataResep['porsi'];
            $daftarResep[$nomor]['waktu'] = (int) $dataResep['waktu'];
            $daftarResep[$nomor]['favorit'] = (bool) $dataResep['favorit'];
            $daftarResep[$nomor]['foto'] = $dataResep['foto'] ?? '';

            $perintahBahan = $koneksi->prepare(
                'SELECT bahan FROM bahan_resep WHERE id_resep = ? ORDER BY urutan'
            );
            $perintahBahan->execute([$dataResep['id']]);
            $daftarBahan = $perintahBahan->fetchAll(PDO::FETCH_COLUMN);

            foreach ($daftarBahan as $nomorBahan => $dataBahan) {
                $daftarBahan[$nomorBahan] = json_decode($dataBahan, true);

                if (is_array($daftarBahan[$nomorBahan])) {
                    $bahanLama = $daftarBahan[$nomorBahan];
                    $daftarBahan[$nomorBahan] = [
                        'nama' => $bahanLama['nama'] ?? $bahanLama['name'] ?? $bahanLama['ingredient'] ?? '',
                        'jumlah' => $bahanLama['jumlah'] ?? $bahanLama['quantity'] ?? $bahanLama['amount'] ?? '',
                        'satuan' => $bahanLama['satuan'] ?? $bahanLama['unit'] ?? ''
                    ];
                }
            }
            $daftarResep[$nomor]['bahan'] = $daftarBahan;

            $perintahLangkah = $koneksi->prepare(
                'SELECT instruksi FROM langkah_resep WHERE id_resep = ? ORDER BY urutan'
            );
            $perintahLangkah->execute([$dataResep['id']]);
            $daftarResep[$nomor]['langkah'] = $perintahLangkah->fetchAll(PDO::FETCH_COLUMN);
        }

        $keadaanAplikasi = $koneksi->query(
            'SELECT nama_profil, daftar_belanja FROM keadaan_aplikasi WHERE id = 1'
        )->fetch();

        if ($keadaanAplikasi) {
            $namaProfil = $keadaanAplikasi['nama_profil'];
            $daftarBelanja = json_decode($keadaanAplikasi['daftar_belanja'], true);
            if (!is_array($daftarBelanja)) {
                $daftarBelanja = [];
            }

            foreach ($daftarBelanja as $nomor => $barangLama) {
                $daftarBelanja[$nomor] = [
                    'nama' => $barangLama['nama'] ?? $barangLama['name'] ?? '',
                    'sumber' => $barangLama['sumber'] ?? $barangLama['source'] ?? '',
                    'selesai' => (bool) ($barangLama['selesai'] ?? $barangLama['checked'] ?? false)
                ];
            }
        } else {
            $namaProfil = 'Dapur keluarga';
            $daftarBelanja = [];
        }

        kirimJawaban(200, [
            'kategori' => $daftarKategori,
            'resep' => $daftarResep,
            'namaProfil' => $namaProfil,
            'daftarBelanja' => $daftarBelanja
        ]);
    } catch (PDOException $kesalahan) {
        kirimJawaban(500, ['kesalahan' => 'Data gagal dibaca dari database.']);
    }
}

// PUT dipakai untuk menyimpan perubahan ke database.
if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
    header('Allow: GET, PUT');
    kirimJawaban(405, ['kesalahan' => 'API hanya menerima GET dan PUT.']);
}

$isiPermintaan = file_get_contents('php://input');
$dataMasuk = json_decode($isiPermintaan, true);

if (!is_array($dataMasuk)) {
    kirimJawaban(400, ['kesalahan' => 'Data yang dikirim bukan JSON yang benar.']);
}

if (!isset($dataMasuk['kategori']) || !is_array($dataMasuk['kategori']) ||
    !isset($dataMasuk['resep']) || !is_array($dataMasuk['resep'])) {
    kirimJawaban(400, ['kesalahan' => 'Data kategori dan resep harus berbentuk daftar.']);
}

// Mulai transaksi agar data tidak tersimpan setengah jalan jika terjadi error.
try {
    $koneksi->beginTransaction();

    // Data resep dihapus lalu dimasukkan kembali sesuai data dari aplikasi.
    $koneksi->exec('DELETE FROM resep');
    $koneksi->exec('DELETE FROM kategori');

    $perintahKategori = $koneksi->prepare(
        'INSERT INTO kategori (nama) VALUES (?)'
    );
    $idKategori = [];

    foreach ($dataMasuk['kategori'] as $namaKategori) {
        $perintahKategori->execute([$namaKategori]);
        $idKategori[$namaKategori] = $koneksi->lastInsertId();
    }

    foreach ($dataMasuk['resep'] as $dataResep) {
        $namaResep = $dataResep['nama'] ?? '';
        $kategoriResep = $dataResep['kategori'] ?? '';
        $deskripsiResep = $dataResep['deskripsi'] ?? '';
        $fotoResep = $dataResep['foto'] ?? '';
        $porsiResep = $dataResep['porsi'] ?? 1;
        $waktuResep = $dataResep['waktu'] ?? 1;
        $favoritResep = !empty($dataResep['favorit']);
        $bahanResep = $dataResep['bahan'] ?? [];
        $langkahResep = $dataResep['langkah'] ?? [];

        if ($namaResep === '' || !is_array($bahanResep) || !is_array($langkahResep)) {
            throw new Exception('Data salah satu resep tidak lengkap.');
        }

        $idKategoriResep = $idKategori[$kategoriResep] ?? null;
        $idResepLama = $dataResep['id'] ?? null;

        if ($idResepLama) {
            $perintahResep = $koneksi->prepare(
                'INSERT INTO resep (id, kategori_id, nama, deskripsi, foto, porsi, waktu_masak, favorit)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $perintahResep->execute([
                $idResepLama, $idKategoriResep, $namaResep, $deskripsiResep, $fotoResep,
                $porsiResep, $waktuResep, $favoritResep
            ]);
            $idResep = $idResepLama;
        } else {
            $perintahResep = $koneksi->prepare(
                'INSERT INTO resep (kategori_id, nama, deskripsi, foto, porsi, waktu_masak, favorit)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $perintahResep->execute([
                $idKategoriResep, $namaResep, $deskripsiResep, $fotoResep,
                $porsiResep, $waktuResep, $favoritResep
            ]);
            $idResep = $koneksi->lastInsertId();
        }

        foreach ($bahanResep as $nomor => $dataBahan) {
            $perintahBahan = $koneksi->prepare(
                'INSERT INTO bahan_resep (id_resep, urutan, bahan) VALUES (?, ?, ?)'
            );
            $perintahBahan->execute([
                $idResep,
                $nomor,
                json_encode($dataBahan, JSON_UNESCAPED_UNICODE)
            ]);
        }

        foreach ($langkahResep as $nomor => $isiLangkah) {
            $perintahLangkah = $koneksi->prepare(
                'INSERT INTO langkah_resep (id_resep, urutan, instruksi) VALUES (?, ?, ?)'
            );
            $perintahLangkah->execute([$idResep, $nomor, $isiLangkah]);
        }
    }

    $namaProfil = $dataMasuk['namaProfil'] ?? 'Dapur keluarga';
    $daftarBelanja = $dataMasuk['daftarBelanja'] ?? [];
    $dataBelanjaJson = json_encode($daftarBelanja, JSON_UNESCAPED_UNICODE);

    $perintahKeadaan = $koneksi->prepare(
        'INSERT INTO keadaan_aplikasi (id, nama_profil, daftar_belanja)
         VALUES (1, ?, ?)
         ON DUPLICATE KEY UPDATE nama_profil = ?, daftar_belanja = ?'
    );
    $perintahKeadaan->execute([
        $namaProfil, $dataBelanjaJson, $namaProfil, $dataBelanjaJson
    ]);

    $koneksi->commit();
    kirimJawaban(200, ['berhasil' => true]);
} catch (PDOException $kesalahan) {
    if ($koneksi->inTransaction()) {
        $koneksi->rollBack();
    }

    kirimJawaban(500, ['kesalahan' => 'Data gagal disimpan ke database.']);
} catch (Exception $kesalahan) {
    if ($koneksi->inTransaction()) {
        $koneksi->rollBack();
    }

    kirimJawaban(400, ['kesalahan' => $kesalahan->getMessage()]);
}
