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
header('Content-Disposition: attachment; filename=Data_Bahan_Baku_' . $month_name . '_' . $year . '.xls');
header('Cache-Control: max-age=0');

// Get raw materials data for the selected month and year
$stmt = $conn->prepare("SELECT rm.*, u.name as admin_name 
                       FROM raw_materials rm
                       LEFT JOIN users u ON rm.created_by = u.id
                       WHERE MONTH(rm.date) = ? AND YEAR(rm.date) = ?
                       ORDER BY rm.date ASC");
$stmt->bind_param("ss", $month, $year);
$stmt->execute();
$result = $stmt->get_result();
$materials = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Calculate totals
$total_bottles = 0;
$total_bottle_caps = 0;
$total_jet_print_ink = 0;
$total_label_additive = 0;
$total_label_glue = 0;
$total_wrap_plastic = 0;
$total_carton_glue = 0;

foreach ($materials as $material) {
    $total_bottles += $material['bottles'];
    $total_bottle_caps += $material['bottle_caps'];
    $total_jet_print_ink += $material['jet_print_ink'];
    $total_label_additive += $material['label_additive'];
    $total_label_glue += $material['label_glue'];
    $total_wrap_plastic += $material['wrap_plastic'];
    $total_carton_glue += $material['carton_glue'];
}

// Start output buffering
ob_start();
?>
<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Data Bahan Baku <?php echo $month_name . ' ' . $year; ?></title>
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
    <div class="header">PT AHEB - Data Bahan Baku</div>
    <div class="subheader">Periode: <?php echo $month_name . ' ' . $year; ?></div>
    
    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Tanggal</th>
                <th>Admin</th>
                <th>Botol</th>
                <th>Tutup Botol</th>
                <th>Tinta Jet Print</th>
                <th>Additive Label</th>
                <th>Lem Label</th>
                <th>Plastik Wrap</th>
                <th>Lem Karton</th>
                <th>Waktu Input</th>
                <th>Terakhir Diupdate</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $no = 1;
            foreach ($materials as $material): 
            ?>
                <tr>
                    <td><?php echo $no++; ?></td>
                    <td><?php echo formatDateID($material['date']); ?></td>
                    <td><?php echo $material['admin_name']; ?></td>
                    <td><?php echo $material['bottles']; ?></td>
                    <td><?php echo $material['bottle_caps']; ?></td>
                    <td><?php echo $material['jet_print_ink']; ?></td>
                    <td><?php echo $material['label_additive']; ?></td>
                    <td><?php echo $material['label_glue']; ?></td>
                    <td><?php echo $material['wrap_plastic']; ?></td>
                    <td><?php echo $material['carton_glue']; ?></td>
                    <td><?php echo date('d/m/Y H:i', strtotime($material['created_at'])); ?></td>
                    <td><?php echo $material['updated_at'] ? date('d/m/Y H:i', strtotime($material['updated_at'])) : 'Belum diupdate'; ?></td>
                </tr>
            <?php endforeach; ?>
            <tr>
                <td colspan="3" style="text-align: right; font-weight: bold;">Total:</td>
                <td style="font-weight: bold;"><?php echo $total_bottles; ?></td>
                <td style="font-weight: bold;"><?php echo $total_bottle_caps; ?></td>
                <td style="font-weight: bold;"><?php echo $total_jet_print_ink; ?></td>
                <td style="font-weight: bold;"><?php echo $total_label_additive; ?></td>
                <td style="font-weight: bold;"><?php echo $total_label_glue; ?></td>
                <td style="font-weight: bold;"><?php echo $total_wrap_plastic; ?></td>
                <td style="font-weight: bold;"><?php echo $total_carton_glue; ?></td>
                <td colspan="2"></td>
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
