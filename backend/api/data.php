<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

function jawab(int $status, array $isi): never
{
    http_response_code($status);
    echo json_encode($isi, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function koneksiDatabase(): PDO
{
    $jalurKonfigurasi = dirname(__DIR__) . '/config.php';
    if (!is_file($jalurKonfigurasi)) {
        jawab(500, ['kesalahan' => 'Konfigurasi database belum dibuat. Salin config.example.php menjadi config.php.']);
    }
    $pengaturan = require $jalurKonfigurasi;
    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $pengaturan['host'], $pengaturan['port'], $pengaturan['database']);
    return new PDO($dsn, $pengaturan['username'], $pengaturan['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}

function bacaData(PDO $koneksi): array
{
    $kategori = $koneksi->query('SELECT nama FROM kategori ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);
    $resep = $koneksi->query(
        'SELECT r.id, k.nama AS kategori, r.nama AS nama, r.deskripsi AS deskripsi,
                r.porsi AS porsi, r.waktu_masak AS waktu, r.favorit AS favorit
         FROM resep r LEFT JOIN kategori k ON k.id = r.kategori_id ORDER BY r.id DESC'
    )->fetchAll();
    $pernyataanBahan = $koneksi->prepare('SELECT bahan FROM bahan_resep WHERE id_resep = ? ORDER BY urutan');
    $pernyataanLangkah = $koneksi->prepare('SELECT instruksi FROM langkah_resep WHERE id_resep = ? ORDER BY urutan');

    foreach ($resep as &$dataResep) {
        $dataResep['id'] = (int) $dataResep['id'];
        $dataResep['porsi'] = (int) $dataResep['porsi'];
        $dataResep['waktu'] = (int) $dataResep['waktu'];
        $dataResep['favorit'] = (bool) $dataResep['favorit'];
        $pernyataanBahan->execute([$dataResep['id']]);
        $dataResep['bahan'] = array_map(
            static function (array $baris): mixed {
                $isiBahan = json_decode($baris['bahan'], true);
                if (!is_array($isiBahan)) return $isiBahan;
                return [
                    'nama' => $isiBahan['nama'] ?? $isiBahan['name'] ?? $isiBahan['ingredient'] ?? '',
                    'jumlah' => $isiBahan['jumlah'] ?? $isiBahan['quantity'] ?? $isiBahan['amount'] ?? '',
                    'satuan' => $isiBahan['satuan'] ?? $isiBahan['unit'] ?? '',
                ];
            },
            $pernyataanBahan->fetchAll()
        );
        $pernyataanLangkah->execute([$dataResep['id']]);
        $dataResep['langkah'] = $pernyataanLangkah->fetchAll(PDO::FETCH_COLUMN);
    }
    unset($dataResep);

    $keadaan = $koneksi->query('SELECT nama_profil, daftar_belanja FROM keadaan_aplikasi WHERE id = 1')->fetch();
    return [
        'kategori' => $kategori,
        'resep' => $resep,
        'namaProfil' => $keadaan['nama_profil'] ?? 'Dapur keluarga',
        'daftarBelanja' => array_map(static function (array $barang): array {
            return [
                'nama' => $barang['nama'] ?? $barang['name'] ?? '',
                'sumber' => $barang['sumber'] ?? $barang['source'] ?? '',
                'selesai' => (bool) ($barang['selesai'] ?? $barang['checked'] ?? false),
            ];
        }, isset($keadaan['daftar_belanja']) ? (json_decode($keadaan['daftar_belanja'], true) ?: []) : []),
    ];
}

try {
    $koneksi = koneksiDatabase();
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        jawab(200, bacaData($koneksi));
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
        header('Allow: GET, PUT');
        jawab(405, ['kesalahan' => 'Metode tidak didukung.']);
    }

    $dataMasuk = json_decode(file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($dataMasuk) || !is_array($dataMasuk['kategori'] ?? null) || !is_array($dataMasuk['resep'] ?? null)) {
        jawab(422, ['kesalahan' => 'Data harus berisi kategori dan resep dalam bentuk array.']);
    }
    if (count($dataMasuk['kategori']) > 100 || count($dataMasuk['resep']) > 1000) {
        jawab(422, ['kesalahan' => 'Jumlah kategori atau resep melebihi batas.']);
    }
    foreach ($dataMasuk['kategori'] as $namaKategori) {
        if (!is_string($namaKategori) || trim($namaKategori) === '' || mb_strlen($namaKategori) > 40) {
            jawab(422, ['kesalahan' => 'Nama kategori harus berisi 1 sampai 40 karakter.']);
        }
    }
    foreach ($dataMasuk['resep'] as $dataResep) {
        if (!is_array($dataResep) || !is_string($dataResep['nama'] ?? null) || trim($dataResep['nama']) === '' ||
            !is_array($dataResep['bahan'] ?? null) || !is_array($dataResep['langkah'] ?? null)) {
            jawab(422, ['kesalahan' => 'Setiap resep harus memiliki nama, bahan, dan langkah yang valid.']);
        }
        if (mb_strlen($dataResep['nama']) > 160 || count($dataResep['bahan']) > 200 || count($dataResep['langkah']) > 200) {
            jawab(422, ['kesalahan' => 'Ukuran resep melebihi batas.']);
        }
    }
    $namaProfil = $dataMasuk['namaProfil'] ?? 'Dapur keluarga';
    $daftarBelanja = $dataMasuk['daftarBelanja'] ?? [];
    if (!is_string($namaProfil) || mb_strlen($namaProfil) > 50 || !is_array($daftarBelanja) || count($daftarBelanja) > 500) {
        jawab(422, ['kesalahan' => 'Profil atau daftar belanja tidak valid.']);
    }
    foreach ($daftarBelanja as $barang) {
        if (!is_array($barang) || !is_string($barang['nama'] ?? null) || trim($barang['nama']) === '' ||
            mb_strlen($barang['nama']) > 255 || !is_bool($barang['selesai'] ?? null)) {
            jawab(422, ['kesalahan' => 'Setiap barang belanja harus memiliki nama dan status selesai yang valid.']);
        }
    }

    $koneksi->beginTransaction();
    $koneksi->exec('DELETE FROM resep');
    $koneksi->exec('DELETE FROM kategori');
    $simpanKategori = $koneksi->prepare('INSERT INTO kategori (nama) VALUES (?)');
    $idKategori = [];
    foreach (array_unique(array_map('trim', $dataMasuk['kategori'])) as $namaKategori) {
        $simpanKategori->execute([$namaKategori]);
        $idKategori[$namaKategori] = (int) $koneksi->lastInsertId();
    }

    $simpanResepDenganId = $koneksi->prepare('INSERT INTO resep (id, kategori_id, nama, deskripsi, porsi, waktu_masak, favorit) VALUES (?, ?, ?, ?, ?, ?, ?)');
    $simpanResepBaru = $koneksi->prepare('INSERT INTO resep (kategori_id, nama, deskripsi, porsi, waktu_masak, favorit) VALUES (?, ?, ?, ?, ?, ?)');
    $simpanBahan = $koneksi->prepare('INSERT INTO bahan_resep (id_resep, urutan, bahan) VALUES (?, ?, ?)');
    $simpanLangkah = $koneksi->prepare('INSERT INTO langkah_resep (id_resep, urutan, instruksi) VALUES (?, ?, ?)');

    foreach ($dataMasuk['resep'] as $dataResep) {
        $nilaiResep = [
            $idKategori[$dataResep['kategori'] ?? ''] ?? null,
            trim($dataResep['nama']),
            (string) ($dataResep['deskripsi'] ?? ''),
            max(1, min(100, (int) ($dataResep['porsi'] ?? 1))),
            max(1, min(1440, (int) ($dataResep['waktu'] ?? 1))),
            !empty($dataResep['favorit']),
        ];
        $idResepDiminta = filter_var($dataResep['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($idResepDiminta !== false && $idResepDiminta !== null) {
            $simpanResepDenganId->execute([$idResepDiminta, ...$nilaiResep]);
            $idResep = $idResepDiminta;
        } else {
            $simpanResepBaru->execute($nilaiResep);
            $idResep = (int) $koneksi->lastInsertId();
        }
        foreach ($dataResep['bahan'] as $urutan => $bahan) {
            $simpanBahan->execute([$idResep, $urutan, json_encode($bahan, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)]);
        }
        foreach ($dataResep['langkah'] as $urutan => $instruksi) {
            $simpanLangkah->execute([$idResep, $urutan, (string) $instruksi]);
        }
    }

    $simpanKeadaan = $koneksi->prepare(
        'INSERT INTO keadaan_aplikasi (id, nama_profil, daftar_belanja) VALUES (1, ?, ?)
         ON DUPLICATE KEY UPDATE nama_profil = VALUES(nama_profil), daftar_belanja = VALUES(daftar_belanja)'
    );
    $simpanKeadaan->execute([$namaProfil, json_encode($daftarBelanja, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)]);
    $koneksi->commit();
    jawab(200, ['berhasil' => true]);
} catch (JsonException $kesalahan) {
    jawab(400, ['kesalahan' => 'JSON tidak valid.']);
} catch (Throwable $kesalahan) {
    if (isset($koneksi) && $koneksi->inTransaction()) $koneksi->rollBack();
    error_log((string) $kesalahan);
    jawab(500, ['kesalahan' => 'Permintaan gagal diproses oleh server.']);
}
