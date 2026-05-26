<?php
include 'koneksi.php';

echo '<h2>Stok Sparepart di Database:</h2>';
$result = mysqli_query($conn, "SELECT id_sparepart, nama_sparepart, stok FROM Sparepart ORDER BY nama_sparepart ASC");

if ($result && mysqli_num_rows($result) > 0) {
    echo '<table border="1" cellpadding="10">';
    echo '<tr><th>ID</th><th>Nama</th><th>Stok</th></tr>';
    while($row = mysqli_fetch_assoc($result)) {
        echo '<tr>';
        echo '<td>' . $row['id_sparepart'] . '</td>';
        echo '<td>' . $row['nama_sparepart'] . '</td>';
        echo '<td>' . $row['stok'] . '</td>';
        echo '</tr>';
    }
    echo '</table>';
}
?>
