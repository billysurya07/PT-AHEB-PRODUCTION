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

// Get monthly production summary by line
$stmt = $conn->prepare("SELECT production_line, SUM(quantity) as total_quantity, COUNT(*) as total_entries 
                       FROM production 
                       WHERE MONTH(date) = ? AND YEAR(date) = ? 
                       GROUP BY production_line 
                       ORDER BY production_line");
$stmt->bind_param("ss", $month, $year);
$stmt->execute();
$result = $stmt->get_result();
$production_by_line = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Get monthly raw materials usage
$stmt = $conn->prepare("SELECT 
                           SUM(bottles) as total_bottles,
                           SUM(bottle_caps) as total_bottle_caps,
                           SUM(jet_print_ink) as total_jet_print_ink,
                           SUM(label_additive) as total_label_additive,
                           SUM(label_glue) as total_label_glue,
                           SUM(wrap_plastic) as total_wrap_plastic,
                           SUM(carton_glue) as total_carton_glue
                       FROM raw_materials 
                       WHERE MONTH(date) = ? AND YEAR(date) = ?");
$stmt->bind_param("ss", $month, $year);
$stmt->execute();
$result = $stmt->get_result();
$materials_usage = $result->fetch_assoc();
$stmt->close();

// Get daily production data for the selected month
$stmt = $conn->prepare("SELECT date, SUM(quantity) as daily_quantity 
                       FROM production 
                       WHERE MONTH(date) = ? AND YEAR(date) = ? 
                       GROUP BY date 
                       ORDER BY date");
$stmt->bind_param("ss", $month, $year);
$stmt->execute();
$result = $stmt->get_result();
$daily_production = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Get top operators by production quantity
$stmt = $conn->prepare("SELECT u.name as operator_name, SUM(p.quantity) as total_quantity 
                       FROM production p 
                       JOIN users u ON p.created_by = u.id 
                       WHERE MONTH(p.date) = ? AND YEAR(p.date) = ? 
                       GROUP BY p.created_by 
                       ORDER BY total_quantity DESC 
                       LIMIT 5");
$stmt->bind_param("ss", $month, $year);
$stmt->execute();
$result = $stmt->get_result();
$top_operators = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Calculate totals
$total_quantity = 0;
$total_entries = 0;
foreach ($production_by_line as $line) {
    $total_quantity += $line['total_quantity'];
    $total_entries += $line['total_entries'];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Produksi <?php echo $month_name . ' ' . $year; ?> - PT AHEB</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            margin: 0;
            padding: 20px;
        }
        .report-header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #333;
            padding-bottom: 10px;
        }
        .report-title {
            font-size: 24px;
            font-weight: bold;
            margin: 0;
        }
        .report-subtitle {
            font-size: 18px;
            margin: 5px 0;
        }
        .report-date {
            font-size: 16px;
            margin: 5px 0;
        }
        .section {
            margin-bottom: 30px;
            page-break-inside: avoid;
        }
        .section-title {
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 10px;
            border-bottom: 1px solid #ccc;
            padding-bottom: 5px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }
        th {
            background-color: #f2f2f2;
            font-weight: bold;
        }
        tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        .total-row {
            font-weight: bold;
            background-color: #eee;
        }
        .signature-section {
            margin-top: 50px;
            display: flex;
            justify-content: space-between;
        }
        .signature-box {
            width: 45%;
        }
        .signature-line {
            border-top: 1px solid #333;
            margin-top: 70px;
            padding-top: 5px;
        }
        @media print {
            body {
                padding: 0;
                font-size: 12px;
            }
            .no-print {
                display: none;
            }
            @page {
                margin: 1.5cm;
            }
        }
    </style>
</head>
<body>
    <div class="no-print" style="margin-bottom: 20px;">
        <button onclick="window.print()">Cetak Laporan</button>
        <button onclick="window.close()">Tutup</button>
    </div>

    <div class="report-header">
        <h1 class="report-title">PT AHEB</h1>
        <h2 class="report-subtitle">Laporan Produksi Bulanan</h2>
        <p class="report-date">Periode: <?php echo $month_name . ' ' . $year; ?></p>
    </div>

    <div class="section">
        <h3 class="section-title">1. Ringkasan Produksi per Line</h3>
        <?php if (count($production_by_line) > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Line Produksi</th>
                        <th>Total Produksi</th>
                        <th>Jumlah Input</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($production_by_line as $line): ?>
                        <tr>
                            <td><?php echo $line['production_line']; ?></td>
                            <td><?php echo number_format($line['total_quantity']); ?></td>
                            <td><?php echo $line['total_entries']; ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <tr class="total-row">
                        <td>Total</td>
                        <td><?php echo number_format($total_quantity); ?></td>
                        <td><?php echo $total_entries; ?></td>
                    </tr>
                </tbody>
            </table>
        <?php else: ?>
            <p>Tidak ada data produksi untuk periode yang dipilih.</p>
        <?php endif; ?>
    </div>

    <div class="section">
        <h3 class="section-title">2. Penggunaan Bahan Baku</h3>
        <?php if ($materials_usage && $materials_usage['total_bottles'] !== null): ?>
            <table>
                <thead>
                    <tr>
                        <th>Bahan Baku</th>
                        <th>Total Penggunaan</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>Botol</td>
                        <td><?php echo number_format($materials_usage['total_bottles']); ?></td>
                    </tr>
                    <tr>
                        <td>Tutup Botol</td>
                        <td><?php echo number_format($materials_usage['total_bottle_caps']); ?></td>
                    </tr>
                    <tr>
                        <td>Tinta Jet Print</td>
                        <td><?php echo number_format($materials_usage['total_jet_print_ink']); ?></td>
                    </tr>
                    <tr>
                        <td>Additive Label</td>
                        <td><?php echo number_format($materials_usage['total_label_additive']); ?></td>
                    </tr>
                    <tr>
                        <td>Lem Label</td>
                        <td><?php echo number_format($materials_usage['total_label_glue']); ?></td>
                    </tr>
                    <tr>
                        <td>Plastik Wrap</td>
                        <td><?php echo number_format($materials_usage['total_wrap_plastic']); ?></td>
                    </tr>
                    <tr>
                        <td>Lem Karton</td>
                        <td><?php echo number_format($materials_usage['total_carton_glue']); ?></td>
                    </tr>
                </tbody>
            </table>
        <?php else: ?>
            <p>Tidak ada data bahan baku untuk periode yang dipilih.</p>
        <?php endif; ?>
    </div>

    <div class="section">
        <h3 class="section-title">3. Produksi Harian</h3>
        <?php if (count($daily_production) > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Total Produksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $total_monthly = 0;
                    foreach ($daily_production as $day): 
                        $total_monthly += $day['daily_quantity'];
                    ?>
                        <tr>
                            <td><?php echo formatDateID($day['date']); ?></td>
                            <td><?php echo number_format($day['daily_quantity']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <tr class="total-row">
                        <td>Total Bulan Ini</td>
                        <td><?php echo number_format($total_monthly); ?></td>
                    </tr>
                </tbody>
            </table>
        <?php else: ?>
            <p>Tidak ada data produksi harian untuk periode yang dipilih.</p>
        <?php endif; ?>
    </div>

    <div class="section">
        <h3 class="section-title">4. Top 5 Operator</h3>
        <?php if (count($top_operators) > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Operator</th>
                        <th>Total Produksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($top_operators as $operator): ?>
                        <tr>
                            <td><?php echo $operator['operator_name']; ?></td>
                            <td><?php echo number_format($operator['total_quantity']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>Tidak ada data operator untuk periode yang dipilih.</p>
        <?php endif; ?>
    </div>

    <div class="signature-section">
        <div class="signature-box">
            <p>Dibuat oleh:</p>
            <div class="signature-line">
                <p><?php echo $_SESSION['name']; ?></p>
                <p>Section Head</p>
            </div>
        </div>
        <div class="signature-box">
            <p>Disetujui oleh:</p>
            <div class="signature-line">
                <p>_______________________</p>
                <p>Direktur</p>
            </div>
        </div>
    </div>

    <div class="report-footer" style="margin-top: 30px; text-align: center; font-size: 12px;">
        <p>Laporan ini dicetak pada: <?php echo date('d/m/Y H:i'); ?></p>
    </div>
</body>
</html>
