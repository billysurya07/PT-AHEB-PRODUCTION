<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in and has operator role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'operator') {
    header("Location: ../login.php");
    exit();
}

// Check if ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: production.php");
    exit();
}

$id = $_GET['id'];

// Get production data
$stmt = $conn->prepare("SELECT p.*, u.name as operator_name 
                       FROM production p
                       LEFT JOIN users u ON p.created_by = u.id
                       WHERE p.id = ? AND p.created_by = ?");
$stmt->bind_param("ii", $id, $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: production.php");
    exit();
}

$production = $result->fetch_assoc();
$stmt->close();

// Get product code
$stmt = $conn->prepare("SELECT product_code FROM products WHERE product_name = ? AND is_active = 1");
$stmt->bind_param("s", $production['product_name']);
$stmt->execute();
$result = $stmt->get_result();
$product = $result->fetch_assoc();
$product_code = $product ? $product['product_code'] : 'N/A';
$stmt->close();

$status_labels = [
    'pending' => 'PENDING',
    'in_progress' => 'DALAM PROSES',
    'completed' => 'SELESAI',
    'shipped' => 'DIKIRIM'
];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Label Produksi - PT AHEB</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            font-family: 'Arial', sans-serif;
            margin: 0;
            padding: 20px;
            background-color: #f5f5f5;
        }
        
        .label-container {
            width: 450px;
            margin: 0 auto;
            background: white;
            border: 3px solid #000;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            border-radius: 8px;
        }
        
        .label-header {
            text-align: center;
            border-bottom: 3px solid #000;
            padding-bottom: 15px;
            margin-bottom: 20px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            margin: -25px -25px 20px -25px;
            padding: 20px 25px 15px 25px;
            border-radius: 5px 5px 0 0;
        }
        
        .company-name {
            font-size: 28px;
            font-weight: bold;
            margin: 0;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }
        
        .label-title {
            font-size: 16px;
            margin: 8px 0 0 0;
            opacity: 0.9;
        }
        
        .label-content {
            font-size: 14px;
            line-height: 1.8;
        }
        
        .label-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 12px;
            padding: 8px 0;
            border-bottom: 1px dotted #ddd;
            align-items: center;
        }
        
        .label-row:last-child {
            border-bottom: none;
        }
        
        .label-field {
            font-weight: bold;
            color: #333;
            display: flex;
            align-items: center;
        }
        
        .label-field i {
            margin-right: 8px;
            color: #667eea;
            width: 16px;
        }
        
        .label-value {
            text-align: right;
            max-width: 220px;
            word-wrap: break-word;
            font-weight: 500;
        }
        
        .qr-section {
            text-align: center;
            margin: 20px 0;
            padding: 15px;
            border: 2px dashed #667eea;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            border-radius: 8px;
        }
        
        .qr-placeholder {
            width: 100px;
            height: 100px;
            border: 3px solid #333;
            margin: 0 auto 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            text-align: center;
            background: white;
            border-radius: 8px;
            font-weight: bold;
        }
        
        .status-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: bold;
            text-align: center;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .status-pending { 
            background: linear-gradient(135deg, #fff3cd 0%, #ffeaa7 100%); 
            color: #856404; 
            border: 2px solid #ffc107; 
        }
        .status-in_progress { 
            background: linear-gradient(135deg, #cce5ff 0%, #74b9ff 100%); 
            color: #004085; 
            border: 2px solid #007bff; 
        }
        .status-completed { 
            background: linear-gradient(135deg, #d4edda 0%, #00b894 100%); 
            color: #155724; 
            border: 2px solid #28a745; 
        }
        .status-shipped { 
            background: linear-gradient(135deg, #e2e3e5 0%, #6c757d 100%); 
            color: #383d41; 
            border: 2px solid #6c757d; 
        }
        
        .label-footer {
            text-align: center;
            margin-top: 20px;
            padding-top: 15px;
            border-top: 2px solid #eee;
            font-size: 11px;
            color: #666;
            background: #f8f9fa;
            margin-left: -25px;
            margin-right: -25px;
            margin-bottom: -25px;
            padding-left: 25px;
            padding-right: 25px;
            padding-bottom: 20px;
            border-radius: 0 0 5px 5px;
        }
        
        .print-controls {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .print-button {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 25px;
            cursor: pointer;
            margin: 0 8px;
            font-size: 14px;
            font-weight: bold;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
        }
        
        .print-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
        }
        
        .close-button {
            background: linear-gradient(135deg, #6c757d 0%, #495057 100%);
            box-shadow: 0 4px 15px rgba(108, 117, 125, 0.3);
        }
        
        .close-button:hover {
            box-shadow: 0 6px 20px rgba(108, 117, 125, 0.4);
        }
        
        .production-id {
            font-family: 'Courier New', monospace;
            font-weight: bold;
            font-size: 16px;
            color: #333;
        }
        
        @media print {
            body {
                background-color: white;
                padding: 0;
            }
            
            .print-controls {
                display: none;
            }
            
            .label-container {
                box-shadow: none;
                margin: 0;
                width: auto;
                border-radius: 0;
            }
            
            .label-header {
                border-radius: 0;
                margin: -25px -25px 20px -25px;
            }
            
            .label-footer {
                border-radius: 0;
            }
        }
    </style>
</head>
<body>
    <div class="print-controls">
        <button class="print-button" onclick="window.print()">
            <i class="fas fa-print"></i> Cetak Label
        </button>
        <button class="print-button close-button" onclick="window.close()">
            <i class="fas fa-times"></i> Tutup
        </button>
    </div>

    <div class="label-container">
        <div class="label-header">
            <h1 class="company-name">PT AHEB</h1>
            <p class="label-title">LABEL PRODUKSI</p>
        </div>
        
        <div class="label-content">
            <div class="label-row">
                <span class="label-field">
                    <i class="fas fa-calendar"></i>Tanggal Produksi:
                </span>
                <span class="label-value"><?php echo formatDateID($production['date']); ?></span>
            </div>
            
            <div class="label-row">
                <span class="label-field">
                    <i class="fas fa-clock"></i>Waktu Input:
                </span>
                <span class="label-value"><?php echo $production['input_time'] ? date('H:i', strtotime($production['input_time'])) : '-'; ?> WIB</span>
            </div>
            
            <div class="label-row">
                <span class="label-field">
                    <i class="fas fa-industry"></i>Line Produksi:
                </span>
                <span class="label-value"><?php echo $production['production_line']; ?></span>
            </div>
            
            <div class="label-row">
                <span class="label-field">
                    <i class="fas fa-cube"></i>Nama Produk:
                </span>
                <span class="label-value"><?php echo $production['product_name']; ?></span>
            </div>
            
            <div class="label-row">
                <span class="label-field">
                    <i class="fas fa-barcode"></i>Kode Produk:
                </span>
                <span class="label-value production-id"><?php echo $product_code; ?></span>
            </div>
            
            <div class="label-row">
                <span class="label-field">
                    <i class="fas fa-box"></i>Jumlah Produksi:
                </span>
                <span class="label-value"><strong><?php echo number_format($production['quantity']); ?> pcs</strong></span>
            </div>
            
            <div class="label-row">
                <span class="label-field">
                    <i class="fas fa-pallet"></i>No. Pallet:
                </span>
                <span class="label-value production-id"><?php echo $production['pallet_number']; ?></span>
            </div>
            
            <div class="label-row">
                <span class="label-field">
                    <i class="fas fa-truck"></i>No. Container:
                </span>
                <span class="label-value production-id"><?php echo $production['container_number']; ?></span>
            </div>
            
            <div class="label-row">
                <span class="label-field">
                    <i class="fas fa-user"></i>Operator:
                </span>
                <span class="label-value"><?php echo $production['operator_name']; ?></span>
            </div>
            
            <div class="label-row">
                <span class="label-field">
                    <i class="fas fa-flag"></i>Status:
                </span>
                <span class="label-value">
                    <span class="status-badge status-<?php echo $production['status']; ?>">
                        <?php echo $status_labels[$production['status']] ?? 'PENDING'; ?>
                    </span>
                </span>
            </div>
        </div>
        
        <div class="qr-section">
            <div class="qr-placeholder">
                <div>
                    <i class="fas fa-qrcode" style="font-size: 24px; margin-bottom: 8px;"></i><br>
                    <strong>ID: <?php echo str_pad($production['id'], 6, '0', STR_PAD_LEFT); ?></strong>
                </div>
            </div>
            <div style="font-size: 12px; color: #666;">
                <i class="fas fa-mobile-alt"></i> Scan QR Code untuk verifikasi data
            </div>
        </div>
        
        <div class="label-footer">
            <div style="margin-bottom: 8px;">
                <i class="fas fa-print"></i> Dicetak pada: <strong><?php echo date('d/m/Y H:i'); ?></strong>
            </div>
            <div>
                <i class="fas fa-hashtag"></i> ID Produksi: <strong class="production-id"><?php echo str_pad($production['id'], 6, '0', STR_PAD_LEFT); ?></strong>
            </div>
        </div>
    </div>

    <script>
        // Optional: Auto print when page loads
        // window.onload = function() { 
        //     setTimeout(function() {
        //         window.print(); 
        //     }, 500);
        // }
        
        // Add keyboard shortcut for printing
        document.addEventListener('keydown', function(e) {
            if (e.ctrlKey && e.key === 'p') {
                e.preventDefault();
                window.print();
            }
        });
    </script>
</body>
</html>
