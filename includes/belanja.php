<?php
/** Fungsi bantu keranjang dan pesanan. */

/**
 * Mencocokkan daftar [id_produk => jumlah] dengan data produk terbaru,
 * lalu menyesuaikan jumlah dengan stok. Mengembalikan [daftar_item, total].
 * Fungsi ini tidak mengubah session.
 */
function muat_item(PDO $pdo, array $daftar): array
{
    $items = [];
    $total = 0;

    if ($daftar) {
        $ids = array_map('intval', array_keys($daftar));
        $in  = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare(
            "SELECT p.id, p.nama, p.harga, p.stok, p.gambar, c.nama_kategori
             FROM products p
             JOIN categories c ON c.id = p.category_id
             WHERE p.id IN ($in)
             ORDER BY p.id"
        );
        $stmt->execute($ids);

        foreach ($stmt->fetchAll() as $p) {
            $jumlah = min((int) $daftar[$p['id']], (int) $p['stok']);
            if ($jumlah < 1) {
                continue; // stok habis atau produk sudah dihapus
            }
            $p['jumlah']   = $jumlah;
            $p['subtotal'] = $jumlah * $p['harga'];
            $items[]       = $p;
            $total        += $p['subtotal'];
        }
    }

    return [$items, $total];
}

/** Membaca isi keranjang dari session, lalu merapikan session sesuai stok terbaru. */
function muat_keranjang(PDO $pdo): array
{
    [$items, $total] = muat_item($pdo, $_SESSION['keranjang'] ?? []);

    $baru = [];
    foreach ($items as $it) {
        $baru[$it['id']] = $it['jumlah'];
    }
    $_SESSION['keranjang'] = $baru;

    return [$items, $total];
}

// Contoh hasil: PJ-00012
function kode_pesanan($id): string
{
    return 'PJ-' . str_pad((string) (int) $id, 5, '0', STR_PAD_LEFT);
}

// Contoh hasil: 18 November 2026, 14:30
function tanggal_indo(string $waktu): string
{
    $bulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
              'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $t = strtotime($waktu);
    return date('j', $t) . ' ' . $bulan[(int) date('n', $t) - 1] . ' ' . date('Y, H:i', $t);
}

/** Gambar QRIS toko: file gambar di assets/img/ yang namanya diawali "qris". */
function url_qris(): ?string
{
    $folder = ROOT_PATH . '/assets/img/qr.jpg';
    foreach (glob($folder . '*') ?: [] as $berkas) {
        $nama = basename($berkas);
        if (!is_file($berkas) || !preg_match('/^qris.*\.(png|jpe?g|webp|gif|jfif)$/i', $nama)) {
            continue;
        }
        $info = @getimagesize($berkas);
        if (!$info) {
            continue; // bukan gambar yang valid
        }
        // Gambar besar tetap dimuat lewat alamat web supaya halaman tidak berat
        if (filesize($berkas) > 2 * 1024 * 1024) {
            return url('assets/img/qr.jpg' . rawurlencode($nama));
        }
        return 'data:' . $info['mime'] . ';base64,' . base64_encode((string) file_get_contents($berkas));
    }
    return null;
}


/** Mengubah teks ukuran php.ini seperti "40M" atau "512K" menjadi byte. */
function ukuran_ke_byte(string $ukuran): int
{
    $ukuran = trim($ukuran);
    $angka  = (float) $ukuran;
    switch (strtoupper(substr($ukuran, -1))) {
        case 'G':
            $angka *= 1024;
            // lanjut ke bawah
        case 'M':
            $angka *= 1024;
            // lanjut ke bawah
        case 'K':
            $angka *= 1024;
    }
    return (int) $angka;
}

/**
 * Batas ukuran unggahan yang berlaku: yang terkecil antara batas dari kode
 * (bawaan 10 MB) dan batas PHP di server (php.ini).
 */
function batas_unggah_byte(int $batasKode = 10485760): int
{
    $batas = $batasKode;
    foreach (['upload_max_filesize', 'post_max_size'] as $kunci) {
        $nilai = ukuran_ke_byte((string) ini_get($kunci));
        if ($nilai > 0) {
            $batas = min($batas, $nilai);
        }
    }
    return $batas;
}

// Contoh hasil: 10 MB atau 512 KB
function format_ukuran(int $byte): string
{
    return $byte >= 1048576 ? round($byte / 1048576, 1) . ' MB' : round($byte / 1024) . ' KB';
}