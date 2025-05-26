<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in and has admin role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

$export_type = $_GET['type'] ?? '';
$format = $_GET['format'] ?? 'excel';

if (empty($export_type)) {
    header("Location: dashboard.php");
    exit();
}

// Set headers for download
if ($format === 'excel') {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="' . $export_type . '_' . date('Y-m-d') . '.xls"');
} else {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $export_type . '_' . date('Y-m-d') . '.csv"');
}

echo "\xEF\xBB\xBF"; // UTF-8 BOM

if ($export_type === 'production') {
    // Export production data
    $query = "SELECT p.*, u.name as operator_name 
              FROM production p
              LEFT JOIN users u ON p.created_by = u.id
              ORDER BY p.date DESC, p.id DESC";
    
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $result = $stmt->get_result();
    
    // Headers
    echo "Tanggal\tOperator\tLine Produksi\tNama Produk\tJumlah Pallet\tTotal Barang (pcs)\tNomor Pallet\tNomor Container\tStatus\tWaktu Input\tDibuat\n";
    
    while ($row = $result->fetch_assoc()) {
        echo date('d/m/Y', strtotime($row['date'])) . "\t";
        echo $row['operator_name'] . "\t";
        echo $row['production_line'] . "\t";
        echo ($row['product_name'] ?? 'Produk Default') . "\t";
        echo ($row['pallet_count'] ?? 1) . "\t";
        echo number_format($row['quantity']) . "\t";
        echo $row['pallet_number'] . "\t";
        echo $row['container_number'] . "\t";
        echo ucfirst($row['status'] ?? 'pending') . "\t";
        echo ($row['input_time'] ? date('H:i', strtotime($row['input_time'])) : '-') . "\t";
        echo date('d/m/Y H:i', strtotime($row['created_at'])) . "\n";
    }
    
} elseif ($export_type === 'raw_materials') {
    // Export raw materials data
    $query = "SELECT rm.*, u.name as created_by_name 
              FROM raw_materials rm
              LEFT JOIN users u ON rm.created_by = u.id
              ORDER BY rm.date DESC";
    
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $result = $stmt->get_result();
    
    // Headers
    echo "Tanggal\tDiinput Oleh\tBotol\tTutup Botol\tTinta Jet Print\tAdditive Label\tLem Label\tPlastik Wrap\tLem Karton\tDibuat\n";
    
    while ($row = $result->fetch_assoc()) {
        echo date('d/m/Y', strtotime($row['date'])) . "\t";
        echo $row['created_by_name'] . "\t";
        echo $row['bottles'] . "\t";
        echo $row['bottle_caps'] . "\t";
        echo $row['jet_print_ink'] . "\t";
        echo $row['label_additive'] . "\t";
        echo $row['label_glue'] . "\t";
        echo $row['wrap_plastic'] . "\t";
        echo $row['carton_glue'] . "\t";
        echo date('d/m/Y H:i', strtotime($row['created_at'])) . "\n";
    }
    
} elseif ($export_type === 'users') {
    // Export users data
    $query = "SELECT * FROM users ORDER BY role, name";
    
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $result = $stmt->get_result();
    
    // Headers
    echo "Nama\tUsername\tRole\tDibuat\tTerakhir Update\n";
    
    while ($row = $result->fetch_assoc()) {
        echo $row['name'] . "\t";
        echo $row['username'] . "\t";
        echo ucfirst($row['role']) . "\t";
        echo date('d/m/Y H:i', strtotime($row['created_at'])) . "\t";
        echo ($row['updated_at'] ? date('d/m/Y H:i', strtotime($row['updated_at'])) : '-') . "\n";
    }
}

$stmt->close();
logActivity($_SESSION['user_id'], 'export', "Exported $export_type data");
?>
