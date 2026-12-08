<?php
/**
 * Pengaturan dan fungsi bantu booking grooming.
 * Daftar layanan, harga, dan jam di bawah ini bisa diubah sesuai kebutuhan petshop.
 */
date_default_timezone_set('Asia/Jakarta');

const KAPASITAS_PER_JAM = 2;    // booking maksimal pada tanggal dan jam yang sama
const HARI_MAKS_BOOKING = 30;   // booking hanya bisa sampai sekian hari ke depan

// nama layanan => keterangan dan harga (rupiah). Harga ini hanya CONTOH, ubah sesuai tarif tokomu.
function daftar_layanan(): array
{
    return [
        'Grooming Basic'   => ['ket' => 'Mandi, keringkan, dan sisir bulu.', 'harga' => 50000],
        'Grooming Lengkap' => ['ket' => 'Mandi, potong bulu, potong kuku, dan bersihkan telinga.', 'harga' => 85000],
        'Anti Kutu'        => ['ket' => 'Mandi dengan sampo anti kutu dan jamur.', 'harga' => 70000],
    ];
}

function daftar_metode_booking(): array
{
    return ['QRIS', 'Bayar di tempat'];
}

function daftar_jam(): array
{
    return ['09:00', '10:00', '11:00', '13:00', '14:00', '15:00', '16:00'];
}

function daftar_jenis_hewan(): array
{
    return ['Kucing', 'Anjing', 'Kelinci', 'Lainnya'];
}

// Contoh hasil: Rabu, 18 November 2026
function tanggal_pendek(string $tanggal): string
{
    $hari  = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    $bulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
              'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $t = strtotime($tanggal);
    return $hari[(int) date('w', $t)] . ', ' . date('j', $t) . ' ' . $bulan[(int) date('n', $t) - 1] . ' ' . date('Y', $t);
}

// Teks dan warna label status pembayaran booking: [teks, kelas CSS]
function label_bayar(array $b): array
{
    if ((float) ($b['harga'] ?? 0) <= 0) {
        return ['Tanpa biaya', 'status-dibatalkan'];
    }
    if (($b['status_bayar'] ?? '') === 'lunas') {
        return ['Lunas', 'status-selesai'];
    }
    if (($b['metode_pembayaran'] ?? '') === 'QRIS') {
        return !empty($b['bukti_bayar'])
            ? ['Menunggu verifikasi', 'status-menunggu']
            : ['Belum dibayar', 'status-dikirim'];
    }
    return ['Bayar di tempat', 'status-dikonfirmasi'];
}