<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in and has admin role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

$page_title = "Admin Dashboard - PT AHEB";

// Get today's date
$today = date('Y-m-d');

// Get raw materials data for today
$stmt = $conn->prepare("SELECT rm.*, u.name as created_by_name 
                        FROM raw_materials rm 
                        LEFT JOIN users u ON rm.created_by = u.id 
                        WHERE rm.date = ? 
                        ORDER BY rm.id DESC");
$stmt->bind_param("s", $today);
$stmt->execute();
$result = $stmt->get_result();
$today_materials = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Get recent raw materials entries (last 10)
$stmt = $conn->prepare("SELECT rm.*, u.name as created_by_name 
                        FROM raw_materials rm 
                        LEFT JOIN users u ON rm.created_by = u.id 
                        ORDER BY rm.id DESC LIMIT 10");
$stmt->execute();
$result = $stmt->get_result();
$recent_materials = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Get statistics for charts
$current_month = date('m');
$current_year = date('Y');

// Monthly data for chart (last 6 months)
$monthly_data = [];
for ($i = 5; $i >= 0; $i--) {
    $month = date('m', strtotime("-$i months"));
    $year = date('Y', strtotime("-$i months"));
    $month_name = date('M Y', strtotime("-$i months"));
    
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM raw_materials WHERE MONTH(date) = ? AND YEAR(date) = ?");
    $stmt->bind_param("ss", $month, $year);
    $stmt->execute();
    $result = $stmt->get_result();
    $count = $result->fetch_assoc()['total'];
    $stmt->close();
    
    $monthly_data[] = [
        'month' => $month_name,
        'count' => $count
    ];
}

// Get total counts
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM raw_materials WHERE MONTH(date) = ? AND YEAR(date) = ?");
$stmt->bind_param("ss", $current_month, $current_year);
$stmt->execute();
$result = $stmt->get_result();
$monthly_count = $result->fetch_assoc()['total'];
$stmt->close();

// Get total products
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM products WHERE is_active = 1");
$stmt->execute();
$result = $stmt->get_result();
$active_products = $result->fetch_assoc()['total'];
$stmt->close();

// Get total material types
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM material_types WHERE status = 'active'");
$stmt->execute();
$result = $stmt->get_result();
$material_types_count = $result->fetch_assoc()['total'];
$stmt->close();

include '../includes/header.php';
?>

<div class="space-y-6">
    <!-- Statistics Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        <div class="bg-gradient-to-r from-blue-500 to-blue-600 rounded-xl shadow-lg p-6 text-white">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-blue-100 text-sm font-medium">Jenis Bahan Baku</p>
                    <p class="text-3xl font-bold"><?php echo $material_types_count; ?></p>
                </div>
                <div class="p-3 bg-blue-400 bg-opacity-30 rounded-full">
                    <i class="fas fa-boxes text-2xl"></i>
                </div>
            </div>
        </div>
        
        <div class="bg-gradient-to-r from-green-500 to-green-600 rounded-xl shadow-lg p-6 text-white">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-green-100 text-sm font-medium">Input Hari Ini</p>
                    <p class="text-3xl font-bold"><?php echo count($today_materials); ?></p>
                </div>
                <div class="p-3 bg-green-400 bg-opacity-30 rounded-full">
                    <i class="fas fa-clipboard-list text-2xl"></i>
                </div>
            </div>
        </div>
        
        <div class="bg-gradient-to-r from-purple-500 to-purple-600 rounded-xl shadow-lg p-6 text-white">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-purple-100 text-sm font-medium">Input Bulan Ini</p>
                    <p class="text-3xl font-bold"><?php echo $monthly_count; ?></p>
                </div>
                <div class="p-3 bg-purple-400 bg-opacity-30 rounded-full">
                    <i class="fas fa-calendar-alt text-2xl"></i>
                </div>
            </div>
        </div>
        
        <div class="bg-gradient-to-r from-orange-500 to-orange-600 rounded-xl shadow-lg p-6 text-white">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-orange-100 text-sm font-medium">Produk Aktif</p>
                    <p class="text-3xl font-bold"><?php echo $active_products; ?></p>
                </div>
                <div class="p-3 bg-orange-400 bg-opacity-30 rounded-full">
                    <i class="fas fa-box-open text-2xl"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Section -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-xl shadow-lg p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">Trend Input Bahan Baku (6 Bulan Terakhir)</h3>
            <canvas id="monthlyChart" width="400" height="200"></canvas>
        </div>
        
        <div class="bg-white rounded-xl shadow-lg p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">Statistik Bahan Baku Hari Ini</h3>
            <?php if (count($today_materials) > 0): ?>
                <canvas id="todayChart" width="400" height="200"></canvas>
            <?php else: ?>
                <div class="flex items-center justify-center h-48 text-gray-500">
                    <div class="text-center">
                        <i class="fas fa-chart-pie text-4xl mb-2"></i>
                        <p>Belum ada data hari ini</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Today's Materials -->
    <div class="bg-white rounded-xl shadow-lg p-6">
        <div class="flex justify-between items-center mb-6">
            <h2 class="text-xl font-semibold text-gray-800">Input Bahan Baku Hari Ini</h2>
            <a href="raw-materials.php" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-lg transition-colors duration-200">
                <i class="fas fa-plus mr-2"></i>Tambah Data
            </a>
        </div>
        
        <?php if (count($today_materials) > 0): ?>
            <div class="overflow-x-auto">
                <table class="min-w-full">
                    <thead>
                        <tr class="bg-gray-50">
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider rounded-tl-lg">No</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tanggal</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Botol</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tutup Botol</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tinta Jet Print</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Additive Label</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Lem Label</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Plastik Wrap</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Lem Karton</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Dibuat</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider rounded-tr-lg">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($today_materials as $index => $material): ?>
                            <tr class="hover:bg-gray-50 transition-colors duration-150">
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900"><?php echo $index + 1; ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo formatDateID($material['date']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <span class="font-medium"><?php echo number_format($material['bottles']); ?></span>
                                    <span class="text-xs text-gray-500 ml-1"><?php echo $material['bottles_unit']; ?></span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <span class="font-medium"><?php echo number_format($material['bottle_caps']); ?></span>
                                    <span class="text-xs text-gray-500 ml-1"><?php echo $material['bottle_caps_unit']; ?></span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <span class="font-medium"><?php echo number_format($material['jet_print_ink'], 2); ?></span>
                                    <span class="text-xs text-gray-500 ml-1"><?php echo $material['jet_print_ink_unit']; ?></span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <span class="font-medium"><?php echo number_format($material['label_additive'], 2); ?></span>
                                    <span class="text-xs text-gray-500 ml-1"><?php echo $material['label_additive_unit']; ?></span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <span class="font-medium"><?php echo number_format($material['label_glue'], 2); ?></span>
                                    <span class="text-xs text-gray-500 ml-1"><?php echo $material['label_glue_unit']; ?></span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <span class="font-medium"><?php echo number_format($material['wrap_plastic'], 2); ?></span>
                                    <span class="text-xs text-gray-500 ml-1"><?php echo $material['wrap_plastic_unit']; ?></span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <span class="font-medium"><?php echo number_format($material['carton_glue'], 2); ?></span>
                                    <span class="text-xs text-gray-500 ml-1"><?php echo $material['carton_glue_unit']; ?></span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-xs text-gray-500">
                                    <div class="font-medium text-gray-900"><?php echo $material['created_by_name']; ?></div>
                                    <div><?php echo date('d/m/Y H:i', strtotime($material['created_at'])); ?></div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    <a href="edit-raw-material.php?id=<?php echo $material['id']; ?>" 
                                       class="text-blue-600 hover:text-blue-900 mr-3 transition-colors duration-150">
                                        <i class="fas fa-edit mr-1"></i>Edit
                                    </a>
                                    <button onclick="confirmDelete(<?php echo $material['id']; ?>)" 
                                            class="text-red-600 hover:text-red-900 transition-colors duration-150">
                                        <i class="fas fa-trash mr-1"></i>Hapus
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="text-center py-12">
                <div class="mx-auto h-24 w-24 text-gray-400">
                    <i class="fas fa-inbox text-6xl"></i>
                </div>
                <h3 class="mt-4 text-lg font-medium text-gray-900">Belum ada input hari ini</h3>
                <p class="mt-2 text-gray-500">Mulai dengan menambahkan data bahan baku untuk hari ini.</p>
                <div class="mt-6">
                    <a href="raw-materials.php" class="bg-blue-500 hover:bg-blue-600 text-white px-6 py-3 rounded-lg transition-colors duration-200">
                        <i class="fas fa-plus mr-2"></i>Tambah Data Bahan Baku
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Recent Materials -->
    <div class="bg-white rounded-xl shadow-lg p-6">
        <div class="flex justify-between items-center mb-6">
            <h2 class="text-xl font-semibold text-gray-800">Data Bahan Baku Terbaru</h2>
            <a href="raw-materials.php" class="text-blue-600 hover:text-blue-800 font-medium">
                Lihat Semua <i class="fas fa-arrow-right ml-1"></i>
            </a>
        </div>
        
        <?php if (count($recent_materials) > 0): ?>
            <div class="overflow-x-auto">
                <table class="min-w-full">
                    <thead>
                        <tr class="bg-gray-50">
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider rounded-tl-lg">No</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tanggal</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Botol</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tutup Botol</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tinta Jet Print</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Additive Label</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Lem Label</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Plastik Wrap</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Lem Karton</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Dibuat</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider rounded-tr-lg">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($recent_materials as $index => $material): ?>
                            <tr class="hover:bg-gray-50 transition-colors duration-150">
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900"><?php echo $index + 1; ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo formatDateID($material['date']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <span class="font-medium"><?php echo number_format($material['bottles']); ?></span>
                                    <span class="text-xs text-gray-500 ml-1"><?php echo $material['bottles_unit']; ?></span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <span class="font-medium"><?php echo number_format($material['bottle_caps']); ?></span>
                                    <span class="text-xs text-gray-500 ml-1"><?php echo $material['bottle_caps_unit']; ?></span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <span class="font-medium"><?php echo number_format($material['jet_print_ink'], 2); ?></span>
                                    <span class="text-xs text-gray-500 ml-1"><?php echo $material['jet_print_ink_unit']; ?></span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <span class="font-medium"><?php echo number_format($material['label_additive'], 2); ?></span>
                                    <span class="text-xs text-gray-500 ml-1"><?php echo $material['label_additive_unit']; ?></span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <span class="font-medium"><?php echo number_format($material['label_glue'], 2); ?></span>
                                    <span class="text-xs text-gray-500 ml-1"><?php echo $material['label_glue_unit']; ?></span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <span class="font-medium"><?php echo number_format($material['wrap_plastic'], 2); ?></span>
                                    <span class="text-xs text-gray-500 ml-1"><?php echo $material['wrap_plastic_unit']; ?></span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <span class="font-medium"><?php echo number_format($material['carton_glue'], 2); ?></span>
                                    <span class="text-xs text-gray-500 ml-1"><?php echo $material['carton_glue_unit']; ?></span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-xs text-gray-500">
                                    <div class="font-medium text-gray-900"><?php echo $material['created_by_name']; ?></div>
                                    <div><?php echo date('d/m/Y H:i', strtotime($material['created_at'])); ?></div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    <a href="edit-raw-material.php?id=<?php echo $material['id']; ?>" 
                                       class="text-blue-600 hover:text-blue-900 mr-3 transition-colors duration-150">
                                        <i class="fas fa-edit mr-1"></i>Edit
                                    </a>
                                    <button onclick="confirmDelete(<?php echo $material['id']; ?>)" 
                                            class="text-red-600 hover:text-red-900 transition-colors duration-150">
                                        <i class="fas fa-trash mr-1"></i>Hapus
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="text-center py-12">
                <div class="mx-auto h-24 w-24 text-gray-400">
                    <i class="fas fa-inbox text-6xl"></i>
                </div>
                <h3 class="mt-4 text-lg font-medium text-gray-900">Belum ada data bahan baku</h3>
                <p class="mt-2 text-gray-500">Mulai dengan menambahkan data bahan baku pertama.</p>
                <div class="mt-6">
                    <a href="raw-materials.php" class="bg-blue-500 hover:bg-blue-600 text-white px-6 py-3 rounded-lg transition-colors duration-200">
                        <i class="fas fa-plus mr-2"></i>Tambah Data Bahan Baku
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
// Pastikan Chart.js sudah loaded
document.addEventListener('DOMContentLoaded', function() {
    // Destroy existing charts if any
    if (window.monthlyChart) {
        window.monthlyChart.destroy();
    }
    if (window.todayChart) {
        window.todayChart.destroy();
    }

    // Monthly trend chart
    const monthlyCtx = document.getElementById('monthlyChart');
    if (monthlyCtx) {
        window.monthlyChart = new Chart(monthlyCtx.getContext('2d'), {
            type: 'line',
            data: {
                labels: <?php echo json_encode(array_column($monthly_data, 'month')); ?>,
                datasets: [{
                    label: 'Jumlah Input',
                    data: <?php echo json_encode(array_column($monthly_data, 'count')); ?>,
                    borderColor: 'rgb(59, 130, 246)',
                    backgroundColor: 'rgba(59, 130, 246, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(0, 0, 0, 0.1)'
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });
    }

    // Today's materials chart
    <?php if (count($today_materials) > 0): ?>
    const todayCtx = document.getElementById('todayChart');
    if (todayCtx) {
        const todayData = <?php echo json_encode($today_materials[0]); ?>;
        
        window.todayChart = new Chart(todayCtx.getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: ['Botol', 'Tutup Botol', 'Tinta Jet Print', 'Additive Label', 'Lem Label', 'Plastik Wrap', 'Lem Karton'],
                datasets: [{
                    data: [
                        todayData.bottles,
                        todayData.bottle_caps,
                        todayData.jet_print_ink,
                        todayData.label_additive,
                        todayData.label_glue,
                        todayData.wrap_plastic,
                        todayData.carton_glue
                    ],
                    backgroundColor: [
                        '#3B82F6',
                        '#10B981',
                        '#F59E0B',
                        '#EF4444',
                        '#8B5CF6',
                        '#06B6D4',
                        '#F97316'
                    ],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 20,
                            usePointStyle: true
                        }
                    }
                }
            }
        });
    }
    <?php endif; ?>
});

// Delete confirmation function
function confirmDelete(id) {
    if (confirm('Apakah Anda yakin ingin menghapus data ini?')) {
        window.location.href = 'raw-materials.php?action=delete&id=' + id;
    }
}
</script>

<?php include '../includes/footer.php'; ?>
