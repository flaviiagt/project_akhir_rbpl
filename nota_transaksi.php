<?php

include 'koneksi.php';

$id = $_GET['id'];

$query = mysqli_query($conn, "
    SELECT 
        t.*,
        u.username
    FROM transaksi t
    LEFT JOIN user u 
        ON t.id_admin = u.id_user
    WHERE t.id_transaksi = '$id'
");

$data = mysqli_fetch_assoc($query);

?>

<!DOCTYPE html>
<html>

<head>
    <title>Nota Transaksi</title>

    <script>
        window.print();
    </script>

    <style>
        body{
            font-family: Arial;
            padding: 30px;
        }

        .nota{
            max-width: 400px;
            margin: auto;
            border: 1px solid #ccc;
            padding: 20px;
        }

        table{
            width: 100%;
        }

        td{
            padding: 5px 0;
        }

        .total{
            font-weight: bold;
            font-size: 18px;
        }
    </style>
</head>

<body>

<div class="nota">

    <h2>NOTA TRANSAKSI</h2>

    <hr>

    <table>

        <tr>
            <td>ID Transaksi</td>
            <td>: <?= $data['id_transaksi'] ?></td>
        </tr>

        <tr>
            <td>Tanggal</td>
            <td>: <?= $data['tanggal_transaksi'] ?></td>
        </tr>

        <tr>
            <td>Jenis</td>
            <td>: <?= $data['jenis_transaksi'] ?></td>
        </tr>

        <tr>
            <td>Admin</td>
            <td>: <?= $data['username'] ?></td>
        </tr>

    </table>

    <hr>

    <table>
        <tr class="total">
            <td>Total Bayar</td>
            <td align="right">
                Rp <?= number_format($data['total'],0,',','.') ?>
            </td>
        </tr>
    </table>

    <hr>

    <center>
        Terima Kasih
    </center>

</div>

</body>
</html>