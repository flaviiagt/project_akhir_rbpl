<?php
include 'koneksi.php';

header('Content-Type: application/json');

if (empty($_GET['id'])) {
    echo json_encode([
        "error" => "ID tidak boleh kosong"
    ]);
    exit;
}

$id = mysqli_real_escape_string($conn, $_GET['id']);

$query = mysqli_query($conn, "
    SELECT 
        ps.id_penggunaan,
        ps.jumlah,
        ps.tanggal AS tanggal_penggunaan,
        ps.keterangan,

        sp.id_sparepart,
        sp.nama_sparepart,
        sp.harga,
        sp.stok AS stok_sekarang,

        u.username AS nama_mekanik

    FROM penggunaan_sparepart ps

    JOIN Sparepart sp 
        ON ps.id_sparepart = sp.id_sparepart

    JOIN User u 
        ON ps.id_mekanik = u.id_user

    WHERE ps.id_penggunaan = '$id'

    LIMIT 1
");

if (!$query) {

    echo json_encode([
        "error" => mysqli_error($conn)
    ]);

    exit;
}

$data = mysqli_fetch_assoc($query);

if (!$data) {

    echo json_encode([
        "error" => "Data tidak ditemukan"
    ]);

    exit;
}

// format tanggal
$data['tanggal'] = date(
    'd-m-Y',
    strtotime($data['tanggal_penggunaan'])
);

echo json_encode($data);
?>