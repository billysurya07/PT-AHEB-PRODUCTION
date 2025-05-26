<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in and has section_head role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'section_head') {
    header("Location: ../login.php");
    exit();
}

// Get month and year from request
$month = isset($_GET['month']) ? $_GET['month'] : date('m');
$year = isset($_GET['year']) ? $_GET['year'] : date('Y');

// Get month name in Indonesian
$months = [
    '01' => 'Januari',
    '02' => 'Februari',
    '03' => 'Maret',
    '04' => 'April',
    '05' => 'Mei',
    '06' => 'Juni',
    '07' => 'Juli',
    '08' => 'Agustus',
    '09' => 'September',
    '10' => 'Oktober',
    '11' => 'November',
    '12' => 'Desember'
];
$month_name = $months[$month];

// Set headers for Excel download
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment; filename=Data_Produksi_' . $month_name . '_' . $year . '.xls');
header('Cache-Control: max-age=0');

// Get production data for the selected month and year
$stmt = $conn->prepare("SELECT p.*, u.name as operator_name 
                       FROM production p
                       LEFT JOIN users u ON p.created_by = u.id
                       WHERE MONTH(p.date) = ? AND YEAR(p.date) = ?
                       ORDER BY p.date ASC, p.production_line ASC");
$stmt->bind_param("ss", $month, $year);
$stmt->execute();
$result = $stmt->get_result();
$productions = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Start output buffering
ob_start();
?>
<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Data Produksi <?php echo $month_name . ' ' . $year; ?></title>
    <style>
        table {
            border-collapse: collapse;
            width: 100%;
        }
        th, td {
            border: 1px solid #000000;
            padding: 8px;
            text-align: left;
        }
        th {
            background-color: #f2f2f2;
            font-weight: bold;
        }
        .header {
            font-size: 16px;
            font-weight: bold;
            margin-bottom: 10px;
        }
        .subheader {
            font-size: 14px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="header">PT AHEB - Data Produksi</div>
    <div class="subheader">Periode: <?php echo $month_name . ' ' . $year; ?></div>
    
    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Tanggal</th>
                <th>Operator</th>
                <th>Line Produksi</th>
                <th>Jumlah Barang</th>
                <th>No. Pallet</th>
                <th>No. Container</th>
                <th>Waktu Input</th>
                <th>Terakhir Diupdate</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $no = 1;
            $total_quantity = 0;
            foreach ($productions as $production): 
                $total_quantity += $production['quantity'];
            ?>
                <tr>
                    <td><?php echo $no++; ?></td>
                    <td><?php echo formatDateID($production['date']); ?></td>
                    <td><?php echo $production['operator_name']; ?></td>
                    <td><?php echo $production['production_line']; ?></td>
                    <td><?php echo $production['quantity']; ?></td>
                    <td><?php echo $production['pallet_number']; ?></td>
                    <td><?php echo $production['container_number']; ?></td>
                    <td><?php echo date('d/m/Y H:i', strtotime($production['created_at'])); ?></td>
                    <td><?php echo $production['updated_at'] ? date('d/m/Y H:i', strtotime($production['updated_at'])) : 'Belum diupdate'; ?></td>
                </tr>
            <?php endforeach; ?>
            <tr>
                <td colspan="4" style="text-align: right; font-weight: bold;">Total Produksi:</td>
                <td style="font-weight: bold;"><?php echo $total_quantity; ?></td>
                <td colspan="4"></td>
            </tr>
        </tbody>
    </table>
    
    <div style="margin-top: 20px; font-size: 12px;">
        Diekspor pada: <?php echo date('d/m/Y H:i'); ?><br>
        Oleh: <?php echo $_SESSION['name']; ?> (Section Head)
    </div>
</body>
</html>
<?php
// End output buffering and send to browser
ob_end_flush();
?>
