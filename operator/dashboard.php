<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in and has operator role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'operator') {
    header("Location: ../login.php");
    exit();
}

$page_title = "Operator Dashboard - PT AHEB";

// Get today's date
$today = date('Y-m-d');

// Get production data for today
$stmt = $conn->prepare("SELECT * FROM production WHERE date = ? AND created_by = ? ORDER BY id DESC");
$stmt->bind_param("si", $today, $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$today_production = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Get recent production entries by this operator
$stmt = $conn->prepare("SELECT * FROM production WHERE created_by = ? ORDER BY id DESC LIMIT 5");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$recent_production = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Get total production count for current month
$current_month = date('m');
$current_year = date('Y');
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM production WHERE MONTH(date) = ? AND YEAR(date) = ? AND created_by = ?");
$stmt->bind_param("ssi", $current_month, $current_year, $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$monthly_count = $result->fetch_assoc()['total'];
$stmt->close();

// Get total production quantity for current month
$stmt = $conn->prepare("SELECT SUM(quantity) as total FROM production WHERE MONTH(date) = ? AND YEAR(date) = ? AND created_by = ?");
$stmt->bind_param("ssi", $current_month, $current_year, $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$monthly_quantity = $result->fetch_assoc()['total'] ?? 0;
$stmt->close();

include '../includes/header.php';
?>

<div class="bg-white rounded-lg shadow-md p-6 mb-6">
    <h1 class="text-2xl font-bold text-gray-800 mb-4">Dashboard Operator</h1>
    <p class="text-gray-600 mb-6">Selamat datang, <?php echo $user_name; ?>. Berikut adalah ringkasan data produksi Anda.</p>
    
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
    <div class="bg-white rounded-lg shadow-sm p-6 border-l-4 border-blue-500">
        <div class="flex items-center">
            <div class="p-3 rounded-full bg-blue-100 text-blue-500 mr-4">
                <i class="fas fa-industry text-2xl"></i>
            </div>
            <div>
                <p class="text-sm text-gray-500 font-medium">Input Produksi Hari Ini</p>
                <p class="text-2xl font-bold text-gray-800"><?php echo count($today_production); ?></p>
            </div>
        </div>
    </div>
    
    <div class="bg-white rounded-lg shadow-sm p-6 border-l-4 border-green-500">
        <div class="flex items-center">
            <div class="p-3 rounded-full bg-green-100 text-green-500 mr-4">
                <i class="fas fa-calendar-alt text-2xl"></i>
            </div>
            <div>
                <p class="text-sm text-gray-500 font-medium">Total Produksi Bulan Ini</p>
                <p class="text-2xl font-bold text-gray-800"><?php echo $monthly_count; ?></p>
            </div>
        </div>
    </div>
    
    <div class="bg-white rounded-lg shadow-sm p-6 border-l-4 border-purple-500">
        <div class="flex items-center">
            <div class="p-3 rounded-full bg-purple-100 text-purple-500 mr-4">
                <i class="fas fa-box text-2xl"></i>
            </div>
            <div>
                <p class="text-sm text-gray-500 font-medium">Total Barang Jadi Bulan Ini</p>
                <p class="text-2xl font-bold text-gray-800"><?php echo number_format($monthly_quantity); ?></p>
            </div>
        </div>
    </div>
</div>
    
    <div class="mb-6">
        <h2 class="text-xl font-semibold text-gray-800 mb-4">Input Produksi Hari Ini</h2>
        
        <?php if (count($today_production) > 0): ?>
            <div class="overflow-x-auto">
                <table class="min-w-full bg-white border border-gray-200">
                    <thead>
                        <tr>
                            <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tanggal</th>
                            <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Line Produksi</th>
                            <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Jumlah Barang</th>
                            <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">No. Pallet</th>
                            <th class="px-4 py-2 border-b border-gray-200   Pallet</th>
                            <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">No. Container</th>
                            <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($today_production as $production): ?>
                            <tr>
                                <td class="px-4 py-2 border-b border-gray-200"><?php echo formatDateID($production['date']); ?></td>
                                <td class="px-4 py-2 border-b border-gray-200"><?php echo $production['production_line']; ?></td>
                                <td class="px-4 py-2 border-b border-gray-200"><?php echo number_format($production['quantity']); ?></td>
                                <td class="px-4 py-2 border-b border-gray-200"><?php echo $production['pallet_number']; ?></td>
                                <td class="px-4 py-2 border-b border-gray-200"><?php echo $production['container_number']; ?></td>
                                <td class="px-4 py-2 border-b border-gray-200">
                                    <a href="edit-production.php?id=<?php echo $production['id']; ?>" class="text-blue-500 hover:text-blue-700 mr-2">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="bg-yellow-50 p-4 rounded-lg border border-yellow-200">
                <p class="text-yellow-800">Belum ada input produksi untuk hari ini. <a href="production.php" class="text-blue-600 hover:underline">Klik di sini</a> untuk menambahkan.</p>
            </div>
        <?php endif; ?>
    </div>
    
    <div>
        <h2 class="text-xl font-semibold text-gray-800 mb-4">Input Produksi Terbaru</h2>
        
        <?php if (count($recent_production) > 0): ?>
            <div class="overflow-x-auto">
                <table class="min-w-full bg-white border border-gray-200">
                    <thead>
                        <tr>
                            <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tanggal</th>
                            <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Line Produksi</th>
                            <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Jumlah Barang</th>
                            <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">No. Pallet</th>
                            <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">No. Container</th>
                            <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_production as $production): ?>
                            <tr>
                                <td class="px-4 py-2 border-b border-gray-200"><?php echo formatDateID($production['date']); ?></td>
                                <td class="px-4 py-2 border-b border-gray-200"><?php echo $production['production_line']; ?></td>
                                <td class="px-4 py-2 border-b border-gray-200"><?php echo number_format($production['quantity']); ?></td>
                                <td class="px-4 py-2 border-b border-gray-200"><?php echo $production['pallet_number']; ?></td>
                                <td class="px-4 py-2 border-b border-gray-200"><?php echo $production['container_number']; ?></td>
                                <td class="px-4 py-2 border-b border-gray-200">
                                    <a href="edit-production.php?id=<?php echo $production['id']; ?>" class="text-blue-500 hover:text-blue-700 mr-2">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="bg-yellow-50 p-4 rounded-lg border border-yellow-200">
                <p class="text-yellow-800">Belum ada input produksi. <a href="production.php" class="text-blue-600 hover:underline">Klik di sini</a> untuk menambahkan.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
