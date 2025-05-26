<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in and has section_head role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'section_head') {
    header("Location: ../login.php");
    exit();
}

$page_title = "Laporan - PT AHEB";

// Default to current month if not specified
$month = isset($_GET['month']) ? $_GET['month'] : date('m');
$year = isset($_GET['year']) ? $_GET['year'] : date('Y');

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

include '../includes/header.php';
?>

<div class="bg-white rounded-lg shadow-md p-6 mb-6">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-gray-800">Laporan Produksi</h1>
        
        <div class="flex items-center">
            <form method="GET" action="reports.php" class="flex items-center gap-2">
                <select name="month" class="shadow appearance-none border rounded py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                    <?php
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
                    
                    foreach ($months as $key => $value) {
                        $selected = ($key == $month) ? 'selected' : '';
                        echo "<option value=\"$key\" $selected>$value</option>";
                    }
                    ?>
                </select>
                
                <select name="year" class="shadow appearance-none border rounded py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                    <?php
                    $current_year = date('Y');
                    for ($i = $current_year; $i >= $current_year - 5; $i--) {
                        $selected = ($i == $year) ? 'selected' : '';
                        echo "<option value=\"$i\" $selected>$i</option>";
                    }
                    ?>
                </select>
                
                <button type="submit" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline">
                    Tampilkan
                </button>
            </form>
        </div>
    </div>
    
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
        <div class="bg-white p-6 rounded-lg border border-gray-200">
            <h2 class="text-xl font-semibold text-gray-800 mb-4">Produksi per Line</h2>
            
            <?php if (count($production_by_line) > 0): ?>
                <div class="overflow-x-auto">
                    <table class="min-w-full bg-white border border-gray-200">
                        <thead>
                            <tr>
                                <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Line Produksi</th>
                                <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total Produksi</th>
                                <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Jumlah Input</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $total_quantity = 0;
                            $total_entries = 0;
                            
                            foreach ($production_by_line as $line): 
                                $total_quantity += $line['total_quantity'];
                                $total_entries += $line['total_entries'];
                            ?>
                                <tr>
                                    <td class="px-4 py-2 border-b border-gray-200"><?php echo $line['production_line']; ?></td>
                                    <td class="px-4 py-2 border-b border-gray-200"><?php echo number_format($line['total_quantity']); ?></td>
                                    <td class="px-4 py-2 border-b border-gray-200"><?php echo $line['total_entries']; ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <tr class="bg-gray-50 font-semibold">
                                <td class="px-4 py-2 border-b border-gray-200">Total</td>
                                <td class="px-4 py-2 border-b border-gray-200"><?php echo number_format($total_quantity); ?></td>
                                <td class="px-4 py-2 border-b border-gray-200"><?php echo $total_entries; ?></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="bg-yellow-50 p-4 rounded-lg border border-yellow-200">
                    <p class="text-yellow-800">Tidak ada data produksi untuk periode yang dipilih.</p>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="bg-white p-6 rounded-lg border border-gray-200">
            <h2 class="text-xl font-semibold text-gray-800 mb-4">Penggunaan Bahan Baku</h2>
            
            <?php if ($materials_usage && $materials_usage['total_bottles'] !== null): ?>
                <div class="overflow-x-auto">
                    <table class="min-w-full bg-white border border-gray-200">
                        <thead>
                            <tr>
                                <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Bahan Baku</th>
                                <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total Penggunaan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="px-4 py-2 border-b border-gray-200">Botol</td>
                                <td class="px-4 py-2 border-b border-gray-200"><?php echo number_format($materials_usage['total_bottles']); ?></td>
                            </tr>
                            <tr>
                                <td class="px-4 py-2 border-b border-gray-200">Tutup Botol</td>
                                <td class="px-4 py-2 border-b border-gray-200"><?php echo number_format($materials_usage['total_bottle_caps']); ?></td>
                            </tr>
                            <tr>
                                <td class="px-4 py-2 border-b border-gray-200">Tinta Jet Print</td>
                                <td class="px-4 py-2 border-b border-gray-200"><?php echo number_format($materials_usage['total_jet_print_ink']); ?></td>
                            </tr>
                            <tr>
                                <td class="px-4 py-2 border-b border-gray-200">Additive Label</td>
                                <td class="px-4 py-2 border-b border-gray-200"><?php echo number_format($materials_usage['total_label_additive']); ?></td>
                            </tr>
                            <tr>
                                <td class="px-4 py-2 border-b border-gray-200">Lem Label</td>
                                <td class="px-4 py-2 border-b border-gray-200"><?php echo number_format($materials_usage['total_label_glue']); ?></td>
                            </tr>
                            <tr>
                                <td class="px-4 py-2 border-b border-gray-200">Plastik Wrap</td>
                                <td class="px-4 py-2 border-b border-gray-200"><?php echo number_format($materials_usage['total_wrap_plastic']); ?></td>
                            </tr>
                            <tr>
                                <td class="px-4 py-2 border-b border-gray-200">Lem Karton</td>
                                <td class="px-4 py-2 border-b border-gray-200"><?php echo number_format($materials_usage['total_carton_glue']); ?></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="bg-yellow-50 p-4 rounded-lg border border-yellow-200">
                    <p class="text-yellow-800">Tidak ada data bahan baku untuk periode yang dipilih.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
        <div class="bg-white p-6 rounded-lg border border-gray-200">
            <h2 class="text-xl font-semibold text-gray-800 mb-4">Produksi Harian</h2>
            
            <?php if (count($daily_production) > 0): ?>
                <div class="overflow-x-auto">
                    <table class="min-w-full bg-white border border-gray-200">
                        <thead>
                            <tr>
                                <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tanggal</th>
                                <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total Produksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $total_monthly = 0;
                            foreach ($daily_production as $day): 
                                $total_monthly += $day['daily_quantity'];
                            ?>
                                <tr>
                                    <td class="px-4 py-2 border-b border-gray-200"><?php echo formatDateID($day['date']); ?></td>
                                    <td class="px-4 py-2 border-b border-gray-200"><?php echo number_format($day['daily_quantity']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <tr class="bg-gray-50 font-semibold">
                                <td class="px-4 py-2 border-b border-gray-200">Total Bulan Ini</td>
                                <td class="px-4 py-2 border-b border-gray-200"><?php echo number_format($total_monthly); ?></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="bg-yellow-50 p-4 rounded-lg border border-yellow-200">
                    <p class="text-yellow-800">Tidak ada data produksi harian untuk periode yang dipilih.</p>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="bg-white p-6 rounded-lg border border-gray-200">
            <h2 class="text-xl font-semibold text-gray-800 mb-4">Top 5 Operator</h2>
            
            <?php if (count($top_operators) > 0): ?>
                <div class="overflow-x-auto">
                    <table class="min-w-full bg-white border border-gray-200">
                        <thead>
                            <tr>
                                <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Operator</th>
                                <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total Produksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($top_operators as $operator): ?>
                                <tr>
                                    <td class="px-4 py-2 border-b border-gray-200"><?php echo $operator['operator_name']; ?></td>
                                    <td class="px-4 py-2 border-b border-gray-200"><?php echo number_format($operator['total_quantity']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="bg-yellow-50 p-4 rounded-lg border border-yellow-200">
                    <p class="text-yellow-800">Tidak ada data operator untuk periode yang dipilih.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <div class="flex justify-between items-center mb-4">
        <h2 class="text-xl font-semibold text-gray-800">Cetak Laporan</h2>
    </div>
    
    <div class="bg-gray-50 p-6 rounded-lg border border-gray-200">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <a href="export-production.php?month=<?php echo $month; ?>&year=<?php echo $year; ?>" 
               class="bg-green-500 hover:bg-green-600 text-white font-bold py-3 px-4 rounded text-center">
                <i class="fas fa-file-excel mr-2"></i> Export Data Produksi
            </a>
            
            <a href="export-materials.php?month=<?php echo $month; ?>&year=<?php echo $year; ?>" 
               class="bg-blue-500 hover:bg-blue-600 text-white font-bold py-3 px-4 rounded text-center">
                <i class="fas fa-file-excel mr-2"></i> Export Data Bahan Baku
            </a>
            
            <a href="print-report.php?month=<?php echo $month; ?>&year=<?php echo $year; ?>" target="_blank" 
               class="bg-purple-500 hover:bg-purple-600 text-white font-bold py-3 px-4 rounded text-center">
                <i class="fas fa-print mr-2"></i> Cetak Laporan Lengkap
            </a>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
