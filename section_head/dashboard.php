<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in and has section_head role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'section_head') {
    header("Location: ../login.php");
    exit();
}

$page_title = "Section Head Dashboard - PT AHEB";

// Get today's date
$today = date('Y-m-d');

// Get raw materials data for today
$stmt = $conn->prepare("SELECT * FROM raw_materials WHERE date = ? ORDER BY id DESC");
$stmt->bind_param("s", $today);
$stmt->execute();
$result = $stmt->get_result();
$today_materials = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Get production data for today
$stmt = $conn->prepare("SELECT p.*, u.name as operator_name FROM production p 
                       JOIN users u ON p.created_by = u.id 
                       WHERE p.date = ? ORDER BY p.id DESC");
$stmt->bind_param("s", $today);
$stmt->execute();
$result = $stmt->get_result();
$today_production = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Get total production quantity for today
$stmt = $conn->prepare("SELECT SUM(quantity) as total FROM production WHERE date = ?");
$stmt->bind_param("s", $today);
$stmt->execute();
$result = $stmt->get_result();
$today_quantity = $result->fetch_assoc()['total'] ?? 0;
$stmt->close();

// Get total production quantity for current month
$current_month = date('m');
$current_year = date('Y');
$stmt = $conn->prepare("SELECT SUM(quantity) as total FROM production WHERE MONTH(date) = ? AND YEAR(date) = ?");
$stmt->bind_param("ss", $current_month, $current_year);
$stmt->execute();
$result = $stmt->get_result();
$monthly_quantity = $result->fetch_assoc()['total'] ?? 0;
$stmt->close();

// Get recent change logs
$stmt = $conn->prepare("SELECT cl.*, u.name as user_name, u.role as user_role 
                       FROM change_logs cl 
                       JOIN users u ON cl.user_id = u.id 
                       ORDER BY cl.changed_at DESC LIMIT 5");
$stmt->execute();
$result = $stmt->get_result();
$recent_changes = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

include '../includes/header.php';
?>

<div class="bg-white rounded-lg shadow-md p-6 mb-6">
    <h1 class="text-2xl font-bold text-gray-800 mb-4">Dashboard Section Head</h1>
    <p class="text-gray-600 mb-6">Selamat datang, <?php echo $user_name; ?>. Berikut adalah ringkasan data produksi.</p>
    
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="bg-white rounded-lg shadow-sm p-6 border-l-4 border-blue-500">
        <div class="flex items-center">
            <div class="p-3 rounded-full bg-blue-100 text-blue-500 mr-4">
                <i class="fas fa-boxes text-2xl"></i>
            </div>
            <div>
                <p class="text-sm text-gray-500 font-medium">Input Bahan Baku Hari Ini</p>
                <p class="text-2xl font-bold text-gray-800"><?php echo count($today_materials); ?></p>
            </div>
        </div>
    </div>
    
    <div class="bg-white rounded-lg shadow-sm p-6 border-l-4 border-green-500">
        <div class="flex items-center">
            <div class="p-3 rounded-full bg-green-100 text-green-500 mr-4">
                <i class="fas fa-industry text-2xl"></i>
            </div>
            <div>
                <p class="text-sm text-gray-500 font-medium">Input Produksi Hari Ini</p>
                <p class="text-2xl font-bold text-gray-800"><?php echo count($today_production); ?></p>
            </div>
        </div>
    </div>
    
    <div class="bg-white rounded-lg shadow-sm p-6 border-l-4 border-purple-500">
        <div class="flex items-center">
            <div class="p-3 rounded-full bg-purple-100 text-purple-500 mr-4">
                <i class="fas fa-box text-2xl"></i>
            </div>
            <div>
                <p class="text-sm text-gray-500 font-medium">Total Produksi Hari Ini</p>
                <p class="text-2xl font-bold text-gray-800"><?php echo number_format($today_quantity); ?></p>
            </div>
        </div>
    </div>
    
    <div class="bg-white rounded-lg shadow-sm p-6 border-l-4 border-yellow-500">
        <div class="flex items-center">
            <div class="p-3 rounded-full bg-yellow-100 text-yellow-500 mr-4">
                <i class="fas fa-calendar-alt text-2xl"></i>
            </div>
            <div>
                <p class="text-sm text-gray-500 font-medium">Total Produksi Bulan Ini</p>
                <p class="text-2xl font-bold text-gray-800"><?php echo number_format($monthly_quantity); ?></p>
            </div>
        </div>
    </div>
</div>
    
    <div class="mb-6">
        <h2 class="text-xl font-semibold text-gray-800 mb-4">Produksi Hari Ini</h2>
        
        <?php if (count($today_production) > 0): ?>
            <div class="overflow-x-auto">
                <table class="min-w-full bg-white border border-gray-200">
                    <thead>
                        <tr>
                            <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Operator</th>
                            <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Line Produksi</th>
                            <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Jumlah Barang</th>
                            <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">No. Pallet</th>
                            <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">No. Container</th>
                            <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($today_production as $production): ?>
                            <tr>
                                <td class="px-4 py-2 border-b border-gray-200"><?php echo $production['operator_name']; ?></td>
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
                <p class="text-yellow-800">Belum ada input produksi untuk hari ini.</p>
            </div>
        <?php endif; ?>
    </div>
    
    <div class="mb-6">
        <h2 class="text-xl font-semibold text-gray-800 mb-4">Bahan Baku Hari Ini</h2>
        
        <?php if (count($today_materials) > 0): ?>
            <div class="overflow-x-auto">
                <table class="min-w-full bg-white border border-gray-200">
                    <thead>
                        <tr>
                            <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Botol</th>
                            <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tutup Botol</th>
                            <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tinta Jet Print</th>
                            <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Additive Label</th>
                            <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Lem Label</th>
                            <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Plastik Wrap</th>
                            <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Lem Karton</th>
                            <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($today_materials as $material): ?>
                            <tr>
                                <td class="px-4 py-2 border-b border-gray-200"><?php echo $material['bottles']; ?></td>
                                <td class="px-4 py-2 border-b border-gray-200"><?php echo $material['bottle_caps']; ?></td>
                                <td class="px-4 py-2 border-b border-gray-200"><?php echo $material['jet_print_ink']; ?></td>
                                <td class="px-4 py-2 border-b border-gray-200"><?php echo $material['label_additive']; ?></td>
                                <td class="px-4 py-2 border-b border-gray-200"><?php echo $material['label_glue']; ?></td>
                                <td class="px-4 py-2 border-b border-gray-200"><?php echo $material['wrap_plastic']; ?></td>
                                <td class="px-4 py-2 border-b border-gray-200"><?php echo $material['carton_glue']; ?></td>
                                <td class="px-4 py-2 border-b border-gray-200">
                                    <a href="edit-raw-material.php?id=<?php echo $material['id']; ?>" class="text-blue-500 hover:text-blue-700 mr-2">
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
                <p class="text-yellow-800">Belum ada input bahan baku untuk hari ini.</p>
            </div>
        <?php endif; ?>
    </div>
    
    <div>
        <h2 class="text-xl font-semibold text-gray-800 mb-4">Perubahan Data Terbaru</h2>
        
        <?php if (count($recent_changes) > 0): ?>
            <div class="overflow-x-auto">
                <table class="min-w-full bg-white border border-gray-200">
                    <thead>
                        <tr>
                            <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Waktu</th>
                            <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Pengguna</th>
                            <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tabel</th>
                            <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Field</th>
                            <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nilai Lama</th>
                            <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nilai Baru</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_changes as $change): ?>
                            <tr>
                                <td class="px-4 py-2 border-b border-gray-200"><?php echo date('d/m/Y H:i', strtotime($change['changed_at'])); ?></td>
                                <td class="px-4 py-2 border-b border-gray-200"><?php echo $change['user_name'] . ' (' . ucfirst($change['user_role']) . ')'; ?></td>
                                <td class="px-4 py-2 border-b border-gray-200">
                                    <?php 
                                    echo ($change['table_name'] === 'raw_materials') ? 'Bahan Baku' : 'Produksi'; 
                                    ?>
                                </td>
                                <td class="px-4 py-2 border-b border-gray-200">
                                    <?php 
                                    $field_names = [
                                        'bottles' => 'Botol',
                                        'bottle_caps' => 'Tutup Botol',
                                        'jet_print_ink' => 'Tinta Jet Print',
                                        'label_additive' => 'Additive Label',
                                        'label_glue' => 'Lem Label',
                                        'wrap_plastic' => 'Plastik Wrap',
                                        'carton_glue' => 'Lem Karton',
                                        'production_line' => 'Line Produksi',
                                        'quantity' => 'Jumlah Barang',
                                        'pallet_number' => 'No. Pallet',
                                        'container_number' => 'No. Container'
                                    ];
                                    echo $field_names[$change['field_name']] ?? $change['field_name'];
                                    ?>
                                </td>
                                <td class="px-4 py-2 border-b border-gray-200"><?php echo $change['old_value']; ?></td>
                                <td class="px-4 py-2 border-b border-gray-200"><?php echo $change['new_value']; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="bg-yellow-50 p-4 rounded-lg border border-yellow-200">
                <p class="text-yellow-800">Belum ada perubahan data yang tercatat.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
