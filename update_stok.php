<?php
include 'koneksi.php';

// Update stok Filter Udara ke 14
mysqli_query($conn, "UPDATE sparepart SET stok = 14 WHERE id_sparepart = 'SP003'");

echo '<h2>✓ Stok Filter Udara sudah diperbarui ke 14 unit</h2>';

// Verifikasi semua stok
echo '<h2>Stok Sparepart Sekarang:</h2>';
$result = mysqli_query($conn, "SELECT id_sparepart, nama_sparepart, stok FROM Sparepart ORDER BY nama_sparepart ASC");

if ($result && mysqli_num_rows($result) > 0) {
    echo '<table border="1" cellpadding="10">';
    echo '<tr><th>ID</th><th>Nama</th><th>Stok</th></tr>';
    while($row = mysqli_fetch_assoc($result)) {
        echo '<tr>';
        echo '<td>' . $row['id_sparepart'] . '</td>';
        echo '<td>' . $row['nama_sparepart'] . '</td>';
        echo '<td><strong>' . $row['stok'] . '</strong> unit</td>';
        echo '</tr>';
    }
    echo '</table>';
}

echo '<p><a href="input_barang_masuk.php">Kembali ke Barang Masuk</a></p>';
?>
